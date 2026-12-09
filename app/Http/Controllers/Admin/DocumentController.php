<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingRuleException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Payment;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentStorageService $storage)
    {
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', GuestDocument::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'guest_id' => ['nullable', 'integer', 'exists:guests,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'jenis' => ['required', 'in:ktp,lainnya'],
        ], [
            'file.required' => 'Pilih foto dokumen terlebih dahulu.',
            'file.mimes' => 'File harus berformat JPG, PNG, atau WebP.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $guest = isset($validated['guest_id']) ? Guest::query()->find($validated['guest_id']) : null;
        $booking = isset($validated['booking_id']) ? Booking::query()->find($validated['booking_id']) : null;

        try {
            $this->storage->storeGuestDocument(
                file: $request->file('file'),
                guest: $guest,
                booking: $booking,
                jenis: $validated['jenis'],
                actor: $request->user(),
            );
        } catch (BookingRuleException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Dokumen berhasil dienkripsi dan disimpan.');
    }

    public function view(Request $request, GuestDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->storage->streamGuestDocument($document, $request->user());
    }

    public function paymentProof(Request $request, Payment $payment): StreamedResponse
    {
        Gate::authorize('viewAny', GuestDocument::class);

        return $this->storage->streamPaymentProof($payment, $request->user());
    }

    public function destroy(Request $request, GuestDocument $document): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $this->storage->deleteGuestDocument($document, $request->user());

        return back()->with('success', 'Dokumen tamu berhasil dihapus permanen.');
    }
}
