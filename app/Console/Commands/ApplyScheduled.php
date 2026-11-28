<?php

namespace App\Console\Commands;

use App\Models\ClientSchedule;
use App\Services\ScheduleRunner;
use Illuminate\Console\Command;

class ApplyScheduled extends Command
{
    protected $signature = 'clients:apply-scheduled';
    protected $description = 'Aj ba age-r date er scheduled client change gulo apply kore';

    public function handle(): int
    {
        $ok = 0;
        $fail = 0;

        ClientSchedule::where('status', 'scheduled')->whereDate('run_on', '<=', today())
            ->orderBy('id')->chunkById(100, function ($rows) use (&$ok, &$fail) {
                foreach ($rows as $s) {
                    ScheduleRunner::apply($s) ? $ok++ : $fail++;
                }
            });

        $this->info("{$ok} ta sofol, {$fail} ta fail.");
        return self::SUCCESS;
    }
}
