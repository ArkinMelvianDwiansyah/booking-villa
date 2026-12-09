<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\TelegramNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramNewDraftJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30];
    }

    public function __construct(public readonly int $bookingId)
    {
    }

    public function handle(TelegramNotificationService $telegram): void
    {
        $booking = Booking::query()->find($this->bookingId);
        if (! $booking) {
            return;
        }

        $telegram->sendNewDraft($booking);
    }
}
