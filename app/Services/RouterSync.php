<?php

namespace App\Services;

use App\Jobs\SyncRouterServer;
use App\Jobs\SyncRouterUser;
use App\Models\Customer;
use App\Models\Package;
use Illuminate\Support\Facades\DB;

class RouterSync
{
    /** Import-er shomoy true thake, tokhon router e kichu push hoy na */
    public static bool $skip = false;

    public static function server(?string $name): ?object
    {
        if (! $name) {
            return null;
        }
        return DB::table('mikrotik_servers')->where('name', $name)->where('is_active', true)->whereNotNull('api_password')->first();
    }

    public static function profileName(Package $p): string
    {
        $m = trim((string) $p->mikrotik_profile);
        return $m !== '' ? $m : $p->name;
    }

    /** opts: kick (session kete dao), clear_mac (caller-id muche dao) */
    public static function queue(Customer $c, array $opts = [], ?string $oldUser = null, ?string $oldRouter = null): void
    {
        if (self::$skip || (! $c->router && ! $oldRouter)) {
            return;
        }
        SyncRouterUser::dispatch($c->id, $opts, $oldUser, $oldRouter)->afterCommit()->onQueue('router');
    }

    /** Server er shob client er jonno batch job. Koyta client queue hoyeche seta return kore */
    public static function queueAll(?int $serverId = null): int
    {
        $total = 0;
        $q = DB::table('mikrotik_servers')->where('is_active', true)->whereNotNull('api_password');
        if ($serverId) {
            $q->where('id', $serverId);
        }

        foreach ($q->get() as $srv) {
            DB::table('customers')->where('router', $srv->name)->orderBy('id')->pluck('id')->chunk(100)->each(function ($ids) use ($srv, &$total) {
                SyncRouterServer::dispatch($srv->id, $ids->values()->all())->onQueue('router');
                $total += $ids->count();
            });
        }

        return $total;
    }

    public static function ensureProfile(RouterOsApi $api, object $srv, Package $p): string
    {
        $name = self::profileName($p);
        if ($api->cmd(['/ppp/profile/print', '?name=' . $name, '=.proplist=.id'])) {
            return $name;
        }

        $rate = "{$p->upload_mbps}M/{$p->download_mbps}M";  // rx/tx = upload/download
        $tpl = trim((string) $srv->template_profile) ?: 'default';
        try {
            $api->cmd(['/ppp/profile/add', '=name=' . $name, '=rate-limit=' . $rate, '=copy-from=' . $tpl]);
        } catch (\Throwable $e) {
            $api->cmd(['/ppp/profile/add', '=name=' . $name, '=rate-limit=' . $rate]);
        }

        return $name;
    }

    /** Secret toiri ba update kore. 'created' ba 'updated' */
    public static function apply(object $srv, RouterOsApi $api, Customer $c, array $opts = []): string
    {
        $c->loadMissing('package');
        if (! $c->package) {
            throw new \RuntimeException('Client er package nai');
        }

        $fields = [
            '=password=' . $c->pppoe_password,
            '=profile=' . self::ensureProfile($api, $srv, $c->package),
            '=service=pppoe',
            '=disabled=' . ($c->status === 'active' ? 'no' : 'yes'),
        ];
        if ($c->mac_bound && $c->mac_address) {
            $fields[] = '=caller-id=' . $c->mac_address;
        } elseif (! empty($opts['clear_mac'])) {
            $fields[] = '=caller-id=';
        }

        $found = $api->cmd(['/ppp/secret/print', '?name=' . $c->pppoe_username, '=.proplist=.id']);
        if ($found) {
            $api->cmd(array_merge(['/ppp/secret/set', '=.id=' . $found[0]['.id']], $fields));
            return 'updated';
        }

        $api->cmd(array_merge(['/ppp/secret/add', '=name=' . $c->pppoe_username, '=comment=' . trim($c->name . ' ' . $c->phone)], $fields));
        return 'created';
    }

    public static function kickOn(RouterOsApi $api, string $username): int
    {
        $n = 0;
        foreach ($api->cmd(['/ppp/active/print', '?name=' . $username, '=.proplist=.id']) as $r) {
            if (! empty($r['.id'])) {
                $api->cmd(['/ppp/active/remove', '=.id=' . $r['.id']]);
                $n++;
            }
        }
        return $n;
    }

    public static function remove(object $srv, string $username): void
    {
        $api = Mikrotik::connect($srv);
        try {
            foreach ($api->cmd(['/ppp/secret/print', '?name=' . $username, '=.proplist=.id']) as $r) {
                $api->cmd(['/ppp/secret/remove', '=.id=' . $r['.id']]);
            }
            self::kickOn($api, $username);
        } finally {
            $api->close();
        }
    }
}
