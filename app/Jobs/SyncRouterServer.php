<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Services\Mikrotik;
use App\Services\RouterSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SyncRouterServer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(public int $serverId, public array $ids)
    {
    }

    public function handle(): void
    {
        $srv = DB::table('mikrotik_servers')->where('id', $this->serverId)->first();
        if (! $srv || ! $srv->is_active || ! $srv->api_password) {
            return;
        }

        $api = Mikrotik::connect($srv);
        try {
            foreach (Customer::whereIn('id', $this->ids)->get() as $c) {
                try {
                    RouterSync::apply($srv, $api, $c);
                    Customer::where('id', $c->id)->update(['router_synced_at' => now(), 'router_sync_error' => null]);
                } catch (\Throwable $e) {
                    Customer::where('id', $c->id)->update(['router_sync_error' => mb_substr($e->getMessage(), 0, 250)]);
                }
            }
        } finally {
            $api->close();
        }
    }
}
