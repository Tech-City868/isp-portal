<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ServerList
{
    /** Client form er Server dropdown: portal e register kora router, na thakle Router 1/2 */
    public static function names(?string $current = null)
    {
        $n = DB::table('mikrotik_servers')->where('is_active', true)->orderBy('name')->pluck('name');
        if ($n->isEmpty()) {
            $n = collect(['Router 1', 'Router 2']);
        }
        if ($current && ! $n->contains($current)) {
            $n->push($current);
        }
        return $n;
    }
}
