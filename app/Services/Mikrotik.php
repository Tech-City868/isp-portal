<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Mikrotik
{
    public static function connect(object $s): RouterOsApi
    {
        if (! $s->api_username || ! $s->api_password) {
            throw new \RuntimeException('API username/password set kora nai');
        }
        $api = new RouterOsApi();
        $api->connect($s->ip, (int) ($s->api_port ?: 8728), $s->api_username, Crypt::decryptString($s->api_password), (int) ($s->api_timeout ?: 10), (bool) $s->api_ssl);
        return $api;
    }

    /** @return array{0:bool,1:string} */
    public static function test(int $id): array
    {
        $s = DB::table('mikrotik_servers')->where('id', $id)->first();
        if (! $s) {
            return [false, 'Server paoa jayni'];
        }

        try {
            $api = self::connect($s);
            $res = $api->cmd(['/system/resource/print'])[0] ?? [];
            $act = $api->cmd(['/ppp/active/print', '=count-only='])[0]['ret'] ?? '?';
            $api->close();
            $msg = 'RouterOS ' . ($res['version'] ?? '?') . ' · ' . ($res['board-name'] ?? '?') . ' · uptime ' . ($res['uptime'] ?? '?')
                . ' · CPU ' . ($res['cpu-load'] ?? '?') . '% · PPPoE active ' . $act;
            DB::table('mikrotik_servers')->where('id', $id)->update(['last_status' => 'ok', 'last_checked_at' => now(), 'last_message' => mb_substr($msg, 0, 255)]);
            return [true, $msg];
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 250);
            DB::table('mikrotik_servers')->where('id', $id)->update(['last_status' => 'fail', 'last_checked_at' => now(), 'last_message' => $msg]);
            return [false, $msg];
        }
    }

    public static function secrets(object $s): array
    {
        $api = self::connect($s);
        $rows = $api->cmd(['/ppp/secret/print']);
        $api->close();
        return $rows;
    }

    /** Active PPPoE session kete dey. Koyta session chilo seta return kore */
    public static function kick(object $s, string $username): int
    {
        $api = self::connect($s);
        $n = 0;
        foreach ($api->cmd(['/ppp/active/print', '?name=' . $username]) as $r) {
            if (! empty($r['.id'])) {
                $api->cmd(['/ppp/active/remove', '=.id=' . $r['.id']]);
                $n++;
            }
        }
        $api->close();
        return $n;
    }

    /** Router er secret theke import er row banay */
    public static function secretRows(array $secrets, string $server): array
    {
        $rows = [];
        foreach ($secrets as $kv) {
            if (empty($kv['name']) || ! in_array(strtolower($kv['service'] ?? 'any'), ['pppoe', 'any'], true)) {
                continue;
            }
            $comment = (string) ($kv['comment'] ?? '');
            $phone = preg_match('/(?:\+?88)?(01[3-9]\d{8})/', $comment, $m) ? $m[1] : '';
            $name = trim(preg_replace('/(?:\+?88)?01[3-9]\d{8}/', '', $comment), " \t-_,;:|/()");
            $rows[] = [
                'username' => $kv['name'], 'password' => (string) ($kv['password'] ?? ''), 'pkg_key' => (string) ($kv['profile'] ?? 'default'),
                'name' => $name !== '' ? $name : $kv['name'], 'phone' => $phone,
                'disabled' => (($kv['disabled'] ?? 'false') === 'true') ? 1 : 0, 'mac' => (string) ($kv['caller-id'] ?? ''), 'router' => $server,
            ];
        }
        return $rows;
    }
}
