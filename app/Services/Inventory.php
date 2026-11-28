<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Inventory
{
    /** item_id => gor-porta (weighted average) purchase cost */
    public static function avgMap(): array
    {
        return DB::table('purchase_lines')->groupBy('item_id')->selectRaw('item_id, SUM(qty) as q, SUM(amount) as a')->get()
            ->mapWithKeys(fn ($r) => [$r->item_id => (float) $r->q > 0 ? (float) $r->a / (float) $r->q : 0.0])->all();
    }

    public static function rows()
    {
        $pur = DB::table('purchase_lines')->groupBy('item_id')->selectRaw('item_id, SUM(qty) as q, SUM(amount) as a')->get()->keyBy('item_id');
        $sold = DB::table('inv_sales')->groupBy('item_id')->selectRaw('item_id, SUM(qty) as q')->get()->keyBy('item_id');
        $iss = DB::table('inv_issues')->groupBy('item_id')->selectRaw('item_id, SUM(qty) as q')->get()->keyBy('item_id');

        return DB::table('inv_items as i')->leftJoin('inv_categories as c', 'c.id', '=', 'i.category_id')->orderBy('i.name')
            ->get(['i.id', 'i.name', 'i.unit', 'i.sale_price', 'i.is_active', 'c.name as cat'])
            ->map(function ($i) use ($pur, $sold, $iss) {
                $pq = (float) ($pur[$i->id]->q ?? 0);
                $pa = (float) ($pur[$i->id]->a ?? 0);
                $sq = (float) ($sold[$i->id]->q ?? 0);
                $iq = (float) ($iss[$i->id]->q ?? 0);
                $avg = $pq > 0 ? $pa / $pq : 0.0;
                $stock = $pq - $sq - $iq;

                return (object) [
                    'id' => $i->id, 'name' => $i->name, 'cat' => $i->cat, 'unit' => $i->unit, 'sale_price' => (float) $i->sale_price,
                    'is_active' => $i->is_active, 'purchased' => $pq, 'sold' => $sq, 'issued' => $iq,
                    'stock' => $stock, 'avg' => $avg, 'value' => $stock * $avg,
                ];
            });
    }

    public static function stockOf(int $itemId): float
    {
        $p = (float) DB::table('purchase_lines')->where('item_id', $itemId)->sum('qty');
        $s = (float) DB::table('inv_sales')->where('item_id', $itemId)->sum('qty');
        $i = (float) DB::table('inv_issues')->where('item_id', $itemId)->sum('qty');
        return $p - $s - $i;
    }

    /** Sale + issue er cost (average cost e) */
    public static function cogs(string $from, string $to): float
    {
        $avg = self::avgMap();
        $total = 0.0;
        foreach (['inv_sales' => 'sale_date', 'inv_issues' => 'issue_date'] as $table => $col) {
            $rows = DB::table($table)->whereBetween($col, [$from, $to])->groupBy('item_id')->selectRaw('item_id, SUM(qty) as q')->get();
            foreach ($rows as $r) {
                $total += (float) $r->q * ($avg[$r->item_id] ?? 0);
            }
        }
        return round($total, 2);
    }
}
