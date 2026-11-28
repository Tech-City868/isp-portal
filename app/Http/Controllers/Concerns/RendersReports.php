<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait RendersReports
{
    protected function dateIn(Request $r, string $key, string $default): string
    {
        $v = (string) $r->query($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $default;
    }

    protected function monthIn(Request $r, string $key = 'month'): string
    {
        $v = (string) $r->query($key, '');
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v) ? $v : now()->format('Y-m');
    }

    protected function renderReport(Request $request, array $cfg)
    {
        if ($request->query('export') === 'csv') {
            $name = ($cfg['file'] ?? 'report') . '-' . now()->format('Ymd-His') . '.csv';
            $cell = fn ($v) => is_array($v) ? $v[0] : ((is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v);

            return response()->streamDownload(function () use ($cfg, $cell) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($cfg['sections'] as $i => $s) {
                    if ($i > 0) {
                        fputcsv($out, []);
                    }
                    fputcsv($out, [$s['title'] ?? '']);
                    fputcsv($out, array_map(fn ($c) => $c[0], $s['columns']));
                    foreach ($s['rows'] as $row) {
                        fputcsv($out, array_map($cell, $row));
                    }
                    if (! empty($s['total'])) {
                        fputcsv($out, $s['total']);
                    }
                }
                fclose($out);
            }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('reports.page', ['cfg' => $cfg]);
    }
}
