<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class Nagad
{
    private static function base(array $c): string
    {
        return ($c['mode'] ?? 'sandbox') === 'live'
            ? 'https://api.mynagad.com/api/dfs'
            : 'http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0/api/dfs';
    }

    private static function pem(string $key, string $type): string
    {
        $key = trim($key);
        if (str_contains($key, '-----BEGIN')) {
            return $key;
        }
        return "-----BEGIN {$type}-----\n" . chunk_split(preg_replace('/\s+/', '', $key), 64, "\n") . "-----END {$type}-----";
    }

    private static function encrypt(array $data, string $pgPub): string
    {
        if (! openssl_public_encrypt(json_encode($data), $out, self::pem($pgPub, 'PUBLIC KEY'))) {
            throw new \RuntimeException('Nagad PG public key thik na');
        }
        return base64_encode($out);
    }

    private static function sign(array $data, string $priv): string
    {
        if (! openssl_sign(json_encode($data), $sig, self::pem($priv, 'PRIVATE KEY'), OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Merchant private key thik na');
        }
        return base64_encode($sig);
    }

    private static function decrypt(string $b64, string $priv): array
    {
        if (! openssl_private_decrypt(base64_decode($b64), $out, self::pem($priv, 'PRIVATE KEY'))) {
            throw new \RuntimeException('Nagad reply decrypt hoyni (key mile ni)');
        }
        return json_decode($out, true) ?: [];
    }

    private static function headers(string $ip): array
    {
        return ['X-KM-Api-Version' => 'v-0.2.0', 'X-KM-IP-V4' => $ip, 'X-KM-Client-Type' => 'PC_WEB'];
    }

    private static function need(array $c): void
    {
        foreach (['merchant_id', 'pg_public_key', 'merchant_private_key'] as $k) {
            if (empty($c[$k])) {
                throw new \RuntimeException('Nagad credential adhura (' . $k . ')');
            }
        }
    }

    /** Step 1: initialize. [paymentReferenceId, challenge] */
    private static function initialize(string $orderId, string $ip, array $c): array
    {
        self::need($c);
        $sens = ['merchantId' => $c['merchant_id'], 'datetime' => now()->format('YmdHis'), 'orderId' => $orderId, 'challenge' => bin2hex(random_bytes(20))];

        $res = Http::timeout(30)->withHeaders(self::headers($ip))->post(self::base($c) . "/check-out/initialize/{$c['merchant_id']}/{$orderId}", [
            'dateTime' => $sens['datetime'],
            'sensitiveData' => self::encrypt($sens, $c['pg_public_key']),
            'signature' => self::sign($sens, $c['merchant_private_key']),
        ])->json() ?? [];

        if (empty($res['sensitiveData'])) {
            throw new \RuntimeException('Nagad initialize fail: ' . mb_substr(json_encode($res), 0, 300));
        }
        $d = self::decrypt($res['sensitiveData'], $c['merchant_private_key']);
        if (empty($d['paymentReferenceId']) || empty($d['challenge'])) {
            throw new \RuntimeException('Nagad initialize reply thik na');
        }
        return [$d['paymentReferenceId'], $d['challenge']];
    }

    /** @return array{url:string,payment_ref:string} */
    public static function start(string $orderId, float $amount, string $callbackUrl, string $ip): array
    {
        $c = Gateways::nagad();
        [$ref, $challenge] = self::initialize($orderId, $ip, $c);

        $sens = ['merchantId' => $c['merchant_id'], 'orderId' => $orderId, 'currencyCode' => '050', 'amount' => number_format($amount, 2, '.', ''), 'challenge' => $challenge];
        $res = Http::timeout(30)->withHeaders(self::headers($ip))->post(self::base($c) . "/check-out/complete/{$ref}", [
            'sensitiveData' => self::encrypt($sens, $c['pg_public_key']),
            'signature' => self::sign($sens, $c['merchant_private_key']),
            'merchantCallbackURL' => $callbackUrl,
            'additionalMerchantInfo' => ['order' => $orderId],
        ])->json() ?? [];

        if (strtolower((string) ($res['status'] ?? '')) !== 'success' || empty($res['callBackUrl'])) {
            throw new \RuntimeException('Nagad complete fail: ' . mb_substr(json_encode($res), 0, 300));
        }
        return ['url' => $res['callBackUrl'], 'payment_ref' => $ref];
    }

    public static function verify(string $paymentRef, string $ip): array
    {
        return Http::timeout(30)->withHeaders(self::headers($ip))->get(self::base(Gateways::nagad()) . '/verify/payment/' . $paymentRef)->json() ?? [];
    }

    /** @return array{0:bool,1:string} */
    public static function test(string $ip): array
    {
        try {
            $c = Gateways::nagad();
            [$ref] = self::initialize('T' . now()->format('ymdHis') . random_int(10, 99), $ip, $c);
            return [true, 'Nagad ' . ($c['mode'] ?? 'sandbox') . ' e connect hoyeche (initialize sofol, ref: ' . substr($ref, 0, 12) . '...).'];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }
}
