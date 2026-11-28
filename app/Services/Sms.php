<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;

class Sms
{
    /** 01XXXXXXXXX / +8801XXXXXXXXX -> 8801XXXXXXXXX */
    public static function normalize(string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '880')) {
            $d = substr($d, 3);
        }
        $d = ltrim($d, '0');
        if (strlen($d) !== 10 || $d[0] !== '1') {
            return null;
        }
        return '880' . $d;
    }

    public static function send(string $phone, string $message, string $type = 'general', ?int $customerId = null): SmsLog
    {
        $number = self::normalize($phone);

        $log = SmsLog::create([
            'customer_id' => $customerId,
            'phone' => $number ?? $phone,
            'type' => $type,
            'message' => $message,
            'status' => 'pending',
        ]);

        if (! $number) {
            $log->update(['status' => 'failed', 'response' => 'Phone number thik nai']);
            return $log;
        }

        if (config('sms.driver') !== 'http') {
            $log->update(['status' => 'logged', 'response' => 'Log mode: SMS pathano hoyni']);
            return $log;
        }

        try {
            $cfg = config('sms.http');
            $query = strtr((string) $cfg['query'], [
                '{number}' => urlencode($number),
                '{message}' => urlencode($message),
            ]);
            parse_str($query, $params);

            $req = Http::timeout(15);
            $res = strtoupper($cfg['method']) === 'POST'
                ? $req->asForm()->post($cfg['url'], $params)
                : $req->get($cfg['url'], $params);

            $body = $res->body();
            $ok = $res->successful() && (empty($cfg['success']) || str_contains($body, $cfg['success']));

            $log->update(['status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($body, 0, 500)]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 500)]);
        }

        return $log;
    }
}
