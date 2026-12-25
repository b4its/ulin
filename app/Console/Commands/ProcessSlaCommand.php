<?php

namespace App\Console\Commands;

use App\Services\SlaService;
use Illuminate\Console\Command;

class ProcessSlaCommand extends Command
{
    protected $signature = 'ulin:process-sla';

    protected $description = 'Evaluasi peringatan Batas Waktu Layanan, eskalasi darurat otomatis, pengingat konfirmasi, dan penutupan otomatis tiket ULin secara idempoten.';

    public function handle(): int
    {
        $result = SlaService::processScheduledSweep();

        $this->info(sprintf(
            'Evaluasi Batas Waktu Layanan selesai: %d tiket dievaluasi, %d pengingat konfirmasi dikirim, %d tiket ditutup otomatis.',
            $result['evaluated'],
            $result['reminders'],
            $result['auto_closed']
        ));

        return self::SUCCESS;
    }
}
