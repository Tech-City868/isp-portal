<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CustomerPortalController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->has('customer_id')) {
            return redirect()->route('my.dashboard');
        }
        return view('portal.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $key = 'cust-login:' . Str::lower($data['login']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            return back()->withErrors(['login' => "Onek bar chesta hoyeche. {$s} second pore abar try koro."]);
        }

        $c = Customer::where('pppoe_username', $data['login'])->orWhere('phone', $data['login'])->first();

        if (! $c || ! $c->portal_password || ! Hash::check($data['password'], $c->portal_password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['login' => 'ID/phone ba password thik nai.'])->onlyInput('login');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('customer_id', $c->id);

        return redirect()->route('my.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('customer_id');
        $request->session()->regenerateToken();
        return redirect()->route('my.login');
    }

    public function dashboard(Request $request)
    {
        $customer = $request->attributes->get('customer')->load('package');

        $dueTotal = $customer->invoices()
            ->whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as d')
            ->value('d');

        $invoices = $customer->invoices()->orderByDesc('billing_month')->limit(12)->get();

        $payments = \App\Models\Payment::with('invoice')
            ->where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->orderByDesc('id')->limit(10)->get();

        [$usageDown, $usageUp] = \App\Services\Usage::month($customer->pppoe_username);
        $isOnline = \App\Services\Usage::online($customer->pppoe_username);

        $packages = $customer->reseller_id ? collect() : \App\Models\Package::where('is_active', true)->orderBy('price')->get(['id', 'name', 'price', 'download_mbps']);
        $pendingChange = \App\Models\ChangeRequest::with('newPackage')->where('customer_id', $customer->id)->where('status', 'pending')->first();

        $tickets = \App\Models\Ticket::where('customer_id', $customer->id)->orderByDesc('id')->limit(8)->get();
        $ticketCats = \App\Models\TicketCategory::where('is_active', true)->orderBy('name')->get();

        return view('portal.dashboard', compact('customer', 'dueTotal', 'invoices', 'payments', 'usageDown', 'usageUp', 'isOnline', 'packages', 'pendingChange', 'tickets', 'ticketCats'));
    }

    public function invoice(Request $request, int $invoice)
    {
        $customer = $request->attributes->get('customer');
        $inv = $customer->invoices()->with('payments')->findOrFail($invoice);
        return view('portal.invoice', ['customer' => $customer->load('package'), 'invoice' => $inv]);
    }

    public function requestChange(Request $request)
    {
        $c = $request->attributes->get('customer');
        if ($c->reseller_id) {
            return back()->with('error', 'Package change er jonno tomar reseller er sathe jogajog koro.');
        }

        $data = $request->validate([
            'package_id' => ['required', \Illuminate\Validation\Rule::exists('packages', 'id')->where('is_active', true)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ((int) $data['package_id'] === (int) $c->package_id) {
            return back()->with('error', 'Ei package-i tomar ekhon ache.');
        }
        if (\App\Models\ChangeRequest::where('customer_id', $c->id)->where('status', 'pending')->exists()) {
            return back()->with('error', 'Tomar ekta request age-i pending ache.');
        }

        \App\Models\ChangeRequest::create([
            'customer_id' => $c->id, 'new_package_id' => (int) $data['package_id'],
            'note' => ($data['note'] ?? '') !== '' ? $data['note'] : null, 'status' => 'pending',
        ]);

        return back()->with('success', 'Request pathano hoyeche. Amra shigroi jogajog korbo.');
    }

    public function storeTicket(Request $request)
    {
        $c = $request->attributes->get('customer');
        $d = $request->validate([
            'category_id' => ['nullable', \Illuminate\Validation\Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $open = \App\Models\Ticket::where('customer_id', $c->id)->whereIn('status', ['open', 'in_progress'])->count();
        if ($open >= 3) {
            return back()->with('error', 'Tomar 3 ta ticket age-i open ache. Oi gulo resolve hole notun ticket kholo.');
        }

        $t = \App\Models\Ticket::make([
            'customer_id' => $c->id, 'category_id' => $d['category_id'] ?: null, 'subject' => $d['subject'],
            'description' => ($d['description'] ?? '') !== '' ? $d['description'] : null,
            'priority' => 'normal', 'status' => 'open', 'source' => 'customer', 'opened_by' => $c->name,
        ]);

        return redirect()->route('my.tickets.show', $t->id)->with('success', 'Ticket khola hoyeche: ' . $t->ticket_no);
    }

    public function showTicket(Request $request, int $ticket)
    {
        $c = $request->attributes->get('customer');
        $t = \App\Models\Ticket::with(['category', 'replies' => fn ($q) => $q->where('is_internal', false)])
            ->where('customer_id', $c->id)->findOrFail($ticket);
        return view('portal.ticket', ['customer' => $c, 'ticket' => $t]);
    }

    public function replyTicket(Request $request, int $ticket)
    {
        $c = $request->attributes->get('customer');
        $t = \App\Models\Ticket::where('customer_id', $c->id)->findOrFail($ticket);

        if ($t->status === 'closed') {
            return back()->with('error', 'Ei ticket closed. Notun ticket kholo.');
        }

        $d = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        \App\Models\TicketReply::create([
            'ticket_id' => $t->id, 'author_type' => 'customer', 'author_name' => $c->name, 'body' => $d['body'], 'is_internal' => false,
        ]);

        if ($t->status === 'resolved') {
            $t->update(['status' => 'open', 'resolved_at' => null, 'resolved_by' => null]);
        }

        return back()->with('success', 'Reply pathano hoyeche.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        $c = $request->attributes->get('customer');

        if (! Hash::check($request->input('current_password'), $c->portal_password)) {
            return back()->withErrors(['current_password' => 'Ager password thik nai.']);
        }

        $c->forceFill(['portal_password' => Hash::make($request->input('password'))])->save();
        return back()->with('success', 'Password bodle geche.');
    }
}
