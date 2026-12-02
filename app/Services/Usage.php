<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Usage
{
    /** Interim update 5 min, tai 15 min er moddhe update ashle online dhora hoy */
    public static function openSessions()
    {
        return DB::table('radacct')
            ->whereNull('acctstoptime')
            ->whereRaw('COALESCE(acctupdatetime, acctstarttime) >= ?', [now()->subMinutes(15)->toDateTimeString()]);            ->whereRaw('COALESCE(acctupdatetime, acctstarttime) >= ?', [NOW() - INTERVAL 15 MINUTE');
    }

    public static function onlineCount(): int
    {
        return (int) self::openSessions()->distinct()->count('username');
    }

    public static function online(string $username): bool
    {
        return self::openSessions()->where('username', $username)->exists();
    }

    /** @return array{0:int,1:int} [download, upload] bytes, ei mashe */
    public static function month(string $username): array
    {
        $row = DB::table('radacct')
            ->where('username', $username)
            ->whereRaw("acctstarttime >= DATE_FORMAT(NOW(), '%Y-%m-01')")
            ->selectRaw('COALESCE(SUM(acctoutputoctets),0) as down, COALESCE(SUM(acctinputoctets),0) as up')
            ->first();

        // MikroTik er shote: Output = customer download, Input = customer upload
        return [(int) $row->down, (int) $row->up];
    }

    public static function bytes($b): string
    {
        $b = (float) $b;
        if ($b >= 1073741824) {
            return number_format($b / 1073741824, 2) . ' GB';
        }
        if ($b >= 1048576) {
            return number_format($b / 1048576, 1) . ' MB';
        }
        return number_format($b / 1024, 0) . ' KB';
    }

    public static function duration($sec): string
    {
        $sec = (int) $sec;
        $d = intdiv($sec, 86400);
        $h = intdiv($sec % 86400, 3600);
        $m = intdiv($sec % 3600, 60);
        return ($d ? "{$d}d " : '') . "{$h}h {$m}m";
    }
}
