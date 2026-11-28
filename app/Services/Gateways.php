<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Gateways
{
    public static function row(string $g): ?object
    {
        return DB::table('payment_gateways')->where('gateway', $g)->first();
    }

    public static function creds(string $g): array
    {
        $r = self::row($g);
        if (! $r || ! $r->credentials) {
            return [];
        }
        try {
            return json_decode(Crypt::decryptString($r->credentials), true) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** DB te setting thakle seta, na thakle purono .env */
    public static function bkash(): array
    {
        $r = self::row('bkash');
        if (! $r) {
            return ['mode' => (string) config('bkash.mode'), 'username' => (string) config('bkash.username'), 'password' => (string) config('bkash.password'),
                'app_key' => (string) config('bkash.app_key'), 'app_secret' => (string) config('bkash.app_secret')];
        }
        $c = self::creds('bkash');
        return ['mode' => $r->mode, 'username' => $c['username'] ?? '', 'password' => $c['password'] ?? '', 'app_key' => $c['app_key'] ?? '', 'app_secret' => $c['app_secret'] ?? ''];
    }

    public static function nagad(): array
    {
        $r = self::row('nagad');
        return ['mode' => $r->mode ?? 'sandbox'] + self::creds('nagad');
    }

    public static function setting(string $g): array
    {
        return $g === 'bkash' ? self::bkash() : self::nagad();
    }

    /** $who: customer | reseller */
    public static function available(string $g, string $who): bool
    {
        $r = self::row($g);
        if (! $r) {
            return $g === 'bkash';  // setting save na kora porjonto purono .env cholbe
        }
        if (! $r->is_enabled || ! ($who === 'reseller' ? $r->for_reseller : $r->for_customer)) {
            return false;
        }
        $t = today()->toDateString();
        if ($r->activation_date && $r->activation_date > $t) {
            return false;
        }
        return ! ($r->expiry_date && $r->expiry_date < $t);
    }
}
