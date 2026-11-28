<?php

namespace App\Console\Commands;

use App\Services\RadiusSync;
use Illuminate\Console\Command;

class RadiusSyncAll extends Command
{
    protected $signature = 'radius:sync';
    protected $description = 'Shob package ar customer ke RADIUS table e sync kore';

    public function handle(): int
    {
        [$p, $c] = RadiusSync::all();
        $this->info("{$p} ta package ar {$c} ta customer sync hoyeche.");
        return self::SUCCESS;
    }
}
