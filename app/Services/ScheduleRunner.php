<?php

namespace App\Services;

use App\Models\ClientSchedule;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Reseller;

class ScheduleRunner
{
    public static function apply(ClientSchedule $s): bool
    {
        $claimed = ClientSchedule::where('id', $s->id)->where('status', 'scheduled')->update(['status' => 'processing']);
        if (! $claimed) {
            return false;
        }

        $status = 'done';
        $result = null;

        try {
            $c = Customer::find($s->customer_id);
            if (! $c) {
                throw new \RuntimeException('Client paoa jayni');
            }

            switch ($s->action) {
                case 'package':
                    $pid = (int) $s->package_id;
                    if (! $pid || ! Package::find($pid)) {
                        throw new \RuntimeException('Package paoa jayni');
                    }
                    if ($c->reseller_id && ResellerBilling::rate($c->reseller_id, $pid) === null) {
                        throw new \RuntimeException('Reseller er tariff e ei package nai');
                    }
                    $c->update(['package_id' => $pid]);
                    $result = 'Package change hoyeche';
                    break;

                case 'suspend':
                    if ($c->status === 'disconnected') {
                        throw new \RuntimeException('Client Left');
                    }
                    $c->update(['status' => 'suspended', 'reseller_blocked' => false]);
                    $result = 'Suspended';
                    break;

                case 'activate':
                    if ($c->status === 'disconnected') {
                        throw new \RuntimeException('Client Left, Rejoin korte hobe');
                    }
                    if ($c->expiry_date && $c->expiry_date->lt(today()) && ! ($c->extended_until && $c->extended_until->gte(today()))) {
                        throw new \RuntimeException('Expiry date pare geche');
                    }
                    if ($c->reseller_id && (float) Reseller::where('id', $c->reseller_id)->value('balance') <= 0) {
                        throw new \RuntimeException('Reseller er balance nai');
                    }
                    $c->update(['status' => 'active', 'reseller_blocked' => false]);
                    $result = 'Activated';
                    break;

                case 'left':
                    $c->update(['status' => 'disconnected', 'reseller_blocked' => false, 'left_reason' => 'Scheduled left']);
                    $result = 'Left kora hoyeche';
                    break;

                default:
                    throw new \RuntimeException('Action chena jay na');
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $result = mb_substr($e->getMessage(), 0, 250);
        }

        ClientSchedule::where('id', $s->id)->update(['status' => $status, 'result' => $result, 'applied_at' => now()]);

        return $status === 'done';
    }
}
