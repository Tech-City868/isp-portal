<?php

namespace App\Console\Commands;

use App\Models\Reseller;
use App\Services\ResellerBilling;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ChargeResellers extends Command
{
    protected $signature = 'reseller:charge {date? : YYYY-MM-DD (default: aj)} {--back=0 : Pichoner koyek din-o charge koro (catch-up)}';
    protected $description = 'Reseller er user der daily charge reseller balance theke kate';

    public function handle(): int
    {
        $arg = $this->argument('date');
        $dates = [];

        if ($arg) {
            try {
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $arg)) {
                    throw new \InvalidArgumentException('format');
                }
                $dates[] = Carbon::createFromFormat('Y-m-d', $arg)->startOfDay();
            } catch (\Throwable $e) {
                $this->error('Date format YYYY-MM-DD hote hobe (jemon 2026-11-22).');
                return self::FAILURE;
            }
        } else {
            $back = max(0, min(10, (int) $this->option('back')));
            for ($i = $back; $i >= 0; $i--) {
                $dates[] = now()->subDays($i)->startOfDay();
            }
        }

        $users = 0;
        $amount = 0.0;
        $warn = [];

        foreach (Reseller::pluck('id') as $id) {
            foreach ($dates as $d) {
                [$u, $a, $m] = ResellerBilling::chargeRows((int) $id, $d);
                $users += $u;
                $amount += $a;
                $warn = array_merge($warn, $m);
            }
            ResellerBilling::blockIfNegative((int) $id);
            if ($r = Reseller::find($id)) {
                ResellerBilling::lowBalanceCheck($r);
            }
        }

        $this->info("{$users} user charge hoyeche, mot ৳ " . number_format($amount, 2));
        if ($warn) {
            $this->warn('Tariff nai (charge hoyni): ' . implode(', ', array_unique($warn)));
        }

        return self::SUCCESS;
    }
}
