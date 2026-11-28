<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

class SuspendExpired extends Command
{
    protected $signature = 'clients:suspend-expired';
    protected $description = 'Expiry date pare gele active client (direct + reseller) auto suspend kore';

    public function handle(): int
    {
        $today = now()->toDateString();
        $n = 0;

        Customer::where('status', 'active')
            ->where('is_vip', false)->where(fn ($q) => $q->whereNull('extended_until')->orWhere('extended_until', '<', now()->toDateString()))
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->chunkById(200, function ($customers) use (&$n) {
                foreach ($customers as $c) {
                    $c->update(['status' => 'suspended', 'suspend_reason' => 'expired', 'reseller_blocked' => false]);
                    $n++;
                }
            });

        $this->info("{$n} jon client suspend hoyeche (expiry date pare geche).");
        return self::SUCCESS;
    }
}
