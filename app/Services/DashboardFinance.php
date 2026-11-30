<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardFinance
{
    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') ?: '0';
    }

    /** Table/column na thakle 0 dey (module pore bananor por auto kaj korbe) */
    private static function sumMonth(string $table, string $dateCol, string $amountCol = 'amount', array $where = []): float
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $dateCol)) {
            return 0.0;
        }
        $q = DB::table($table)->whereMonth($dateCol, now()->month)->whereYear($dateCol, now()->year);
        foreach ($where as $col => $val) {
            $q->where($col, $val);
        }
        return (float) $q->sum($amountCol);
    }

    private static function due(string $table, string $total, string $paid): float
    {
        if (! Schema::hasTable($table)) {
            return 0.0;
        }
        return (float) DB::table($table)->selectRaw("COALESCE(SUM({$total} - {$paid}), 0) as d")->value('d');
    }

    public static function cards(): array
    {
        return Cache::remember('dash_finance_cards', 60, function () {
            $month = now()->format('Y-m');

            $monthlyBill = (float) DB::table('invoices')->where('billing_month', $month)->sum('amount');

            $discount = Schema::hasTable('invoice_discounts')
                ? (float) DB::table('invoice_discounts')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('amount') : 0.0;

            $credits = fn () => DB::table('reseller_transactions')->where('type', 'credit')
                ->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);

            $credited = (float) $credits()->sum('amount');
            $popFund = (float) $credits()->whereRaw("COALESCE(created_by, '') != 'bKash (online)'")->sum('amount');
            $popBill = (float) DB::table('reseller_charges')
                ->whereMonth('charge_date', now()->month)->whereYear('charge_date', now()->year)->sum('amount');
            $receivable = abs((float) DB::table('resellers')->where('balance', '<', 0)->sum('balance'))
                + (\Illuminate\Support\Facades\Schema::hasTable('reseller_fund_invoices') ? (float) DB::table('reseller_fund_invoices')->selectRaw('COALESCE(SUM(fund_amount - discount - paid_amount), 0) as d')->value('d') : 0.0);

            $cash = \App\Services\Accounting::balanceAt('cash', null);

            $svc = self::sumMonth('incomes', 'income_date', 'amount', ['type' => 'service']);
            $prod = self::sumMonth('incomes', 'income_date', 'amount', ['type' => 'product']);
            $income = self::sumMonth('incomes', 'income_date');
            $expense = self::sumMonth('expenses', 'expense_date');

            $bwPaid = self::sumMonth('bandwidth_payments', 'paid_date');
            $bwDue = self::due('bandwidth_bills', 'amount', 'paid_amount');
            $bwPop = self::sumMonth('bandwidth_receipts', 'received_date');
            $salary = self::sumMonth('payrolls', 'paid_at', 'net', ['status' => 'paid']);
            $purDue = self::due('purchases', 'total', 'paid');
            $purPaid = self::sumMonth('purchase_payments', 'paid_date');

            $r = fn ($label, $v, $caption, $icon, $route = null) => [
                'label' => $label, 'value' => self::fmt($v), 'caption' => $caption, 'icon' => $icon, 'route' => $route,
            ];

            return [
                $r('Monthly bill', $monthlyBill, 'Current month total customer monthly bill', 'calendar', 'invoices.index'),
                $r('Discount', $discount, 'Current month total discount amount', 'credit-card'),
                $r('Service sales invoice', $svc, 'Monthly installation fee & others service sales', 'wallet'),
                $r('Product sales invoice', $prod, 'Current month total product sales', 'chart'),
                $r('Income', $income, 'Current month total income amount', 'chart'),
                $r('Expense', $expense, 'Current month total expense amount', 'chart'),
                $r('Credited amount', $credited, 'Monthly credited amount of resellers', 'credit-card', 'reseller-funding.index'),
                $r('POP fund', $popFund, 'Monthly given fund amount to resellers', 'wallet', 'reseller-funding.index'),
                $r('POP bill', $popBill, 'Monthly received amount from resellers', 'credit-card', 'reseller-charges.index'),
                $r('Receivable amount', $receivable, 'Monthly receivable amount from resellers', 'alert', 'resellers.index'),
                $r('B.Width provider bill', $bwPaid, 'Monthly paid amount to B.Width providers', 'chart'),
                $r('B.Width provider due', $bwDue, 'All over B.Width providers payable due', 'credit-card'),
                $r('B.Width POP bill', $bwPop, 'Monthly received amount from B.Width POPs', 'credit-card'),
                $r('Paid salary', $salary, 'Current month total paid salary amount', 'credit-card'),
                $r('SMS balance', (float) config('sms.balance'), 'This is your total sms balance amount', 'message', 'sms.index'),
                $r('Purchase payable due', $purDue, 'All over inventory purchase payable due', 'credit-card'),
                $r('Purchase paid amount', $purPaid, 'Current month total inventory purchase paid amount', 'credit-card'),
                $r('Cash on hand', $cash, 'Cash balance (opening + received - paid)', 'wallet'),
            ];
        });
    }
}
