<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai booking pending_payment yang melewati batas waktu sebagai expired dan lepaskan slotnya';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expirePending();

        $this->info("{$count} booking kedaluwarsa diproses.");

        return self::SUCCESS;
    }
}
