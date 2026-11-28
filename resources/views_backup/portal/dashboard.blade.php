@extends('layouts.customer')
@section('title', 'My Account')
@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-500">Welcome</div>
            <div class="text-lg font-semibold">{{ $customer->name }}</div>
            <div class="text-xs text-slate-500">{{ $customer->customer_code }} · {{ $customer->pppoe_username }}</div>
        </div>
        <span class="px-2 py-0.5 rounded-lg text-xs {{ $customer->status === 'active' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">{{ ucfirst($customer->status) }}</span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex items-center justify-between mb-2">
            <div class="font-medium">Ei mashe usage</div>
            <span class="px-2 py-0.5 rounded-lg text-xs {{ $isOnline ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $isOnline ? 'Online' : 'Offline' }}</span>
        </div>
        <div class="grid grid-cols-3 gap-3 text-sm">
            <div><div class="text-xs text-slate-500">Download</div><div class="font-semibold">{{ \App\Services\Usage::bytes($usageDown) }}</div></div>
            <div><div class="text-xs text-slate-500">Upload</div><div class="font-semibold">{{ \App\Services\Usage::bytes($usageUp) }}</div></div>
            <div><div class="text-xs text-slate-500">Total</div><div class="font-semibold">{{ \App\Services\Usage::bytes($usageDown + $usageUp) }}</div></div>
        </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Current package</div>
            <div class="text-lg font-semibold">{{ $customer->package->name ?? '-' }}</div>
            @if ($customer->package)
                <div class="text-sm text-slate-500">{{ $customer->package->download_mbps }} Mbps · ৳ {{ number_format($customer->package->price) }}/month</div>
            @endif
        </div>
        <div class="rounded-xl border p-4 {{ $dueTotal > 0 ? 'bg-amber-50 border-amber-200' : 'bg-green-50 border-green-200' }}">
            <div class="text-xs {{ $dueTotal > 0 ? 'text-amber-700' : 'text-green-700' }}">Total due</div>
            <div class="text-2xl font-semibold {{ $dueTotal > 0 ? 'text-amber-700' : 'text-green-700' }}">৳ {{ number_format($dueTotal) }}</div>
            @if ($dueTotal <= 0)
                <div class="text-sm text-green-700">Kono due nai. Dhonnobad!</div>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200">
        <div class="px-4 py-3 font-medium border-b border-slate-200">Bills</div>
        @forelse ($invoices as $i)
            @php $c = ['paid' => 'bg-green-50 text-green-700', 'partial' => 'bg-amber-50 text-amber-700', 'unpaid' => 'bg-red-50 text-red-700'][$i->status]; @endphp
            <a href="{{ route('my.invoice', $i->id) }}" class="flex items-center justify-between px-4 py-3 text-sm border-b border-slate-100 last:border-0 hover:bg-slate-50">
                <span>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $i->billing_month)->format('F Y') }}</span>
                <span class="flex items-center gap-3">
                    <span>৳ {{ number_format($i->amount) }}</span>
                    <span class="px-2 py-0.5 rounded-lg text-xs {{ $c }}">{{ ucfirst($i->status) }}</span>
                </span>
            </a>
        @empty
            <div class="px-4 py-6 text-sm text-slate-500">Ekhono kono bill nai.</div>
        @endforelse
    </div>

    <div class="bg-white rounded-xl border border-slate-200">
        <div class="px-4 py-3 font-medium border-b border-slate-200">Payment history</div>
        @forelse ($payments as $p)
            <div class="flex justify-between px-4 py-3 text-sm border-b border-slate-100 last:border-0">
                <span>{{ $p->paid_at?->format('d M Y') }} · {{ ucfirst($p->method) }} {{ $p->trx_id }}</span>
                <span class="text-green-600">৳ {{ number_format($p->amount) }}</span>
            </div>
        @empty
            <div class="px-4 py-6 text-sm text-slate-500">Ekhono kono payment nai.</div>
        @endforelse
    </div>

    <form method="POST" action="{{ route('my.password') }}" class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        @csrf
        <div class="font-medium">Password bodlao</div>
        @if ($errors->any())
            <div class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">{{ $errors->first() }}</div>
        @endif
        <input type="password" name="current_password" placeholder="Ager password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="password" name="password" placeholder="Notun password (min 6)" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="password" name="password_confirmation" placeholder="Notun password abar" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm hover:bg-indigo-700">Save</button>
    </form>
</div>
@endsection
