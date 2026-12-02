<?php

namespace App\Http\Controllers;

use App\Services\DashboardFinance;
use App\Services\Usage;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $month = now()->format('Y-m');
        $year = now()->year;

        $c = DB::table('customers')->whereNull('reseller_id')->selectRaw(
            "COUNT(*) as total,
             COALESCE(SUM(status='active'),0) as active,
             COALESCE(SUM(status='suspended'),0) as blocked,
             COALESCE(SUM(status='disconnected'),0) as left_c,
             COALESCE(SUM(created_at >= ?),0) as new_month,
             COALESCE(SUM(status='active' AND expiry_date IS NOT NULL AND expiry_date < ?),0) as expired",
            [$monthStart, $today]
        )->first();

        $inv = DB::table('invoices')->where('billing_month', $month)->selectRaw(
            "COUNT(*) as billing,
             COALESCE(SUM(status='paid'),0) as paid,
             COALESCE(SUM(status='partial'),0) as partial,
             COALESCE(SUM(status='unpaid'),0) as unpaid"
        )->first();

        $renewed = DB::table('payments')->where('status', 'completed')
            ->whereMonth('paid_at', now()->month)->whereYear('paid_at', $year)
            ->distinct()->count('customer_id');

$onlineNow = (int) Usage::openSessions()
    ->join('customers', 'customers.pppoe_username', '=', 'radacct.username')
    ->whereNull('customers.reseller_id')
    ->distinct()
    ->count('radacct.username');
        $totalDue = DB::table('invoices')->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as due')->value('due');
        $collectedMonth = DB::table('payments')->where('status', 'completed')
            ->whereMonth('paid_at', now()->month)->whereYear('paid_at', $year)->sum('amount');
        $collectedToday = DB::table('payments')->where('status', 'completed')->whereDate('paid_at', $today)->sum('amount');

        $resellerClients = DB::table('customers')->whereNotNull('reseller_id')->count();
        $resellerBalance = DB::table('resellers')->sum('balance');

        $rawNew = DB::table('customers')->whereNull('reseller_id')->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, COUNT(*) as n')->groupBy('m')->pluck('n', 'm');
        $rawPay = DB::table('payments')->where('status', 'completed')->whereYear('paid_at', $year)
            ->selectRaw('MONTH(paid_at) as m, SUM(amount) as total')->groupBy('m')->pluck('total', 'm');

        $newSeries = [];
        $paySeries = [];
        $activeSeries = [];
        foreach (range(1, now()->month) as $m) {
            $d = now()->setDate($year, $m, 1);
            $end = $m === now()->month ? now()->endOfDay() : $d->copy()->endOfMonth();
            $label = $d->format('M');
            $newSeries[] = ['label' => $label, 'value' => (float) ($rawNew[$m] ?? 0)];
            $paySeries[] = ['label' => $label, 'value' => (float) ($rawPay[$m] ?? 0)];
            $activeSeries[] = ['label' => $label, 'value' => (float) DB::table('customers')->whereNull('reseller_id')
                ->where('status', '!=', 'disconnected')->where('created_at', '<=', $end)->count()];
        }

        $topUnpaid = DB::table('invoices')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->whereNull('customers.reseller_id')
            ->whereIn('invoices.status', ['unpaid', 'partial'])
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.pppoe_username')
            ->select('customers.id', 'customers.name', 'customers.phone', 'customers.pppoe_username')
            ->selectRaw('SUM(invoices.amount) as billed, SUM(invoices.amount - invoices.paid_amount) as due')
            ->orderByDesc('due')->limit(20)->get();

        $x = DB::table('customers')->whereNull('reseller_id')->selectRaw(
            "COALESCE(SUM(is_waiver = 1), 0) as waiver,
             COALESCE(SUM(is_vip = 1), 0) as vip,
             COALESCE(SUM(extended_until IS NOT NULL AND extended_until >= ?), 0) as extended,
             COALESCE(SUM(status = 'disconnected' AND left_at >= ?), 0) as left_month",
            [$today, now()->startOfMonth()->toDateString()]
        )->first();

        $tk = DB::table('tickets')->selectRaw(
            "COALESCE(SUM(status = 'open'), 0) as open_c,
             COALESCE(SUM(status = 'in_progress'), 0) as prog,
             COALESCE(SUM(status IN ('resolved', 'closed') AND resolved_at >= ?), 0) as solved",
            [now()->startOfMonth()->toDateTimeString()]
        )->first();
        $pendingTickets = (int) $tk->open_c + (int) $tk->prog;

        $mkSeries = fn ($rows) => $rows->map(fn ($r) => ['label' => (string) $r->label, 'value' => (float) $r->value])->all();
        $thisMonthTickets = fn () => DB::table('tickets')->join('customers', 'customers.id', '=', 'tickets.customer_id')
            ->whereYear('tickets.created_at', $year)->whereMonth('tickets.created_at', now()->month);

        $zoneProblems = $mkSeries($thisMonthTickets()->leftJoin('lookups as z', 'z.id', '=', 'customers.zone_id')
            ->groupBy('z.id', 'z.name')->selectRaw("COALESCE(z.name, 'No zone') as label, COUNT(*) as value")
            ->orderByDesc('value')->limit(8)->get());
        $subZoneProblems = $mkSeries($thisMonthTickets()->leftJoin('lookups as sz', 'sz.id', '=', 'customers.sub_zone_id')
            ->groupBy('sz.id', 'sz.name')->selectRaw("COALESCE(sz.name, 'No sub zone') as label, COUNT(*) as value")
            ->orderByDesc('value')->limit(8)->get());

        $rawT = DB::table('tickets')->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, COUNT(*) as n')->groupBy('m')->pluck('n', 'm');
        $monthProblems = [];
        foreach (range(1, now()->month) as $m) {
            $monthProblems[] = ['label' => now()->setDate($year, $m, 1)->format('M'), 'value' => (float) ($rawT[$m] ?? 0)];
        }

        $solvers = $mkSeries(DB::table('tickets')->whereNotNull('resolved_by')->whereIn('status', ['resolved', 'closed'])
            ->whereYear('resolved_at', $year)->whereMonth('resolved_at', now()->month)
            ->groupBy('resolved_by')->selectRaw('resolved_by as label, COUNT(*) as value')->orderByDesc('value')->limit(8)->get());

        $finance = DashboardFinance::cards();

        return view('dashboard', compact(
            'c', 'inv', 'renewed', 'onlineNow', 'totalDue', 'collectedMonth', 'collectedToday',
            'resellerClients', 'resellerBalance', 'newSeries', 'paySeries', 'activeSeries', 'topUnpaid', 'finance', 'x', 'tk', 'pendingTickets', 'zoneProblems', 'subZoneProblems', 'monthProblems', 'solvers'
        ));
    }
}
