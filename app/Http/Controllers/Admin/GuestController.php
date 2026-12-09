<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Services\ActivityLogger;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class GuestController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $guests = Guest::query()
            ->withCount(['bookings', 'ktpDocuments'])
            ->with([
                'bookings' => fn ($q) => $q
                    ->with(['villa:id,nama', 'payments:id,booking_id,jenis,nominal'])
                    ->latest('checkin_date')
                    ->latest('id'),
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('wa_number', 'like', "%{$search}%")
                        ->orWhere('kota', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total_guests' => Guest::query()->count(),
            'verified_ktp' => Guest::query()->whereHas('ktpDocuments')->count(),
            'missing_ktp' => Guest::query()->whereDoesntHave('ktpDocuments')->count(),
        ];

        return view('admin.guests.index', [
            'guests' => $guests,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    public function show(Guest $guest): View
    {
        $guest->load([
            'bookings' => fn ($q) => $q
                ->with(['villa:id,nama', 'payments:id,booking_id,jenis,nominal'])
                ->latest('checkin_date')
                ->latest('id'),
            'documents.uploader:id,name',
        ]);

        $signedDocUrls = [];
        foreach ($guest->documents as $doc) {
            $signedDocUrls[$doc->id] = URL::temporarySignedRoute(
                'admin.documents.view',
                now()->addMinutes(5),
                ['document' => $doc->id]
            );
        }

        return view('admin.guests.show', [
            'guest' => $guest,
            'signedDocUrls' => $signedDocUrls,
        ]);
    }

    public function update(Request $request, Guest $guest): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'wa_number' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:191'],
            'kota' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $normalizedWa = PhoneNormalizer::normalize($data['wa_number']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['wa_number' => $e->getMessage()])->withInput();
        }

        $request->merge(['wa_number' => $normalizedWa]);
        $request->validate([
            'wa_number' => [Rule::unique('guests', 'wa_number')->ignore($guest->id)],
        ], [
            'wa_number.unique' => 'Nomor WhatsApp sudah dipakai oleh tamu lain.',
        ]);

        $before = [
            'nama' => $guest->nama,
            'wa_number' => $guest->wa_number,
            'kota' => $guest->kota,
            'email' => $guest->email,
        ];

        $guest->update([
            'nama' => trim($data['nama']),
            'wa_number' => $normalizedWa,
            'email' => $data['email'] ?? null,
            'kota' => $data['kota'] ?? null,
            'catatan' => $data['catatan'] ?? null,
        ]);

        $this->logger->log(
            aksi: 'update_guest',
            entitas: 'guest',
            entitasId: $guest->id,
            before: $before,
            after: [
                'nama' => $guest->nama,
                'wa_number' => $guest->wa_number,
                'kota' => $guest->kota,
                'email' => $guest->email,
            ],
            actor: $request->user(),
        );

        return back()->with('success', 'Data tamu berhasil diperbarui.');
    }
}
