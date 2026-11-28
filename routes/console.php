<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('billing:generate')->monthlyOn(1, '00:10');

\Illuminate\Support\Facades\Schedule::command('billing:suspend-overdue --grace=3')->dailyAt('00:10');

\Illuminate\Support\Facades\Schedule::command('billing:remind --days=3')->dailyAt('10:00');

\Illuminate\Support\Facades\Schedule::command('reseller:charge --back=2')->dailyAt('00:05');

\Illuminate\Support\Facades\Schedule::command('reseller:charge --back=2')->dailyAt('00:05');

\Illuminate\Support\Facades\Schedule::command('clients:suspend-expired')->dailyAt('00:20');

\Illuminate\Support\Facades\Schedule::command('clients:apply-scheduled')->dailyAt('00:15');
\Illuminate\Support\Facades\Schedule::command('routers:poll')->everyMinute();
