<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\InvoiceMaker;
use Illuminate\Console\Command;

class GenerateInvoices extends Command
{
    protected $signature = 'billing:generate {month? : YYYY-MM (default: current month)}';
    protected $description = 'Active customer der jonno monthly invoice toiri kore';

    public function handle(): int
    {
        $month = $this->argument('month') ?: now()->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Month format YYYY-MM hote hobe (jemon 2026-11).');
            return self::FAILURE;
        }

        $created = 0;

        Customer::with('package')->whereNull('reseller_id')->where('status', 'active')->where('is_waiver', false)
            ->chunkById(500, function ($customers) use ($month, &$created) {
                foreach ($customers as $c) {
                    $inv = InvoiceMaker::ensure($c, $month);
                    if ($inv && $inv->wasRecentlyCreated) {
                        $created++;
                    }
                }
            });

        $this->info("{$month}: {$created} ta notun invoice toiri hoyeche.");
        return self::SUCCESS;
    }
}
