@extends('layouts.admin')
@section('pretitle', 'Report')
@section('title', 'All report')
@section('content')
@php
    $groups = [
        'Billing & collection' => [
            ['Bill collection', 'reports.bill-collection', 'Date/method/collector wise collection'],
            ['Discount report', 'reports.discounts', 'Dewa discount'],
            ['Due customer SMS', 'reports.due-sms', 'Due client der SMS pathao'],
            ['Pay. processing fee', 'reports.processing-fee', 'Online payment fee (andaj)'],
            ['Billing list', 'invoices.index', 'Mashik bill'],
        ],
        'Client & messages' => [
            ['Customer report', 'reports.customers', 'Status, package, zone wise'],
            ['Messages report', 'reports.messages', 'SMS summary'],
            ['BTRC monthly report', 'reports.btrc', 'Subscriber ar revenue summary'],
            ['Support history', 'tickets.history', 'Resolved ticket'],
        ],
        'Accounting' => [
            ['Financial transactions', 'reports.financial', 'Shob taka ashar/jaoar hisab'],
            ['Profit loss', 'accounts.profit-loss', 'Lav-khoti'],
            ['Cash book', 'accounts.cash-book', 'Cash/method wise'],
            ['Daily account', 'accounts.daily-account', 'Dainik hisab'],
            ['Trial balance', 'accounts.trial-balance', 'Debit-credit mil'],
            ['Balance sheet', 'accounts.balance-sheet', 'Asset, liability, equity'],
            ['Compare profit loss', 'accounts.compare-pl', 'Mash wise lav-khoti'],
            ['Accounting transactions', 'accounts.transactions', 'Ledger (account wise)'],
            ['Bandwidth purchase bill', 'bandwidth.bills', 'Provider bill ar payment'],
            ['Bandwidth sale bill', 'bandwidth.sales', 'POP bill ar receipt'],
            ['Stock & sales', 'inventory.stock', 'Inventory'],
        ],
        'HR & payroll' => [
            ['Salary sheet', 'hr.salary-sheet', 'Month wise salary'],
            ['Salary sheet (old)', 'hr.salary-sheet-old', 'Purono mash er summary'],
            ['Attendance', 'hr.attendance', 'Hajira'],
        ],
        'Reseller' => [
            ['Daily charges', 'reseller-charges.index', 'Reseller daily bill'],
            ['Funding history', 'reseller-funding.index', 'Reseller fund'],
        ],
    ];
@endphp
<div class="row row-cards">
@foreach ($groups as $title => $items)
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><h3 class="card-title">{{ $title }}</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($items as $it)
                <a href="{{ route($it[1]) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                    <span class="fw-bold">{{ $it[0] }}</span><span class="text-secondary">{{ $it[2] }}</span>
                </a>
            @endforeach
        </div>
    </div></div>
@endforeach
</div>
@endsection
