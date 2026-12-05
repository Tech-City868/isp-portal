<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    private function inv(object $i): array
    {
        $due = $i->due_date ? Carbon::parse($i->due_date) : null;

        return [
            'id' => $i->id, 'invoice_no' => $i->invoice_no, 'billing_month' => $i->billing_month,
            'amount' => (float) $i->amount, 'paid' => (float) $i->paid_amount, 'discount' => (float) ($i->discount ?? 0),
            'due' => round((float) $i->amount - (float) $i->paid_amount, 2), 'status' => $i->status,
            'due_date' => $due?->toDateString(),
            'overdue' => in_array($i->status, ['unpaid', 'partial'], true) && $due && $due->lt(today()),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $per = min(max((int) $request->query('per_page', 12), 1), 36);
        $status = in_array($request->query('status'), ['unpaid', 'partial', 'paid'], true) ? $request->query('status') : null;

        $p = DB::table('invoices')->where('customer_id', $c->id)->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('billing_month')->orderByDesc('id')->paginate($per);
        $total = (float) DB::table('invoices')->where('customer_id', $c->id)->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d');

        return response()->json([
            'data' => collect($p->items())->map(fn ($i) => $this->inv($i))->values(),
            'meta' => ['page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total(), 'total_due' => $total],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $i = DB::table('invoices')->where('customer_id', $c->id)->where('id', $id)->first();
        if (! $i) {
            return response()->json(['message' => 'Bill paoa jayni.', 'code' => 'not_found'], 404);
        }

        $pays = DB::table('payments')->where('invoice_id', $id)->where('status', 'completed')->orderBy('id')->get(['id', 'amount', 'method', 'trx_id', 'paid_at'])
            ->map(fn ($p) => [
                'id' => $p->id, 'amount' => (float) $p->amount, 'method' => $p->method, 'trx_id' => $p->trx_id,
                'paid_at' => $p->paid_at ? Carbon::parse($p->paid_at)->toIso8601String() : null,
            ]);

        return response()->json(['data' => $this->inv($i) + ['payments' => $pays]]);
    }

    public function payments(Request $request): JsonResponse
    {
        $c = $request->attributes->get('customer');
        $per = min(max((int) $request->query('per_page', 20), 1), 50);

        $p = DB::table('payments as p')->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->where('p.customer_id', $c->id)->where('p.status', 'completed')->orderByDesc('p.id')
            ->select('p.id', 'p.amount', 'p.method', 'p.trx_id', 'p.paid_at', 'i.invoice_no', 'i.billing_month')->paginate($per);

        return response()->json([
            'data' => collect($p->items())->map(fn ($x) => [
                'id' => $x->id, 'amount' => (float) $x->amount, 'method' => $x->method, 'trx_id' => $x->trx_id,
                'invoice_no' => $x->invoice_no, 'billing_month' => $x->billing_month,
                'paid_at' => $x->paid_at ? Carbon::parse($x->paid_at)->toIso8601String() : null,
            ])->values(),
            'meta' => ['page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total()],
        ]);
    }
}
