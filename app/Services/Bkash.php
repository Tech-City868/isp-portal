<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Bkash
{
    public static function isMock(): bool
    {
        return Gateways::bkash()['mode'] === 'mock';
    }

    private static function base(array $c): string
    {
        return $c['mode'] === 'live' ? config('bkash.base.live') : config('bkash.base.sandbox');
    }

    private static function token(bool $fresh = false): string
    {
        $c = Gateways::bkash();
        $key = 'bkash_id_token_' . md5($c['mode'] . $c['app_key']);
        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, 3000, function () use ($c) {
            $res = Http::timeout(30)->acceptJson()
                ->withHeaders(['username' => $c['username'], 'password' => $c['password']])
                ->post(self::base($c) . '/checkout/token/grant', ['app_key' => $c['app_key'], 'app_secret' => $c['app_secret']])->json();

            if (empty($res['id_token'])) {
                throw new \RuntimeException('bKash token pawa jayni: ' . json_encode($res));
            }
            return $res['id_token'];
        });
    }

    private static function call(string $path, array $body): array
    {
        $c = Gateways::bkash();
        return Http::timeout(30)->acceptJson()
            ->withHeaders(['authorization' => self::token(), 'x-app-key' => $c['app_key']])
            ->post(self::base($c) . $path, $body)->json() ?? [];
    }

    /** $op e amount, merchant_invoice, payment_id thakte hobe (customer ba reseller payment) */
    public static function create(object $op, string $payerRef, string $callbackRoute = 'my.bkash.callback', string $mockRoute = 'my.bkash.mock'): array
    {
        if (self::isMock()) {
            $pid = 'MOCK' . Str::upper(Str::random(12));
            return ['statusCode' => '0000', 'paymentID' => $pid, 'bkashURL' => route($mockRoute, ['paymentID' => $pid])];
        }

        return self::call('/checkout/create', [
            'mode' => '0011',
            'payerReference' => $payerRef,
            'callbackURL' => route($callbackRoute),
            'amount' => number_format((float) $op->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $op->merchant_invoice,
        ]);
    }

    public static function execute(object $op): array
    {
        if (self::isMock()) {
            return [
                'statusCode' => '0000', 'transactionStatus' => 'Completed', 'trxID' => 'MOCK' . Str::upper(Str::random(8)),
                'amount' => number_format((float) $op->amount, 2, '.', ''), 'merchantInvoiceNumber' => $op->merchant_invoice, 'paymentID' => $op->payment_id,
            ];
        }

        return self::call('/checkout/execute', ['paymentID' => $op->payment_id]);
    }

    /** @return array{0:bool,1:string} */
    public static function test(): array
    {
        $c = Gateways::bkash();
        if ($c['mode'] === 'mock') {
            return [true, 'Mock mode (test), asol bKash e connect hoyni.'];
        }
        if (! $c['app_key'] || ! $c['app_secret'] || ! $c['username'] || ! $c['password']) {
            return [false, 'Chartai credential (App Key, App Secret, Username, Password) dao.'];
        }
        try {
            self::token(true);
            return [true, 'bKash ' . $c['mode'] . ' e connect hoyeche (token paoa geche).'];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }
}
