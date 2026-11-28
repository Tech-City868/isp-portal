<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class DatabaseBackup
{
    public static function dir(): string
    {
        $d = storage_path('app/backups');
        if (! is_dir($d)) {
            mkdir($d, 0750, true);
        }
        return $d;
    }

    /** @return array{0:bool,1:string} [ok, filename ba error] */
    public static function run(): array
    {
        $c = config('database.connections.' . config('database.default'));
        if (! in_array($c['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            return [false, 'Shudhu MySQL/MariaDB support kore.'];
        }

        $file = self::dir() . '/isp_portal-' . now()->format('Ymd-His') . '.sql.gz';
        $r = Process::timeout(900)->env([
            'MYSQL_PWD' => (string) ($c['password'] ?? ''),
            'BK_H' => (string) ($c['host'] ?? '127.0.0.1'), 'BK_P' => (string) ($c['port'] ?? 3306),
            'BK_U' => (string) $c['username'], 'BK_D' => (string) $c['database'], 'BK_F' => $file,
        ])->run(['bash', '-c', 'set -o pipefail; mysqldump --single-transaction --quick --no-tablespaces -h "$BK_H" -P "$BK_P" -u "$BK_U" "$BK_D" | gzip > "$BK_F"']);

        if (! $r->successful() || ! is_file($file) || filesize($file) < 200) {
            @unlink($file);
            return [false, 'Backup fail: ' . trim(substr($r->errorOutput(), 0, 300))];
        }

        self::prune();
        return [true, basename($file)];
    }

    public static function files(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/isp_portal-*.sql.gz') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn ($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    public static function path(string $name): ?string
    {
        if (! preg_match('/^isp_portal-\d{8}-\d{6}\.sql\.gz$/', $name)) {
            return null;
        }
        $p = self::dir() . '/' . $name;
        return is_file($p) ? $p : null;
    }

    private static function prune(): void
    {
        $keep = max(1, (int) config('isp.backup_keep', 14));
        foreach (array_slice(self::files(), $keep) as $f) {
            @unlink(self::dir() . '/' . $f['name']);
        }
    }
}
