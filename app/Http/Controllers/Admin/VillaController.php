<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\VillaStatus;
use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\BookingNight;
use App\Models\DateBlock;
use App\Models\PriceOverride;
use App\Models\Villa;
use App\Models\VillaPhoto;
use App\Models\VillaReview;
use App\Services\ActivityLogger;
use App\Services\AvailabilityService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VillaController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $images,
        private readonly AvailabilityService $availability,
        private readonly ActivityLogger $logger,
    ) {
    }

    public function index(): View
    {
        $villas = Villa::query()
            ->with(['coverPhoto'])
            ->withCount(['photos', 'publishedReviews'])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view('admin.villas.index', ['villas' => $villas]);
    }

    public function create(): View
    {
        return view('admin.villas.create', [
            'amenities' => Amenity::query()->orderBy('urutan')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateVilla($request);
        $faq = $this->parseFaqInput($request->input('faq_raw'));

        $villa = DB::transaction(function () use ($data, $faq, $request) {
            $villa = Villa::query()->create([
                ...$data,
                'faq' => $faq,
                'hari_weekend' => array_map('intval', $data['hari_weekend']),
            ]);

            $villa->amenities()->sync($request->input('amenities', []));
            $this->logger->log('create_villa', 'villa', $villa->id, after: ['nama' => $villa->nama], actor: $request->user());

            return $villa;
        });

        return redirect()->route('admin.villas.edit', $villa)->with('success', 'Villa berhasil dibuat. Silakan unggah foto & ulasan.');
    }

    public function edit(Villa $villa): View
    {
        $villa->load([
            'photos',
            'amenities',
            'priceOverrides',
            'dateBlocks',
            'reviews',
        ]);

        return view('admin.villas.edit', [
            'villa' => $villa,
            'amenities' => Amenity::query()->orderBy('urutan')->get(),
            'selectedAmenityIds' => $villa->amenities->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Villa $villa): RedirectResponse
    {
        $data = $this->validateVilla($request, $villa);
        $faq = $this->parseFaqInput($request->input('faq_raw'));

        DB::transaction(function () use ($villa, $data, $faq, $request) {
            $before = ['nama' => $villa->nama, 'harga_weekday' => $villa->harga_weekday, 'harga_weekend' => $villa->harga_weekend, 'status' => $villa->status->value];
            $villa->update([
                ...$data,
                'faq' => $faq,
                'hari_weekend' => array_map('intval', $data['hari_weekend']),
            ]);
            $villa->amenities()->sync($request->input('amenities', []));
            $this->logger->log('update_villa', 'villa', $villa->id, $before, ['nama' => $villa->nama, 'status' => $villa->status->value], $request->user());
        });

        $this->availability->forgetCalendarCache($villa->id);

        return back()->with('success', 'Data villa berhasil diperbarui.');
    }

    public function destroy(Request $request, Villa $villa): RedirectResponse
    {
        Gate::authorize('delete', $villa);

        $hasActive = $villa->bookings()
            ->whereIn('status', [BookingStatus::Terkonfirmasi->value, BookingStatus::CheckIn->value])
            ->exists();

        if ($hasActive) {
            return back()->withErrors(['villa' => 'Villa tidak dapat dihapus karena masih memiliki booking aktif.']);
        }

        DB::transaction(function () use ($villa, $request) {
            $villa->forceFill(['slug' => "{$villa->slug}-deleted-{$villa->id}"])->saveQuietly();
            $villa->delete();
            $this->logger->log('delete_villa', 'villa', $villa->id, actor: $request->user());
        });

        $this->availability->forgetCalendarCache($villa->id);

        return redirect()->route('admin.villas.index')->with('success', 'Villa berhasil dihapus.');
    }

    public function uploadPhotos(Request $request, Villa $villa): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'alt_text' => ['nullable', 'string', 'max:180'],
        ], [
            'photos.required' => 'Pilih minimal satu foto untuk diunggah.',
            'photos.*.image' => 'Semua berkas harus berupa gambar valid.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 8 MB.',
        ]);

        $hasCover = $villa->photos()->where('is_cover', true)->exists();
        $nextOrder = (int) ($villa->photos()->max('urutan') ?? 0) + 1;

        $uploadedCount = count($request->file('photos'));
        foreach ($request->file('photos') as $idx => $file) {
            $stored = $this->images->storeVillaPhoto($file, $villa->id);
            VillaPhoto::query()->create([
                'villa_id' => $villa->id,
                'path' => $stored['path'],
                'thumb_path' => $stored['thumb_path'],
                'alt_text' => $request->input('alt_text') ?: $villa->nama,
                'urutan' => $nextOrder + $idx,
                'is_cover' => ! $hasCover && $idx === 0,
            ]);
        }

        $this->logger->log(
            aksi: 'upload_villa_photos',
            entitas: 'villa',
            entitasId: $villa->id,
            after: ['villa' => $villa->nama, 'jumlah_foto' => $uploadedCount],
            actor: $request->user(),
        );

        return back()->with('success', 'Foto berhasil dikonversi ke WebP dan diunggah.');
    }

    public function setCoverPhoto(Villa $villa, VillaPhoto $photo): RedirectResponse
    {
        abort_if($photo->villa_id !== $villa->id, 404);

        DB::transaction(function () use ($villa, $photo) {
            $villa->photos()->update(['is_cover' => false]);
            $photo->update(['is_cover' => true]);
        });

        return back()->with('success', 'Foto utama berhasil diperbarui.');
    }

    public function reorderPhotos(Request $request, Villa $villa): RedirectResponse
    {
        $data = $request->validate([
            'orders' => ['required', 'array'],
            'orders.*' => ['integer', 'min:0', 'max:999'],
        ]);

        foreach ($data['orders'] as $photoId => $order) {
            VillaPhoto::query()
                ->where('villa_id', $villa->id)
                ->where('id', (int) $photoId)
                ->update(['urutan' => (int) $order]);
        }

        return back()->with('success', 'Urutan foto disimpan.');
    }

    public function destroyPhoto(Villa $villa, VillaPhoto $photo): RedirectResponse
    {
        abort_if($photo->villa_id !== $villa->id, 404);

        $wasCover = $photo->is_cover;
        $this->images->deleteVillaFiles($photo->path, $photo->thumb_path);
        $photo->delete();

        if ($wasCover) {
            $replacement = $villa->photos()->orderBy('urutan')->first();
            $replacement?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Foto berhasil dihapus.');
    }

    public function storeOverride(Request $request, Villa $villa): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'harga' => ['required', 'integer', 'min:0'],
            'min_malam' => ['nullable', 'integer', 'min:1', 'max:30'],
            'catatan' => ['nullable', 'string', 'max:180'],
        ]);

        $overlap = $villa->priceOverrides()
            ->whereDate('tanggal_mulai', '<=', $data['tanggal_selesai'])
            ->whereDate('tanggal_selesai', '>=', $data['tanggal_mulai'])
            ->exists();

        if ($overlap) {
            return back()->withErrors(['tanggal_mulai' => 'Rentang tanggal override bertabrakan dengan override harga lain pada villa ini.'])->withInput();
        }

        $villa->priceOverrides()->create($data);
        $this->availability->forgetCalendarCache($villa->id);
        $this->logger->log(
            aksi: 'create_price_override',
            entitas: 'villa',
            entitasId: $villa->id,
            after: [
                'villa' => $villa->nama,
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'harga' => (int) $data['harga'],
            ],
            actor: $request->user(),
        );

        return back()->with('success', 'Override harga berhasil ditambahkan.');
    }

    public function destroyOverride(Villa $villa, PriceOverride $override): RedirectResponse
    {
        abort_if($override->villa_id !== $villa->id, 404);
        $override->delete();
        $this->availability->forgetCalendarCache($villa->id);

        return back()->with('success', 'Override harga dihapus.');
    }

    public function storeBlock(Request $request, Villa $villa): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', Rule::in(['perawatan', 'pemilik', 'lainnya'])],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $bookedConflict = BookingNight::query()
            ->where('villa_id', $villa->id)
            ->whereBetween('tanggal', [$data['tanggal_mulai'], $data['tanggal_selesai']])
            ->exists();

        if ($bookedConflict) {
            return back()->withErrors(['tanggal_mulai' => 'Tidak dapat memblokir tanggal karena sebagian tanggal sudah terkunci booking aktif.'])->withInput();
        }

        $villa->dateBlocks()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);
        $this->availability->forgetCalendarCache($villa->id);
        $this->logger->log('create_date_block', 'villa', $villa->id, after: $data, actor: $request->user());

        return back()->with('success', 'Blok tanggal berhasil ditambahkan.');
    }

    public function destroyBlock(Request $request, Villa $villa, DateBlock $block): RedirectResponse
    {
        abort_if($block->villa_id !== $villa->id, 404);
        $block->delete();
        $this->availability->forgetCalendarCache($villa->id);
        $this->logger->log('delete_date_block', 'villa', $villa->id, before: ['id' => $block->id], actor: $request->user());

        return back()->with('success', 'Blok tanggal dilepas.');
    }

    public function storeReview(Request $request, Villa $villa): RedirectResponse
    {
        $data = $request->validate([
            'nama_tamu' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'max:1500'],
            'sumber' => ['required', 'string', 'max:60'],
            'tanggal_menginap' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $villa->reviews()->create([
            'nama_tamu' => trim($data['nama_tamu']),
            'rating' => (int) $data['rating'],
            'komentar' => trim($data['komentar']),
            'sumber' => trim($data['sumber']),
            'tanggal_menginap' => $data['tanggal_menginap'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published', true),
            'urutan' => (int) ($villa->reviews()->max('urutan') ?? 0) + 1,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Ulasan tamu berhasil ditambahkan.');
    }

    public function toggleReview(Villa $villa, VillaReview $review): RedirectResponse
    {
        abort_if($review->villa_id !== $villa->id, 404);
        $review->update(['is_published' => ! $review->is_published]);

        return back()->with('success', 'Status tampil ulasan diperbarui.');
    }

    public function destroyReview(Villa $villa, VillaReview $review): RedirectResponse
    {
        abort_if($review->villa_id !== $villa->id, 404);
        $review->delete();

        return back()->with('success', 'Ulasan tamu dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVilla(Request $request, ?Villa $villa = null): array
    {
        $slugInput = trim((string) $request->input('slug', '')) ?: Str::slug((string) $request->input('nama'));
        $request->merge(['slug' => $slugInput]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('villas', 'slug')->ignore($villa?->id)],
            'deskripsi' => ['nullable', 'string'],
            'alamat' => ['nullable', 'string'],
            'plus_code' => ['nullable', 'string', 'max:32'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'kapasitas_tamu' => ['required', 'integer', 'min:1', 'max:100'],
            'jumlah_kamar' => ['required', 'integer', 'min:1', 'max:50'],
            'jumlah_kamar_mandi' => ['required', 'integer', 'min:1', 'max:50'],
            'jam_checkin' => ['required', 'date_format:H:i'],
            'jam_checkout' => ['required', 'date_format:H:i'],
            'aturan' => ['nullable', 'string'],
            'harga_weekday' => ['required', 'integer', 'min:0'],
            'harga_weekend' => ['required', 'integer', 'min:0'],
            'hari_weekend' => ['required', 'array', 'min:1'],
            'hari_weekend.*' => ['integer', 'between:1,7'],
            'min_malam' => ['required', 'integer', 'min:1', 'max:30'],
            'deposit_nominal' => ['nullable', 'integer', 'min:0'],
            'deposit_catatan' => ['nullable', 'string'],
            'wa_number' => ['nullable', 'string', 'max:25'],
            'kode_prefix' => ['required', 'alpha_num', 'max:10'],
            'status' => ['required', Rule::enum(VillaStatus::class)],
            'is_featured' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['jam_checkin'] .= ':00';
        $validated['jam_checkout'] .= ':00';
        $validated['kode_prefix'] = strtoupper($validated['kode_prefix']);
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['urutan'] = (int) ($validated['urutan'] ?? 0);

        return $validated;
    }

    /**
     * Format textarea FAQ per blok (Pertanyaan|Jawaban per baris).
     *
     * @return list<array{q:string, a:string}>|null
     */
    private function parseFaqInput(?string $raw): ?array
    {
        if (! $raw || trim($raw) === '') {
            return null;
        }

        $items = [];
        foreach (preg_split("/\r\n|\n|\r/", trim($raw)) as $line) {
            if (! str_contains($line, '|')) {
                continue;
            }
            [$q, $a] = array_map('trim', explode('|', $line, 2));
            if ($q !== '' && $a !== '') {
                $items[] = ['q' => $q, 'a' => $a];
            }
        }

        return $items !== [] ? $items : null;
    }
}
