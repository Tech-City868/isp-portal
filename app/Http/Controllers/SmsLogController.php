<?php

namespace App\Http\Controllers;

use App\Models\SmsLog;

class SmsLogController extends Controller
{
    public function index()
    {
        $logs = SmsLog::with('customer')->orderByDesc('id')->paginate(25);
        return view('sms.index', compact('logs'));
    }
}
