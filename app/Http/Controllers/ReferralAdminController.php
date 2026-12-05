<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\ReferralRedemption;
use App\Services\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ReferralAdminController extends Controller
{
    public function __construct(private readonly ReferralService $referrals)
    {
    }

    public function index(Request $request): View
    {
        $month = $request->query('month');
        if ($month && ! preg_match('/^\d{4}-\d{2}$/', (string) $month)) {
            $month = now()->format('Y-m');
        }
        $selectedMonth = $month ?: now()->format('Y-m');

        $referrals = Referral::query()
            ->with(['referrer', 'referredCustomer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->where('month_key', $selectedMonth)
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $leaderboard = $this->referrals->getMonthlyLeaderboard($selectedMonth, 10);

        $monthlyPrizeAwarded = ReferralRedemption::where('type', 'monthly_prize')
            ->where('reference_code', $selectedMonth)
            ->with('customer')
            ->first();

        $stats = [
            'total_codes' => ReferralCode::count(),
            'month_referrals' => Referral::where('month_key', $selectedMonth)->count(),
            'month_rewarded' => Referral::where('month_key', $selectedMonth)->whereIn('status', ['qualified', 'rewarded'])->count(),
            'month_points_issued' => (float) Referral::where('month_key', $selectedMonth)->whereIn('status', ['qualified', 'rewarded'])->sum('reward_amount'),
        ];

        return view('referrals.index', compact(
            'referrals',
            'leaderboard',
            'monthlyPrizeAwarded',
            'selectedMonth',
            'stats'
        ));
    }

    public function qualify(Request $request, Referral $referral): RedirectResponse
    {
        $validated = $request->validate([
            'reward_points' => ['nullable', 'numeric', 'min:1', 'max:100000'],
        ]);

        try {
            $points = isset($validated['reward_points']) && $validated['reward_points'] !== ''
                ? (float) $validated['reward_points']
                : ReferralService::DEFAULT_REWARD_POINTS;

            $this->referrals->qualifyAndRewardReferral(
                referralId: (int) $referral->id,
                rewardPoints: $points
            );

            return back()->with('success', "Referral #{$referral->id} qualified and {$points} points awarded.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function awardMonthlyPrize(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month_key' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'prize_points' => ['required', 'numeric', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $redemption = $this->referrals->awardMonthlyTopPrize(
                monthKey: $validated['month_key'],
                prizePoints: (float) $validated['prize_points'],
                notes: $validated['notes'] ?? null
            );

            return back()->with('success', "Monthly top prize ({$redemption->discount_amount} points) awarded for {$validated['month_key']}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
