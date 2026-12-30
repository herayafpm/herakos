<?php

namespace App\Console\Commands;

use App\Services\LateFeeService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

class ApplyLateFees extends Command
{
    protected $signature = 'fees:apply {--date= : Tanggal acuan (YYYY-MM-DD), default hari ini}';

    protected $description = 'Terapkan denda keterlambatan pada tagihan yang melewati jatuh tempo dan masa tenggang';

    public function handle(LateFeeService $lateFees): int
    {
        try {
            $asOf = $this->option('date')
                ? Carbon::parse((string) $this->option('date'))->startOfDay()
                : today();
        } catch (Throwable) {
            $this->error('Format tanggal tidak valid. Gunakan YYYY-MM-DD.');

            return self::FAILURE;
        }

        $applied = $lateFees->applyAll($asOf);

        $this->info($applied > 0
            ? "{$applied} tagihan dikenai denda keterlambatan per {$asOf->toDateString()}."
            : "Tidak ada tagihan yang perlu dikenai denda per {$asOf->toDateString()}.");

        return self::SUCCESS;
    }
}
