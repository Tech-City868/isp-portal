<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

class SuspendOverdue extends Command
{
    protected $signature = 'billing:suspend-overdue {--grace=0 : Due date er koyDin pore suspend hobe}';
    protected $description = 'Due date er por bill na dile active customer ke suspend kore';

    public function handle(): int
    {
        $grace = max(0, (int) $this->option('grace'));
        $cutoff = now()->subDays($grace)->toDateString();
        $count = 0;

        Customer::whereNull('reseller_id')->where('status', 'active')->where('is_vip', false)->where(fn ($q) => $q->whereNull('extended_until')->orWhere('extended_until', '<', now()->toDateString()))
            ->whereHas('invoices', function ($q) use ($cutoff) {
                $q->whereIn('status', ['unpaid', 'partial'])->where('due_date', '<', $cutoff);
            })
            ->chunkById(200, function ($customers) use (&$count) {
                foreach ($customers as $c) {
                    $c->update(['status' => 'suspended', 'suspend_reason' => 'overdue']);
                    $count++;
                }
            });

        $this->info("{$count} jon customer suspend hoyeche (grace: {$grace} din).");
        return self::SUCCESS;
    }
}
