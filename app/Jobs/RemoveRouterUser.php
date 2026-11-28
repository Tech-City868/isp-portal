<?php

namespace App\Jobs;

use App\Services\RouterSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class RemoveRouterUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(public int $serverId, public string $username)
    {
    }

    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(): void
    {
        $srv = DB::table('mikrotik_servers')->where('id', $this->serverId)->whereNotNull('api_password')->first();
        if ($srv) {
            RouterSync::remove($srv, $this->username);
        }
    }
}
