<?php

namespace App\Jobs;

use App\Services\RouterSessions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class PollRouter implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;
    public int $timeout = 45;
    public int $uniqueFor = 50;

    public function __construct(public int $serverId)
    {
    }

    public function uniqueId(): string
    {
        return 'poll-' . $this->serverId;
    }

    public function handle(): void
    {
        $srv = DB::table('mikrotik_servers')->where('id', $this->serverId)->first();
        if (! $srv || ! $srv->is_active || ! $srv->api_password) {
            return;
        }

        try {
            [$active] = RouterSessions::poll($srv);
            DB::table('mikrotik_servers')->where('id', $srv->id)->update(['last_status' => 'ok', 'last_checked_at' => now(), 'last_message' => "PPPoE online: {$active}"]);
        } catch (\Throwable $e) {
            DB::table('mikrotik_servers')->where('id', $srv->id)->update(['last_status' => 'fail', 'last_checked_at' => now(), 'last_message' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }
}
