@extends('layouts.admin')
@section('pretitle', 'Resellers')
@section('title', $reseller->exists ? 'Edit reseller' : 'New reseller')
@section('content')
<div class="row"><div class="col-lg-7">
    <form method="POST" action="{{ $reseller->exists ? route('resellers.update', $reseller) : route('resellers.store') }}" class="card">
        @csrf
        @if ($reseller->exists) @method('PUT') @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Name</label>
                    <input name="name" value="{{ old('name', $reseller->name) }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Phone (login ID)</label>
                    <input name="phone" value="{{ old('phone', $reseller->phone) }}" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Email (optional)</label>
                    <input type="email" name="email" value="{{ old('email', $reseller->email) }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        @foreach (['active', 'suspended'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $reseller->status) === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select></div>
                <div class="col-md-6"><label class="form-label">Server / Router</label>
                    <select name="router_id" class="form-select">
                        <option value="">Default / Any router</option>
                        @foreach ($routers ?? [] as $rt)
                            <option value="{{ $rt->id }}" @selected((string) old('router_id', $reseller->router_id) === (string) $rt->id)>
                                {{ $rt->name ?? ('Router #' . $rt->id) }}{{ !empty($rt->ip) ? ' (' . $rt->ip . ')' : '' }}
                            </option>
                        @endforeach
                    </select></div>
                <div class="col-md-6"><label class="form-label">Address</label>
                    <input name="address" value="{{ old('address', $reseller->address) }}" class="form-control"></div>
                <div class="col-12">
                    <label class="form-check">
                        <input type="checkbox" name="auto_pay" value="1" class="form-check-input" @checked(old('auto_pay', $reseller->auto_pay))>
                        <span class="form-check-label">Auto-pay: reseller er customer er bill balance theke auto katbe (Part 2 e kaj korbe)</span>
                    </label>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ $reseller->exists ? route('resellers.show', $reseller) : route('resellers.index') }}" class="btn btn-link">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
</div></div>
@endsection
