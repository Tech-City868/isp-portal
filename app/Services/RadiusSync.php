<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Package;

/** FreeRADIUS ar nai. Ager nam rekhe MikroTik API sync (queue) e ghurano hoyeche */
class RadiusSync
{
    public static function customer(Customer $c): void
    {
        RouterSync::queue($c);
    }

    public static function package(Package $p): void
    {
        // Profile router e lazily toiri hoy (client sync er shomoy)
    }

    /** @return array{0:int,1:int} [package, queue e dewa client] */
    public static function all(): array
    {
        return [Package::count(), RouterSync::queueAll()];
    }
}
