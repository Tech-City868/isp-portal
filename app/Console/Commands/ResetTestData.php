<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;

class ResetTestData extends Command
{
    protected $signature = 'portal:reset-test-data {--clients} {--resellers} {--accounting} {--yes} {--no-backup}';
    protected $description = 'Test client, bill, payment ityadi muche fresh kore dey (age backup nay)';

    private const GROUPS = [
        'clients' => [
            'Client, bill, invoice, payment, SMS log, ticket, import history, online session',
            ['invoice_discounts', 'online_payments', 'payments', 'invoices', 'sms_logs', 'ticket_replies', 'tickets', 'client_schedules', 'change_requests',
             'client_requests', 'import_rows', 'import_batches', 'reseller_charges', 'customers', 'radacct', 'radcheck', 'radreply', 'radusergroup', 'radpostauth'],
        ],
        'resellers' => [
            'Reseller wallet, fund history, daily charge (reseller account thakbe, balance 0 hobe)',
            ['reseller_transactions', 'reseller_topups', 'fund_requests', 'reseller_notices', 'reseller_charges'],
        ],
        'accounting' => [
            'Income, expense, journal, bandwidth bill/sale, purchase, stock sale, payroll (opening balance ar setup thakbe)',
            ['incomes', 'expenses', 'journal_lines', 'journal_entries', 'bandwidth_payments', 'bandwidth_receipts', 'bandwidth_bills', 'bandwidth_sales',
             'purchase_payments', 'purchase_lines', 'purchases', 'inv_sales', 'inv_issues', 'payroll_items', 'payrolls'],
        ],
    ];

    public function handle(): int
    {
        $any = $this->option('clients') || $this->option('resellers') || $this->option('accounting');
        $pick = [];

        foreach (self::GROUPS as $key => [$label, $tables]) {
            $rows = [];
            foreach ($tables as $t) {
                if (Schema::hasTable($t)) {
                    $rows[] = [$t, DB::table($t)->count()];
                }
            }
            $this->newLine();
            $this->info("[{$key}] {$label}");
            $this->table(['Table', 'Rows'], $rows);
            $on = $any ? (bool) $this->option($key) : $this->confirm("{$key} group muchbe?", $key === 'clients');
            if ($on) {
                $pick[] = $key;
            }
        }

        if (! $pick) {
            $this->warn('Kichu select kora hoyni.');
            return self::SUCCESS;
        }
        if (! $this->option('yes') && ! $this->confirm('Sure? (' . implode(', ', $pick) . ') muche jabe, undo kora jabe na.', false)) {
            return self::FAILURE;
        }

        if (! $this->option('no-backup') && ! $this->backup()) {
            $this->error('Backup hoyni, tai kichu muchlam na. (--no-backup diye backup chara chalate paro.)');
            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($pick as $key) {
            foreach (self::GROUPS[$key][1] as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->truncate();
                }
            }
            if ($key === 'resellers' && Schema::hasTable('resellers')) {
                DB::table('resellers')->update(['balance' => 0]);
            }
        }
        Schema::enableForeignKeyConstraints();
        Cache::forget('dash_finance_cards');

        $this->info('Fresh hoye geche. Dashboard refresh koro.');
        return self::SUCCESS;
    }

    private function backup(): bool
    {
        $c = config('database.connections.' . config('database.default'));
        $dir = storage_path('app/backups');
        @mkdir($dir, 0750, true);
        $file = $dir . '/before-reset-' . now()->format('Ymd-His') . '.sql.gz';

        $r = Process::timeout(900)->env([
            'MYSQL_PWD' => (string) ($c['password'] ?? ''), 'BK_H' => (string) ($c['host'] ?? '127.0.0.1'), 'BK_P' => (string) ($c['port'] ?? 3306),
            'BK_U' => (string) $c['username'], 'BK_D' => (string) $c['database'], 'BK_F' => $file,
        ])->run(['bash', '-c', 'set -o pipefail; mysqldump --single-transaction --quick --no-tablespaces -h "$BK_H" -P "$BK_P" -u "$BK_U" "$BK_D" | gzip > "$BK_F"']);

        $ok = $r->successful() && is_file($file) && filesize($file) > 200;
        $this->line($ok ? "Backup: {$file}" : 'Backup error: ' . trim(substr($r->errorOutput(), 0, 200)));
        return $ok;
    }
}
