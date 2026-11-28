<?php

namespace App\Http\Controllers;

use App\Services\RouterSync;

class ClientToolsController extends Controller
{
    public function sync()
    {
        $n = RouterSync::queueAll();

        return back()->with($n ? 'success' : 'error', $n
            ? "{$n} ta client router e push er jonno queue e dewa hoyeche. Queue worker chalu thakle kichukkhon e hoye jabe."
            : 'Kono client paoa jayni jar Server (router) set ache ar server active + API credential ache.');
    }
}
