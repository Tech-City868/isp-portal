<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Lookup;
use App\Models\Package;
use App\Models\SmsLog;
use App\Services\Accounting;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    use RendersReports;

    private function range(Request $r): array
    {
        $from = $this->dateIn($r, 'from', now()->startOfMonth()->toDateString());
        $to = $this->dateIn($r, 'to', today()->toDateString());
        return $from > $to ? [$to, $from] : [$from, $to];
    }

    private function dateFilters(string $from, string $to): array
    {
        return [
            ['name' => 'from', 'label' => 'From', 'type' => 'date', 'default' => $from],
            ['name' => 'to', 'label' => 'To', 'type' => 'date', 'default' => $to],
        ];
    }

    private function tile(string $label, $value, string $color, string $icon): array
    {
        return compact('label', 'value', 'color', 'icon');
    }

    private function zoneOptions(): array
    {
        return ['' => 'All zone'] + Lookup::where('type', 'zone')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function hub()
    {
        return view('reports.hub');
    }

    public function billCollection(Request $request)
    {
        [$from, $to] = $this->range($request);
        $method = in_array($request->query('method'), Accounting::METHODS, true) ? $request->query('method') : null;
        $collector = trim((string) $request->query('collector', ''));
        $zone = ctype_digit((string) $request->query('zone')) ? (int) $request->query('zone') : null;

        $base = fn () => DB::table('payments as p')
            ->join('customers as c', 'c.id', '=', 'p.customer_id')
            ->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->where('p.status', 'completed')->whereDate('p.paid_at', '>=', $from)->whereDate('p.paid_at', '<=', $to)
            ->when($method, fn ($q) => $q->where('p.method', $method))
            ->when($collector !== '', fn ($q) => $q->where('p.received_by', $collector))
            ->when($zone, fn ($q) => $q->where('c.zone_id', $zone));

        $total = (float) $base()->sum('p.amount');
        $count = $base()->count();
        $clients = $base()->distinct()->count('p.customer_id');

        $grp = fn ($rows) => $rows->map(fn ($r) => [$r->k, (int) $r->n, (float) $r->t])->all();
        $byMethod = $grp($base()->groupBy('p.method')->selectRaw('p.method as k, COUNT(*) as n, SUM(p.amount) as t')->orderByDesc('t')->get());
        $byCollector = $grp($base()->groupBy('p.received_by')->selectRaw("COALESCE(p.received_by, '-') as k, COUNT(*) as n, SUM(p.amount) as t")->orderByDesc('t')->get());
        $byDay = $grp($base()->groupBy(DB::raw('DATE(p.paid_at)'))->selectRaw('DATE(p.paid_at) as k, COUNT(*) as n, SUM(p.amount) as t')->orderBy('k')->get());

        $rows = $base()->select('p.paid_at as at', 'c.name', 'c.pppoe_username', 'i.invoice_no', 'p.method', 'p.trx_id', 'p.received_by', 'p.amount')
            ->orderBy('p.paid_at')->limit(5000)->get()
            ->map(fn ($r) => [Carbon::parse($r->at)->format('d M Y, h:i A'), $r->name, $r->pppoe_username, $r->invoice_no ?: '-', ucfirst($r->method), $r->trx_id ?: '-', $r->received_by ?: '-', (float) $r->amount])->all();

        $collectors = ['' => 'All collector'] + DB::table('payments')->whereNotNull('received_by')->distinct()->orderBy('received_by')->pluck('received_by', 'received_by')->all();

        return $this->renderReport($request, [
            'file' => 'bill-collection', 'title' => 'Bill collection',
            'filters' => array_merge($this->dateFilters($from, $to), [
                ['name' => 'method', 'label' => 'Method', 'type' => 'select', 'options' => ['' => 'All method'] + array_combine(Accounting::METHODS, array_map('ucfirst', Accounting::METHODS))],
                ['name' => 'collector', 'label' => 'Collector', 'type' => 'select', 'options' => $collectors],
                ['name' => 'zone', 'label' => 'Zone', 'type' => 'select', 'options' => $this->zoneOptions()],
            ]),
            'tiles' => [
                $this->tile('Total collected', '৳ ' . number_format($total), 'cyan', 'wallet'),
                $this->tile('Payments', number_format($count), 'teal', 'credit-card'),
                $this->tile('Clients paid', number_format($clients), 'purple', 'users'),
                $this->tile('Average', '৳ ' . number_format($count ? $total / $count : 0), 'slate', 'chart'),
            ],
            'sections' => [
                ['title' => 'By method', 'columns' => [['Method'], ['Payments', 'int'], ['Amount', 'money']], 'rows' => array_map(fn ($r) => [ucfirst($r[0]), $r[1], $r[2]], $byMethod), 'total' => ['Total', $count, $total]],
                ['title' => 'By collector', 'columns' => [['Collector'], ['Payments', 'int'], ['Amount', 'money']], 'rows' => $byCollector],
                ['title' => 'By day', 'columns' => [['Date'], ['Payments', 'int'], ['Amount', 'money']], 'rows' => $byDay],
                ['title' => 'Details', 'columns' => [['Date'], ['Client'], ['PPPoE ID'], ['Invoice'], ['Method'], ['TrxID'], ['Received by'], ['Amount', 'money']], 'rows' => $rows, 'total' => ['', '', '', '', '', '', 'Total', $total]],
            ],
        ]);
    }

    public function discounts(Request $request)
    {
        [$from, $to] = $this->range($request);
        $q = trim((string) $request->query('q', ''));

        $base = fn () => DB::table('invoice_discounts as d')
            ->join('customers as c', 'c.id', '=', 'd.customer_id')
            ->join('invoices as i', 'i.id', '=', 'd.invoice_id')
            ->whereDate('d.created_at', '>=', $from)->whereDate('d.created_at', '<=', $to)
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('c.name', 'like', "%{$q}%")
                ->orWhere('c.pppoe_username', 'like', "%{$q}%")->orWhere('c.phone', 'like', "%{$q}%")));

        $rows = $base()->select('d.created_at as at', 'c.name', 'c.pppoe_username', 'i.invoice_no', 'i.billing_month', 'd.amount', 'd.reason', 'd.given_by')
            ->orderBy('d.created_at')->limit(5000)->get()
            ->map(fn ($r) => [Carbon::parse($r->at)->format('d M Y'), $r->name, $r->pppoe_username, $r->invoice_no, $r->billing_month, (float) $r->amount, $r->reason ?: '-', $r->given_by ?: '-'])->all();
        $by = $base()->groupBy('d.given_by')->selectRaw("COALESCE(d.given_by, '-') as k, COUNT(*) as n, SUM(d.amount) as t")->orderByDesc('t')->get()
            ->map(fn ($r) => [$r->k, (int) $r->n, (float) $r->t])->all();
        $sum = (float) $base()->sum('d.amount');
        $cnt = $base()->count();

        return $this->renderReport($request, [
            'file' => 'discount-report', 'title' => 'Discount report',
            'filters' => array_merge($this->dateFilters($from, $to), [['name' => 'q', 'label' => 'Client', 'type' => 'text']]),
            'tiles' => [$this->tile('Total discount', '৳ ' . number_format($sum), 'purple', 'credit-card'), $this->tile('Discounts given', number_format($cnt), 'cyan', 'file-text')],
            'sections' => [
                ['title' => 'By staff', 'columns' => [['Given by'], ['Count', 'int'], ['Amount', 'money']], 'rows' => $by],
                ['title' => 'Details', 'columns' => [['Date'], ['Client'], ['PPPoE ID'], ['Invoice'], ['Month'], ['Discount', 'money'], ['Reason'], ['Given by']], 'rows' => $rows, 'total' => ['', '', '', '', 'Total', $sum, '', '']],
            ],
            'note' => 'Discount dewa hoy Billing → Collect payment page theke.',
        ]);
    }

    public function customers(Request $request)
    {
        [$from, $to] = $this->range($request);
        $direct = fn () => DB::table('customers as c')->whereNull('c.reseller_id');

        $st = $direct()->selectRaw("COUNT(*) as total, COALESCE(SUM(c.status = 'active'), 0) as active, COALESCE(SUM(c.status = 'suspended'), 0) as blocked,
            COALESCE(SUM(c.status = 'disconnected'), 0) as left_c, COALESCE(SUM(c.is_vip = 1), 0) as vip, COALESCE(SUM(c.is_waiver = 1), 0) as waiver")->first();
        $reseller = DB::table('customers')->whereNotNull('reseller_id')->count();
        $new = $direct()->whereDate('c.created_at', '>=', $from)->whereDate('c.created_at', '<=', $to)->count();
        $left = $direct()->where('c.status', 'disconnected')->where('c.left_at', '>=', $from)->where('c.left_at', '<=', $to)->count();

        $byPackage = DB::table('customers as c')->leftJoin('packages as p', 'p.id', '=', 'c.package_id')->whereNull('c.reseller_id')
            ->groupBy('p.id', 'p.name', 'p.price')
            ->selectRaw("COALESCE(p.name, 'No package') as k, COALESCE(p.price, 0) as price, COUNT(*) as total, COALESCE(SUM(c.status = 'active'), 0) as active")
            ->orderByDesc('total')->get()->map(fn ($r) => [$r->k, (int) $r->total, (int) $r->active, (float) $r->price * (int) $r->active])->all();

        $byLookup = fn (string $col) => DB::table('customers as c')->leftJoin('lookups as l', 'l.id', '=', "c.{$col}")->whereNull('c.reseller_id')
            ->groupBy('l.id', 'l.name')->selectRaw("COALESCE(l.name, 'Not set') as k, COUNT(*) as total, COALESCE(SUM(c.status = 'active'), 0) as active")
            ->orderByDesc('total')->get()->map(fn ($r) => [$r->k, (int) $r->total, (int) $r->active])->all();

        $cols3 = [['Name'], ['Total clients', 'int'], ['Active', 'int']];

        return $this->renderReport($request, [
            'file' => 'customer-report', 'title' => 'Customer report',
            'filters' => $this->dateFilters($from, $to),
            'tiles' => [
                $this->tile('Total clients', number_format($st->total), 'cyan', 'users'),
                $this->tile('Active', number_format($st->active), 'teal', 'user-check'),
                $this->tile('New (selected range)', number_format($new), 'purple', 'user-plus'),
                $this->tile('Left (selected range)', number_format($left), 'slate', 'user-x'),
            ],
            'sections' => [
                ['title' => 'Status (direct clients)', 'columns' => [['Status'], ['Clients', 'int']], 'rows' => [
                    ['Active', (int) $st->active], ['Suspended', (int) $st->blocked], ['Left', (int) $st->left_c], ['VIP', (int) $st->vip], ['Waiver', (int) $st->waiver],
                    ['Reseller clients (alada)', $reseller],
                ], 'total' => ['Total direct clients', (int) $st->total]],
                ['title' => 'By package', 'columns' => [['Package'], ['Total clients', 'int'], ['Active', 'int'], ['Monthly bill (active)', 'money']], 'rows' => $byPackage],
                ['title' => 'By zone', 'columns' => $cols3, 'rows' => $byLookup('zone_id')],
                ['title' => 'By client type', 'columns' => $cols3, 'rows' => $byLookup('client_type_id')],
                ['title' => 'By connection type', 'columns' => $cols3, 'rows' => $byLookup('connection_type_id')],
            ],
        ]);
    }

    public function messages(Request $request)
    {
        [$from, $to] = $this->range($request);
        $type = trim((string) $request->query('type', ''));
        $status = in_array($request->query('status'), ['sent', 'logged', 'failed'], true) ? $request->query('status') : null;

        $base = fn () => DB::table('sms_logs as s')->whereDate('s.created_at', '>=', $from)->whereDate('s.created_at', '<=', $to)
            ->when($type !== '', fn ($q) => $q->where('s.type', $type))->when($status, fn ($q) => $q->where('s.status', $status));

        $sum = $base()->groupBy('s.type')->selectRaw("s.type as k, COUNT(*) as n, COALESCE(SUM(s.status = 'sent'), 0) as sent, COALESCE(SUM(s.status = 'logged'), 0) as logged, COALESCE(SUM(s.status = 'failed'), 0) as failed")
            ->orderByDesc('n')->get()->map(fn ($r) => [$r->k, (int) $r->n, (int) $r->sent, (int) $r->logged, (int) $r->failed])->all();
        $rows = $base()->orderBy('s.created_at')->limit(5000)->get(['s.created_at', 's.phone', 's.type', 's.status', 's.message'])
            ->map(fn ($r) => [Carbon::parse($r->created_at)->format('d M Y, h:i A'), $r->phone, $r->type, $r->status, mb_substr($r->message, 0, 120)])->all();

        $total = (int) $base()->count();
        $sent = (int) $base()->where('s.status', 'sent')->count();
        $failed = (int) $base()->where('s.status', 'failed')->count();
        $types = ['' => 'All type'] + DB::table('sms_logs')->distinct()->orderBy('type')->pluck('type', 'type')->all();

        return $this->renderReport($request, [
            'file' => 'messages-report', 'title' => 'Messages report',
            'filters' => array_merge($this->dateFilters($from, $to), [
                ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => $types],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['' => 'All', 'sent' => 'Sent', 'logged' => 'Logged (test)', 'failed' => 'Failed']],
            ]),
            'tiles' => [
                $this->tile('Total messages', number_format($total), 'cyan', 'message'),
                $this->tile('Sent', number_format($sent), 'teal', 'send'),
                $this->tile('Failed', number_format($failed), 'red', 'alert'),
                $this->tile('SMS balance', number_format((float) config('sms.balance')), 'slate', 'wallet'),
            ],
            'sections' => [
                ['title' => 'By type', 'columns' => [['Type'], ['Total', 'int'], ['Sent', 'int'], ['Logged', 'int'], ['Failed', 'int']], 'rows' => $sum],
                ['title' => 'Messages', 'columns' => [['Time'], ['Phone'], ['Type'], ['Status'], ['Message']], 'rows' => $rows],
            ],
        ]);
    }

    private function dueQuery(Request $r)
    {
        $zone = ctype_digit((string) $r->query('zone')) ? (int) $r->query('zone') : null;
        $pkg = ctype_digit((string) $r->query('package')) ? (int) $r->query('package') : null;
        $min = max(0, (float) $r->query('min_due', 1));

        return DB::table('invoices as i')->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->whereNull('c.reseller_id')->whereIn('i.status', ['unpaid', 'partial'])->where('c.status', '!=', 'disconnected')
            ->when($zone, fn ($x) => $x->where('c.zone_id', $zone))
            ->when($pkg, fn ($x) => $x->where('c.package_id', $pkg))
            ->when($r->query('overdue') === '1', fn ($x) => $x->where('i.due_date', '<', today()->toDateString()))
            ->groupBy('c.id', 'c.name', 'c.phone', 'c.pppoe_username')
            ->selectRaw('c.id, c.name, c.phone, c.pppoe_username, SUM(i.amount - i.paid_amount) as due, MIN(i.due_date) as oldest, MAX(i.invoice_no) as invoice')
            ->havingRaw('SUM(i.amount - i.paid_amount) >= ?', [$min])
            ->orderByDesc('due');
    }

    public function dueSms(Request $request)
    {
        $rows = $this->dueQuery($request)->limit(300)->get();
        $zones = $this->zoneOptions();
        $packages = Package::orderBy('price')->get(['id', 'name']);

        return view('reports.due_sms', ['rows' => $rows, 'zones' => $zones, 'packages' => $packages, 'qs' => (string) $request->getQueryString()]);
    }

    public function dueSmsSend(Request $request)
    {
        @set_time_limit(180);
        $d = $request->validate([
            'scope' => ['required', Rule::in(['selected', 'filtered'])],
            'ids' => ['array'], 'ids.*' => ['integer'],
            'filters' => ['nullable', 'string', 'max:2000'],
            'message' => ['required', 'string', 'max:300'],
        ]);

        parse_str((string) ($d['filters'] ?? ''), $params);
        $q = $this->dueQuery(Request::create('/', 'GET', is_array($params) ? $params : []));

        if ($d['scope'] === 'selected') {
            $ids = array_map('intval', $d['ids'] ?? []);
            if (! $ids) {
                return back()->with('error', 'Kono client select kora nai.');
            }
            $q->whereIn('c.id', $ids);
        }

        $skipToday = $request->boolean('skip_today');
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($q->limit(300)->get() as $r) {
            if ($skipToday && SmsLog::where('customer_id', $r->id)->where('type', 'due')->whereDate('created_at', today())->exists()) {
                $skipped++;
                continue;
            }
            $msg = strtr($d['message'], [
                '{name}' => $r->name, '{due}' => number_format((float) $r->due), '{invoice}' => $r->invoice,
                '{due_date}' => Carbon::parse($r->oldest)->format('d M'), '{id}' => $r->pppoe_username, '{company}' => config('sms.company'),
            ]);
            $log = Sms::send($r->phone, $msg, 'due', $r->id);
            $log->status === 'failed' ? $failed++ : $sent++;
        }

        return back()->with('success', "Due SMS: {$sent} ta (" . (config('sms.driver') === 'http' ? 'pathano' : 'log mode: asol SMS jay ni') . "), {$skipped} skip, {$failed} fail.");
    }

    public function processingFee(Request $request)
    {
        [$from, $to] = $this->range($request);
        $pct = (float) config('isp.gateway_fee_percent');

        $rows = [];
        $cust = DB::table('payments as p')->join('customers as c', 'c.id', '=', 'p.customer_id')
            ->where('p.status', 'completed')->where('p.received_by', 'bKash (online)')
            ->whereDate('p.paid_at', '>=', $from)->whereDate('p.paid_at', '<=', $to)
            ->get(['p.paid_at as at', 'c.name as who', 'p.trx_id', 'p.amount']);
        foreach ($cust as $r) {
            $rows[] = ['at' => Carbon::parse($r->at), 'src' => 'Customer', 'who' => $r->who, 'trx' => $r->trx_id, 'amt' => (float) $r->amount];
        }
        $res = DB::table('reseller_topups as t')->join('resellers as r', 'r.id', '=', 't.reseller_id')
            ->where('t.status', 'completed')->whereDate('t.updated_at', '>=', $from)->whereDate('t.updated_at', '<=', $to)
            ->get(['t.updated_at as at', 'r.name as who', 't.trx_id', 't.amount']);
        foreach ($res as $r) {
            $rows[] = ['at' => Carbon::parse($r->at), 'src' => 'Reseller', 'who' => $r->who, 'trx' => $r->trx_id, 'amt' => (float) $r->amount];
        }
        usort($rows, fn ($a, $b) => $a['at']->timestamp <=> $b['at']->timestamp);

        $total = array_sum(array_column($rows, 'amt'));
        $fee = round($total * $pct / 100, 2);

        return $this->renderReport($request, [
            'file' => 'processing-fee', 'title' => 'Payment processing fee',
            'filters' => $this->dateFilters($from, $to),
            'tiles' => [
                $this->tile('Online payments', '৳ ' . number_format($total), 'cyan', 'credit-card'),
                $this->tile('Fee (estimated)', '৳ ' . number_format($fee, 2), 'red', 'alert'),
                $this->tile('Net received', '৳ ' . number_format($total - $fee, 2), 'teal', 'wallet'),
                $this->tile('Fee rate', $pct . '%', 'slate', 'chart'),
            ],
            'sections' => [[
                'title' => 'Online payments (bKash)',
                'columns' => [['Date'], ['Source'], ['Name'], ['TrxID'], ['Amount', 'money'], ['Fee (est.)', 'money'], ['Net', 'money']],
                'rows' => array_map(fn ($r) => [$r['at']->format('d M Y, h:i A'), $r['src'], $r['who'], $r['trx'] ?: '-', $r['amt'], round($r['amt'] * $pct / 100, 2), round($r['amt'] - $r['amt'] * $pct / 100, 2)], $rows),
                'total' => ['', '', '', 'Total', $total, $fee, $total - $fee],
            ]],
            'note' => $pct > 0 ? 'Fee = amount × ' . $pct . '% (andaj). Asol charge gateway statement e dekho.'
                : 'Fee rate set kora nai. .env e GATEWAY_FEE_PERCENT=1.5 (tomar gateway er rate) dao, tarpor php artisan optimize:clear.',
        ]);
    }

    public function btrc(Request $request)
    {
        $month = $this->monthIn($request);
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $subs = fn () => DB::table('customers as c')->where('c.created_at', '<=', $end->toDateTimeString())
            ->where(fn ($q) => $q->where('c.status', '!=', 'disconnected')->orWhere('c.left_at', '>', $end->toDateString()));

        $total = $subs()->count();
        $active = $subs()->where('c.status', 'active')->count();
        $new = DB::table('customers')->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])->count();
        $left = DB::table('customers')->where('status', 'disconnected')->whereBetween('left_at', [$start->toDateString(), $end->toDateString()])->count();

        $byPackage = $subs()->leftJoin('packages as p', 'p.id', '=', 'c.package_id')->groupBy('p.id', 'p.name', 'p.download_mbps')
            ->selectRaw("COALESCE(p.name, 'No package') as k, COALESCE(p.download_mbps, 0) as sp, COUNT(*) as n")->orderByDesc('n')->get()
            ->map(fn ($r) => [$r->k, (int) $r->sp, (int) $r->n])->all();
        $byLookup = fn (string $col) => $subs()->leftJoin('lookups as l', 'l.id', '=', "c.{$col}")->groupBy('l.id', 'l.name')
            ->selectRaw("COALESCE(l.name, 'Not set') as k, COUNT(*) as n")->orderByDesc('n')->get()->map(fn ($r) => [$r->k, (int) $r->n])->all();

        $billed = (float) DB::table('invoices')->where('billing_month', $month)->sum('amount');
        $billedPaid = (float) DB::table('invoices')->where('billing_month', $month)->sum('paid_amount');
        $collected = (float) DB::table('payments')->where('status', 'completed')->whereBetween('paid_at', [$start->toDateTimeString(), $end->toDateTimeString()])->sum('amount');
        $resBill = (float) DB::table('reseller_charges')->whereBetween('charge_date', [$start->toDateString(), $end->toDateString()])->sum('amount');

        return $this->renderReport($request, [
            'file' => 'btrc-' . $month, 'title' => 'BTRC monthly report: ' . $start->format('F Y'),
            'filters' => [['name' => 'month', 'label' => 'Month', 'type' => 'month', 'default' => $month]],
            'tiles' => [
                $this->tile('Total subscribers', number_format($total), 'cyan', 'users'),
                $this->tile('Active', number_format($active), 'teal', 'user-check'),
                $this->tile('New this month', number_format($new), 'purple', 'user-plus'),
                $this->tile('Left this month', number_format($left), 'slate', 'user-x'),
            ],
            'sections' => [
                ['title' => 'Subscribers by package / speed', 'columns' => [['Package'], ['Speed (Mbps)', 'int'], ['Subscribers', 'int']], 'rows' => $byPackage, 'total' => ['Total', '', $total]],
                ['title' => 'By connection type', 'columns' => [['Type'], ['Subscribers', 'int']], 'rows' => $byLookup('connection_type_id')],
                ['title' => 'By client type', 'columns' => [['Type'], ['Subscribers', 'int']], 'rows' => $byLookup('client_type_id')],
                ['title' => 'By district', 'columns' => [['District'], ['Subscribers', 'int']], 'rows' => $byLookup('district_id')],
                ['title' => 'By upazila (thana)', 'columns' => [['Upazila'], ['Subscribers', 'int']], 'rows' => $byLookup('upazila_id')],
                ['title' => 'Revenue', 'columns' => [['Item'], ['Amount', 'money']], 'rows' => [
                    ['Billed (client invoices)', $billed], ['Collected against this month bills', $billedPaid], ['Due (this month bills)', $billed - $billedPaid],
                    ['Total collected in month (all bills)', $collected], ['Reseller billing (daily charge)', $resBill],
                ]],
            ],
            'note' => 'Ei report BTRC er official format na, shudhu summary. Bandwidth capacity/purchase Bandwidth module e gele add hobe. BTRC form er sample dile exact format e banabo. Subscriber ginti created/left date theke andaj.',
        ]);
    }

    public function financial(Request $request)
    {
        [$from, $to] = $this->range($request);
        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 366) {
            $from = Carbon::parse($to)->subDays(366)->toDateString();
        }
        $method = in_array($request->query('method'), Accounting::METHODS, true) ? $request->query('method') : null;
        $source = in_array($request->query('source'), ['Bill payment', 'Reseller fund', 'Income', 'Expense'], true) ? $request->query('source') : null;

        $moves = array_values(array_filter(Accounting::movements($method, $from, $to), fn ($r) => ! $source || $r['src'] === $source));

        $bySrc = [];
        foreach ($moves as $m) {
            $bySrc[$m['src']] ??= [$m['src'], 0, 0.0, 0.0];
            $bySrc[$m['src']][1]++;
            $bySrc[$m['src']][2] += $m['in'];
            $bySrc[$m['src']][3] += $m['out'];
        }
        $in = array_sum(array_column($moves, 'in'));
        $out = array_sum(array_column($moves, 'out'));

        return $this->renderReport($request, [
            'file' => 'financial-transactions', 'title' => 'Financial transactions',
            'filters' => array_merge($this->dateFilters($from, $to), [
                ['name' => 'source', 'label' => 'Source', 'type' => 'select', 'options' => ['' => 'All', 'Bill payment' => 'Bill payment', 'Reseller fund' => 'Reseller fund', 'Income' => 'Income', 'Expense' => 'Expense']],
                ['name' => 'method', 'label' => 'Method', 'type' => 'select', 'options' => ['' => 'All method'] + array_combine(Accounting::METHODS, array_map('ucfirst', Accounting::METHODS))],
            ]),
            'tiles' => [
                $this->tile('Total in', '৳ ' . number_format($in), 'teal', 'trending-up'),
                $this->tile('Total out', '৳ ' . number_format($out), 'red', 'trending-down'),
                $this->tile('Net', '৳ ' . number_format($in - $out), 'cyan', 'wallet'),
                $this->tile('Transactions', number_format(count($moves)), 'slate', 'file-text'),
            ],
            'sections' => [
                ['title' => 'By source', 'columns' => [['Source'], ['Count', 'int'], ['In', 'money'], ['Out', 'money']], 'rows' => array_values($bySrc), 'total' => ['Total', count($moves), $in, $out]],
                ['title' => 'Transactions', 'columns' => [['Date'], ['Source'], ['Description'], ['Method'], ['Reference'], ['In', 'money'], ['Out', 'money']],
                    'rows' => array_map(fn ($m) => [$m['at']->format('d M Y'), $m['src'], $m['desc'], ucfirst($m['method']), $m['ref'] ?: '-', $m['in'] ?: '', $m['out'] ?: ''], $moves),
                    'total' => ['', '', '', '', 'Total', $in, $out]],
            ],
        ]);
    }
}
