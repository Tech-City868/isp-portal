<?php

namespace App\Jobs;

use App\Services\Mikrotik;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class KickRouterUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;
    public int $timeout = 45;

    public function __construct(public int $serverId, public string $username)
    {
    }

    public function handle(): void
    {
        $srv = DB::table('mikrotik_servers')->where('id', $this->serverId)->whereNotNull('api_password')->first();
        if ($srv) {
            Mikrotik::kick($srv, $this->username);
        }
    }
}
