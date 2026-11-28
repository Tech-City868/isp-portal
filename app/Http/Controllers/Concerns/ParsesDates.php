<?php

namespace App\Http\Controllers\Concerns;

trait ParsesDates
{
    protected function d($v, string $default): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $default;
    }
}
