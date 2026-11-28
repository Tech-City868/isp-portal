<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lookup;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    private function filtered(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $assigned = (string) $r->query('assigned', '');

        return Ticket::with('customer.zone', 'category')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('ticket_no', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")->orWhere('pppoe_username', 'like', "%{$q}%"))))
            ->when(ctype_digit((string) $r->query('category')), fn ($x) => $x->where('category_id', (int) $r->query('category')))
            ->when(in_array($r->query('priority'), self::PRIORITIES, true), fn ($x) => $x->where('priority', $r->query('priority')))
            ->when(ctype_digit((string) $r->query('zone')), fn ($x) => $x->whereHas('customer', fn ($c) => $c->where('zone_id', (int) $r->query('zone'))))
            ->when($assigned !== '', fn ($x) => $x->where('assigned_to', $assigned));
    }

    private function common(): array
    {
        return [
            'categories' => TicketCategory::orderBy('name')->get(),
            'zones' => Lookup::where('type', 'zone')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'staff' => Ticket::whereNotNull('assigned_to')->distinct()->pluck('assigned_to')
                ->merge(Ticket::whereNotNull('resolved_by')->distinct()->pluck('resolved_by'))
                ->merge(\Illuminate\Support\Facades\DB::table('employees')->where('status', 'active')->pluck('name'))->unique()->sort()->values(),
        ];
    }

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['open', 'in_progress'], true) ? $request->query('status') : null;

        $tickets = $this->filtered($request)->whereIn('status', $status ? [$status] : ['open', 'in_progress'])
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('tickets.index', array_merge($this->common(), ['tickets' => $tickets, 'mode' => 'open']));
    }

    public function history(Request $request)
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('from')) ? $request->query('from') : null;
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('to')) ? $request->query('to') : null;
        $solver = (string) $request->query('solver', '');

        $tickets = $this->filtered($request)->whereIn('status', ['resolved', 'closed'])
            ->when($from, fn ($x) => $x->whereDate('resolved_at', '>=', $from))
            ->when($to, fn ($x) => $x->whereDate('resolved_at', '<=', $to))
            ->when($solver !== '', fn ($x) => $x->where('resolved_by', $solver))
            ->orderByDesc('resolved_at')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('tickets.index', array_merge($this->common(), ['tickets' => $tickets, 'mode' => 'history']));
    }

    public function create(Request $request)
    {
        return view('tickets.create', array_merge($this->common(), ['prefill' => (string) $request->query('client', '')]));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'client' => ['required', 'string', 'max:64'],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(self::PRIORITIES)],
            'assigned_to' => ['nullable', 'string', 'max:100'],
        ]);

        $customer = Customer::where('pppoe_username', $d['client'])->orWhere('customer_code', $d['client'])->orWhere('phone', $d['client'])->first();
        if (! $customer) {
            return back()->withErrors(['client' => 'Ei PPPoE ID / code / phone er kono client paoa jayni.'])->withInput();
        }

        $t = Ticket::make([
            'customer_id' => $customer->id,
            'category_id' => $d['category_id'] ?: null,
            'subject' => $d['subject'],
            'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null,
            'priority' => $d['priority'],
            'status' => 'open',
            'source' => 'admin',
            'opened_by' => auth()->user()->name,
            'assigned_to' => ($d['assigned_to'] ?? '') !== '' ? $d['assigned_to'] : null,
        ]);

        return redirect()->route('tickets.show', $t->id)->with('success', 'Ticket khola hoyeche: ' . $t->ticket_no);
    }

    public function show(int $ticket)
    {
        $ticket = Ticket::with('customer.package', 'customer.zone', 'category', 'replies')->findOrFail($ticket);
        return view('tickets.show', array_merge($this->common(), ['ticket' => $ticket]));
    }

    public function reply(Request $request, int $ticket)
    {
        $ticket = Ticket::findOrFail($ticket);
        if ($ticket->status === 'closed') {
            return back()->with('error', 'Closed ticket e reply kora jay na. Age status bodle open koro.');
        }

        $d = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $internal = $request->boolean('is_internal');

        TicketReply::create([
            'ticket_id' => $ticket->id, 'author_type' => 'admin', 'author_name' => auth()->user()->name,
            'body' => $d['body'], 'is_internal' => $internal,
        ]);

        if (! $internal && $ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        return back()->with('success', $internal ? 'Internal note add hoyeche.' : 'Reply pathano hoyeche.');
    }

    public function update(Request $request, int $ticket)
    {
        $ticket = Ticket::with('customer')->findOrFail($ticket);
        $d = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'priority' => ['required', Rule::in(self::PRIORITIES)],
            'category_id' => ['nullable', 'exists:ticket_categories,id'],
            'assigned_to' => ['nullable', 'string', 'max:100'],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        $assigned = ($d['assigned_to'] ?? '') !== '' ? $d['assigned_to'] : null;
        $done = in_array($d['status'], ['resolved', 'closed'], true);
        $wasDone = in_array($ticket->status, ['resolved', 'closed'], true);

        $data = [
            'status' => $d['status'], 'priority' => $d['priority'], 'category_id' => $d['category_id'] ?: null,
            'assigned_to' => $assigned,
            'resolution' => ($d['resolution'] ?? '') !== '' ? $d['resolution'] : $ticket->resolution,
        ];

        if ($done) {
            $data['resolved_at'] = $ticket->resolved_at ?? now();
            $data['resolved_by'] = $ticket->resolved_by ?: ($assigned ?: auth()->user()->name);
            $data['closed_at'] = $d['status'] === 'closed' ? ($ticket->closed_at ?? now()) : null;
        } else {
            $data['resolved_at'] = null;
            $data['resolved_by'] = null;
            $data['closed_at'] = null;
        }

        $ticket->update($data);

        if ($done && ! $wasDone) {
            try {
                Sms::send($ticket->customer->phone,
                    sprintf('Your support ticket %s has been resolved. Contact us if the problem continues. - %s', $ticket->ticket_no, config('sms.company')),
                    'ticket', $ticket->customer_id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Ticket update hoyeche.');
    }
}
