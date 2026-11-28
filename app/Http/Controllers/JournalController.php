<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesDates;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    use ParsesDates;

    private static function allowed(): array
    {
        $out = [];
        foreach (Ledger::accountMap() as $c => [$n, $t]) {
            if (! in_array($c, Ledger::DERIVED, true)) {
                $out[$c] = "{$c} · {$n} ({$t})";
            }
        }
        return $out;
    }

    public function index(Request $request)
    {
        $from = $this->d($request->query('from'), now()->startOfMonth()->toDateString());
        $to = $this->d($request->query('to'), today()->toDateString());

        $entries = DB::table('journal_entries')->whereBetween('entry_date', [$from, $to])
            ->orderByDesc('entry_date')->orderByDesc('id')->limit(200)->get();
        $lines = DB::table('journal_lines')->whereIn('entry_id', $entries->pluck('id'))->get()->groupBy('entry_id');
        $map = Ledger::accountMap();

        return view('accounts.journal', compact('entries', 'lines', 'map', 'from', 'to'));
    }

    public function create()
    {
        return view('accounts.journal_form', ['accounts' => self::allowed()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'date' => ['required', 'date', 'after:2000-01-01', 'before_or_equal:today'],
            'narration' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'rows' => ['required', 'array'],
            'rows.*.account' => ['nullable', 'string', 'max:10'],
            'rows.*.debit' => ['nullable', 'numeric', 'min:0'],
            'rows.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $allowed = self::allowed();
        $lines = [];
        $dr = 0.0;
        $cr = 0.0;

        foreach ($d['rows'] as $r) {
            $a = (string) ($r['account'] ?? '');
            $debit = round((float) ($r['debit'] ?? 0), 2);
            $credit = round((float) ($r['credit'] ?? 0), 2);

            if ($a === '' && $debit == 0.0 && $credit == 0.0) {
                continue;
            }
            if (! isset($allowed[$a])) {
                return back()->withErrors(['rows' => "Ei account e journal kora jay na: {$a}. (Cash/bank, Inventory, Reseller wallet, Payable account e journal hoy na.)"])->withInput();
            }
            if (($debit > 0) === ($credit > 0)) {
                return back()->withErrors(['rows' => 'Protita line e shudhu Debit ba shudhu Credit dao.'])->withInput();
            }

            $lines[] = ['account_code' => $a, 'debit' => $debit, 'credit' => $credit];
            $dr += $debit;
            $cr += $credit;
        }

        if (count($lines) < 2) {
            return back()->withErrors(['rows' => 'Kom-pokkhe 2 ta line dao.'])->withInput();
        }
        if (abs($dr - $cr) > 0.004) {
            return back()->withErrors(['rows' => 'Debit (' . number_format($dr, 2) . ') ar Credit (' . number_format($cr, 2) . ') mile ni.'])->withInput();
        }

        DB::transaction(function () use ($d, $lines) {
            $id = DB::table('journal_entries')->insertGetId([
                'entry_date' => $d['date'], 'narration' => $d['narration'], 'reference' => ($d['reference'] ?? '') !== '' ? $d['reference'] : null,
                'created_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($lines as $l) {
                DB::table('journal_lines')->insert($l + ['entry_id' => $id]);
            }
        });
        Cache::forget('dash_finance_cards');

        return redirect()->route('accounts.journal')->with('success', 'Journal entry add hoyeche.');
    }

    public function destroy(int $id)
    {
        DB::table('journal_entries')->where('id', $id)->delete();
        return back()->with('success', 'Journal delete hoyeche.');
    }
}
