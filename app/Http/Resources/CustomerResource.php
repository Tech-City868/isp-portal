<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Services\Usage;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class CustomerResource extends JsonResource
{
    public function toArray($request): array
    {
        $c = $this->resource;
        $unpaid = fn () => $c->invoices()->whereIn('status', ['unpaid', 'partial']);

        $due = (float) $unpaid()->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')->value('d');
        $nextDue = $unpaid()->min('due_date');
        $last = Payment::where('customer_id', $c->id)->where('status', 'completed')->orderByDesc('id')->first(['amount', 'paid_at', 'method']);
        $p = $c->package;

        return [
            'code' => $c->customer_code,
            'name' => $c->name,
            'phone' => $c->phone,
            'address' => $c->address,
            'username' => $c->pppoe_username,
            'status' => $c->status,
            'suspend_reason' => $c->suspend_reason,
            'is_reseller_client' => (bool) $c->reseller_id,
            'is_waiver' => (bool) $c->is_waiver,
            'package' => $p ? ['name' => $p->name, 'download_mbps' => (int) $p->download_mbps, 'upload_mbps' => (int) $p->upload_mbps, 'price' => (float) $p->price] : null,
            'monthly_bill' => (float) ($c->monthly_bill ?? $p?->price ?? 0),
            'billing_day' => $c->billing_day,
            'expiry_date' => $c->expiry_date?->toDateString(),
            'online' => Usage::openSessions()->where('username', $c->pppoe_username)->exists(),
            'due_total' => $due,
            'next_due_date' => $nextDue ? Carbon::parse($nextDue)->toDateString() : null,
            'last_payment' => $last ? [
                'amount' => (float) $last->amount, 'method' => $last->method,
                'paid_at' => $last->paid_at ? Carbon::parse($last->paid_at)->toIso8601String() : null,
            ] : null,
            'must_change_password' => (bool) $c->must_change_password,
        ];
    }
}
