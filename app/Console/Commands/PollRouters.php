<?php

namespace App\Console\Commands;

use App\Jobs\PollRouter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PollRouters extends Command
{
    protected $signature = 'routers:poll';
    protected $description = 'Shob router theke active PPPoE session ane (queue e)';

    public function handle(): int
    {
        $n = 0;
        foreach (DB::table('mikrotik_servers')->where('is_active', true)->whereNotNull('api_password')->pluck('id') as $id) {
            PollRouter::dispatch((int) $id)->onQueue('router');
            $n++;
        }
        $this->info("{$n} ta router poll queue e dewa hoyeche.");
        return self::SUCCESS;
    }
}
