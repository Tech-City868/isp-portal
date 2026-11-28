<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class ImportParser
{
    private const ALIASES = [
        'username' => ['username', 'pppoeusername', 'pppoeid', 'userid', 'useridip', 'idip', 'login', 'user'],
        'password' => ['password', 'pppoepassword', 'pass'],
        'name' => ['name', 'customername', 'cusname', 'clientname', 'fullname'],
        'phone' => ['phone', 'mobile', 'mobilenumber', 'phonenumber', 'contact'],
        'pkg_key' => ['package', 'profile', 'plan'],
        'email' => ['email'], 'address' => ['address'],
        'router' => ['router', 'server'],
        'zone' => ['zone'], 'sub_zone' => ['subzone'],
        'client_type' => ['clienttype', 'custype', 'customertype'],
        'connection_type' => ['connectiontype', 'contype', 'conntype'],
        'protocol' => ['protocol', 'protocoltype'], 'billing_status' => ['billingstatus', 'bstatus'],
        'district' => ['district'], 'upazila' => ['upazila', 'thana'],
        'expiry' => ['expirydate', 'exdate', 'expiry'],
        'billing_day' => ['billingday'], 'monthly_bill' => ['monthlybill', 'mbill'],
        'connection_date' => ['connectiondate', 'joiningdate', 'joindate'],
        'status' => ['status', 'clientstatus'], 'waiver' => ['waiver'],
        'device' => ['device'], 'remote_address' => ['remoteaddress', 'raddress'],
        'nid' => ['nid'], 'remarks' => ['remarks', 'note'],
        'mac' => ['mac', 'macaddress', 'macadrs'],
    ];

    public const USERNAME_RE = '/^[A-Za-z0-9._@ -]{2,64}$/';

    public static function norm(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($s));
    }

    public static function phone(string $v): string
    {
        $d = preg_replace('/[^\d+]/', '', trim($v));
        if (str_starts_with($d, '+880')) {
            $d = '0' . substr($d, 4);
        } elseif (str_starts_with($d, '880') && strlen($d) === 13) {
            $d = '0' . substr($d, 3);
        }
        return preg_match('/^01\d{9}$/', $d) ? $d : '';
    }

    /** Profile/package nam theke portal package guess (normalized nam milale) */
    public static function guess(string $key, iterable $packages): ?int
    {
        $k = self::norm($key);
        if ($k === '') {
            return null;
        }
        foreach ($packages as $p) {
            if (self::norm($p->name) === $k) {
                return (int) $p->id;
            }
        }
        return null;
    }

    public static function problem(array $x, string $kind): ?string
    {
        if (! preg_match(self::USERNAME_RE, (string) ($x['username'] ?? ''))) {
            return 'Username thik na';
        }
        if ((string) ($x['password'] ?? '') === '') {
            return 'Password nai';
        }
        return null;
    }

    public static function date($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd-M-Y', 'd M Y', 'M-d-Y'] as $f) {
            try {
                $c = Carbon::createFromFormat('!' . $f, $v);
                if ($c && $c->year >= 2000 && $c->year <= 2100) {
                    return $c->toDateString();
                }
            } catch (\Throwable $e) {
            }
        }
        return null;
    }

    private static function kv(string $args): array
    {
        $out = [];
        preg_match_all('/([A-Za-z][\w-]*)=("(?:[^"\\\\]|\\\\.)*"|\S*)/', $args, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $v = $x[2];
            if (strlen($v) >= 2 && $v[0] === '"' && substr($v, -1) === '"') {
                $v = preg_replace('/\\\\(.)/s', '$1', substr($v, 1, -1));
            }
            $out[$x[1]] = $v;
        }
        return $out;
    }

    public static function parseSecrets(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/\\\\\n\s*/', '', $text);
        $in = false;
        $rows = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('#^/ppp secret add\s+(.*)$#', $line, $mm)) {
                $args = $mm[1];
            } elseif ($line[0] === '/') {
                $in = str_starts_with($line, '/ppp secret');
                continue;
            } elseif ($in && str_starts_with($line, 'add ')) {
                $args = substr($line, 4);
            } else {
                continue;
            }

            $kv = self::kv($args);
            if (empty($kv['name'])) {
                continue;
            }
            if (! in_array(strtolower($kv['service'] ?? 'any'), ['pppoe', 'any'], true)) {
                continue;
            }

            $comment = (string) ($kv['comment'] ?? '');
            $phone = preg_match('/(?:\+?88)?(01[3-9]\d{8})/', $comment, $pm) ? $pm[1] : '';
            $name = trim(preg_replace('/(?:\+?88)?01[3-9]\d{8}/', '', $comment), " \t-_,;:|/()");

            $rows[] = [
                'username' => $kv['name'], 'password' => (string) ($kv['password'] ?? ''), 'pkg_key' => (string) ($kv['profile'] ?? 'default'),
                'name' => $name !== '' ? $name : $kv['name'], 'phone' => $phone,
                'disabled' => in_array(strtolower($kv['disabled'] ?? 'no'), ['yes', 'true'], true) ? 1 : 0,
                'mac' => $kv['caller-id'] ?? '',
            ];
        }

        return $rows;
    }

    public static function parseCsv(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $first = strtok($text, "\n") ?: '';
        $delim = ',';
        foreach ([';', "\t"] as $d) {
            if (substr_count($first, $d) > substr_count($first, $delim)) {
                $delim = $d;
            }
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);

        $rev = [];
        foreach (self::ALIASES as $key => $list) {
            foreach ($list as $a) {
                $rev[$a] = $key;
            }
        }

        $head = fgetcsv($fh, 0, $delim);
        if (! $head) {
            return [];
        }
        $map = [];
        foreach ($head as $i => $h) {
            $n = self::norm((string) $h);
            if (isset($rev[$n]) && ! in_array($rev[$n], $map, true)) {
                $map[$i] = $rev[$n];
            }
        }
        if (! in_array('username', $map, true)) {
            return [];
        }

        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim)) !== false) {
            if (! array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $x = ['disabled' => 0];
            foreach ($map as $i => $key) {
                $x[$key] = trim((string) ($r[$i] ?? ''));
            }
            $x['pkg_key'] = $x['pkg_key'] ?? '';
            $x['phone'] = self::phone((string) ($x['phone'] ?? ''));
            $rows[] = $x;
        }
        fclose($fh);

        return $rows;
    }
}
