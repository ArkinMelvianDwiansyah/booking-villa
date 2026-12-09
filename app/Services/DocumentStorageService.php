<?php

namespace App\Services;

use App\Exceptions\BookingRuleException;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Models\Payment;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentStorageService
{
    private ImageManager $manager;

    public function __construct(private readonly ActivityLogger $logger)
    {
        $this->manager = ImageManager::usingDriver(Driver::class);
    }

    /**
     * Validasi gambar, re-encode untuk menghapus EXIF/payload, enkripsi AES-256,
     * dan simpan ke disk privat (`local`).
     */
    public function storeGuestDocument(
        UploadedFile $file,
        ?Guest $guest,
        ?Booking $booking,
        string $jenis,
        User $actor,
    ): GuestDocument {
        [$cleanBytes, $mime] = $this->sanitizeAndReencodeImage($file);

        $resolvedGuest = $this->resolveGuest($guest, $booking);
        $uuid = (string) Str::uuid();
        $relativePath = "ktp/{$resolvedGuest->id}/{$uuid}.enc";
        $encrypted = Crypt::encrypt($cleanBytes);

        Storage::disk('local')->put($relativePath, $encrypted);

        try {
            $document = DB::transaction(function () use ($resolvedGuest, $booking, $jenis, $relativePath, $file, $mime, $cleanBytes, $actor) {
                if ($booking && $booking->guest_id === null) {
                    $booking->forceFill(['guest_id' => $resolvedGuest->id])->save();
                }

                $doc = GuestDocument::query()->create([
                    'guest_id' => $resolvedGuest->id,
                    'booking_id' => $booking?->id,
                    'jenis' => $jenis,
                    'path' => $relativePath,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
                    'mime_type' => $mime,
                    'file_size' => strlen($cleanBytes),
                    'uploaded_by' => $actor->id,
                ]);

                $this->logger->log(
                    aksi: 'upload_'.$jenis,
                    entitas: 'guest_document',
                    entitasId: $doc->id,
                    after: [
                        'guest_id' => $resolvedGuest->id,
                        'booking_id' => $booking?->id,
                        'jenis' => $jenis,
                    ],
                    actor: $actor,
                );

                return $doc;
            });

            return $document;
        } catch (Throwable $e) {
            Storage::disk('local')->delete($relativePath);
            throw $e;
        }
    }

    public function storePaymentProof(UploadedFile $file, Booking $booking): string
    {
        [$cleanBytes] = $this->sanitizeAndReencodeImage($file);

        $uuid = (string) Str::uuid();
        $relativePath = "payments/{$booking->id}/{$uuid}.enc";
        Storage::disk('local')->put($relativePath, Crypt::encrypt($cleanBytes));

        return $relativePath;
    }

    public function streamGuestDocument(GuestDocument $document, User $actor): StreamedResponse
    {
        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'File dokumen tidak ditemukan di penyimpanan privat.');
        }

        $encrypted = Storage::disk('local')->get($document->path);
        $rawBytes = Crypt::decrypt($encrypted);

        $this->logger->log(
            aksi: 'view_'.$document->jenis,
            entitas: 'guest_document',
            entitasId: $document->id,
            after: ['guest_id' => $document->guest_id],
            actor: $actor,
        );

        $ext = match ($document->mime_type) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $safeFilename = "dokumen-{$document->id}.{$ext}";

        return response()->stream(function () use ($rawBytes) {
            echo $rawBytes;
        }, 200, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => "inline; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function streamPaymentProof(Payment $payment, User $actor): StreamedResponse
    {
        if (! $payment->bukti_path || ! Storage::disk('local')->exists($payment->bukti_path)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        $rawBytes = Crypt::decrypt(Storage::disk('local')->get($payment->bukti_path));

        $this->logger->log(
            aksi: 'view_payment_proof',
            entitas: 'payment',
            entitasId: $payment->id,
            after: ['booking_id' => $payment->booking_id],
            actor: $actor,
        );

        return response()->stream(function () use ($rawBytes) {
            echo $rawBytes;
        }, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => "inline; filename=\"bukti-{$payment->id}.jpg\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deleteGuestDocument(GuestDocument $document, User $actor): void
    {
        $path = $document->path;

        DB::transaction(function () use ($document, $actor) {
            $before = [
                'guest_id' => $document->guest_id,
                'booking_id' => $document->booking_id,
                'jenis' => $document->jenis,
            ];

            $document->delete();

            $this->logger->log(
                aksi: 'delete_'.$document->jenis,
                entitas: 'guest_document',
                entitasId: $document->id,
                before: $before,
                actor: $actor,
            );
        });

        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * @return array{0:string,1:string}
     */
    private function sanitizeAndReencodeImage(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || @getimagesize($realPath) === false) {
            throw new BookingRuleException('File yang diunggah bukan gambar yang valid.');
        }

        $detectedMime = strtolower((string) $file->getMimeType());
        [$format, $outMime] = match ($detectedMime) {
            'image/png' => [Format::PNG, 'image/png'],
            'image/webp' => [Format::WEBP, 'image/webp'],
            'image/jpeg', 'image/jpg' => [Format::JPEG, 'image/jpeg'],
            default => throw new BookingRuleException('Format file harus JPG, PNG, atau WebP.'),
        };

        $image = $this->manager
            ->decodePath($realPath)
            ->orient()
            ->scaleDown(width: 2000);

        $encoded = match ($format) {
            Format::PNG => (string) $image->encodeUsingFormat(Format::PNG),
            Format::WEBP => (string) $image->encodeUsingFormat(Format::WEBP, quality: 90),
            default => (string) $image->encodeUsingFormat(Format::JPEG, quality: 90),
        };

        return [$encoded, $outMime];
    }

    private function resolveGuest(?Guest $guest, ?Booking $booking): Guest
    {
        if ($guest) {
            return $guest;
        }

        if ($booking && $booking->guest) {
            return $booking->guest;
        }

        if ($booking && $booking->guest_wa_draft) {
            $wa = PhoneNormalizer::tryNormalize($booking->guest_wa_draft) ?? $booking->guest_wa_draft;
            $existing = Guest::withTrashed()->where('wa_number', $wa)->first();
            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                return $existing;
            }

            return Guest::query()->create([
                'nama' => $booking->guest_name_draft ?: 'Tamu Villa',
                'wa_number' => $wa,
            ]);
        }

        throw new BookingRuleException('Data tamu diperlukan untuk mengunggah dokumen.');
    }
}
