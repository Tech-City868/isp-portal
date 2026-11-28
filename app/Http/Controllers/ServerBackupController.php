<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackup;

class ServerBackupController extends Controller
{
    public function index()
    {
        return view('mikrotik.backup', ['files' => DatabaseBackup::files(), 'free' => @disk_free_space(storage_path())]);
    }

    public function run()
    {
        @set_time_limit(900);
        [$ok, $msg] = DatabaseBackup::run();
        return back()->with($ok ? 'success' : 'error', $ok ? "Backup hoyeche: {$msg}" : $msg);
    }

    public function download(string $name)
    {
        $p = DatabaseBackup::path($name);
        abort_unless($p, 404);
        return response()->download($p);
    }

    public function destroy(string $name)
    {
        if ($p = DatabaseBackup::path($name)) {
            @unlink($p);
        }
        return back()->with('success', 'Delete hoyeche.');
    }
}
