<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';
    protected $description = 'Database backup (storage/app/backups)';

    public function handle(): int
    {
        [$ok, $msg] = DatabaseBackup::run();
        $ok ? $this->info("Backup hoyeche: {$msg}") : $this->error($msg);
        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
