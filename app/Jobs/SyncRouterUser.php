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

class SyncRouterUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 90;

    public function __construct(public int $customerId, public array $opts = [], public ?string $oldUser = null, public ?string $oldRouter = null)
    {
    }

    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(): void
    {
        $c = Customer::find($this->customerId);
        if (! $c) {
            return;
        }

        // Router ba username bodlale purono jaygar secret muche dao
        if ($this->oldRouter && $this->oldRouter !== $c->router) {
            if ($old = RouterSync::server($this->oldRouter)) {
                RouterSync::remove($old, $this->oldUser ?: $c->pppoe_username);
            }
        } elseif ($this->oldUser && $this->oldUser !== $c->pppoe_username && ($srv0 = RouterSync::server($c->router))) {
            RouterSync::remove($srv0, $this->oldUser);
        }

        $srv = RouterSync::server($c->router);
        if (! $srv) {
            Customer::where('id', $c->id)->update(['router_sync_error' => $c->router ? 'Server inactive ba API credential nai' : null]);
            return;
        }

        $api = Mikrotik::connect($srv);
        try {
            RouterSync::apply($srv, $api, $c, $this->opts);
            if (! empty($this->opts['kick'])) {
                RouterSync::kickOn($api, $c->pppoe_username);
            }
        } finally {
            $api->close();
        }

        Customer::where('id', $c->id)->update(['router_synced_at' => now(), 'router_sync_error' => null]);
    }

    public function failed(\Throwable $e): void
    {
        Customer::where('id', $this->customerId)->update(['router_sync_error' => mb_substr($e->getMessage(), 0, 250)]);
    }
}
