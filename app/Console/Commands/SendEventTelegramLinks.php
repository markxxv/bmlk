<?php

namespace App\Console\Commands;

use App\Services\EventBookingService;
use Illuminate\Console\Command;

class SendEventTelegramLinks extends Command
{
    protected $signature = 'events:send-telegram-links';

    protected $description = 'E-mail the Telegram group link to paid event bookings once the link has been added';

    public function handle(EventBookingService $bookings): int
    {
        $this->info('Sent: '.$bookings->sendPendingTelegramLinks());

        return self::SUCCESS;
    }
}
