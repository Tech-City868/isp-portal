<?php

namespace App\Http\Controllers;

use App\Models\OnlinePayment;

class AppPayResultController extends Controller
{
    public function show(int $op)
    {
        $p = OnlinePayment::findOrFail($op);

        return response()->view('app.pay_result', ['p' => $p])->header('Cache-Control', 'no-store');
    }
}
