<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\ReferralRedemption;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class ReferralController extends Controller
{
    public function __construct(private readonly ReferralService $referrals)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('customer');
        $codeRow = $this->referrals->getOrCreateCodeForCustomer((int) $customer->id);

        $recentReferrals = Referral::where('referrer_customer_id', $customer->id)
            ->latest()
            ->limit(20)
            ->get([
                'id',
                'referral_code',
                'referred_name',
                'referred_phone',
                'status',
                'reward_amount',
                'month_key',
                'qualified_at',
                'created_at',
            ]);

        $redemptions = ReferralRedemption::where('customer_id', $customer->id)
            ->latest()
            ->limit(20)
            ->get([
                'id',
                'type',
                'points_used',
                'discount_amount',
                'reference_code',
                'status',
                'notes',
                'created_at',
            ]);

        return response()->json([
            'data' => [
                'code' => $codeRow->code,
                'total_invites' => (int) $codeRow->total_invites,
                'successful_referrals' => (int) $codeRow->successful_referrals,
                'available_points' => (float) $codeRow->available_points,
                'lifetime_earned' => (float) $codeRow->lifetime_earned,
                'lifetime_redeemed' => (float) $codeRow->lifetime_redeemed,
                'points_to_taka_rate' => ReferralService::POINTS_TO_TAKA_RATE,
                'recent_referrals' => $recentReferrals,
                'redemptions' => $redemptions,
            ],
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('customer');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'referred_name' => ['nullable', 'string', 'max:120'],
            'referred_phone' => ['nullable', 'string', 'max:32'],
        ]);

        try {
            $referral = $this->referrals->recordReferral(
                referrerCustomerId: (int) $customer->id,
                code: $validated['code'],
                referredName: $validated['referred_name'] ?? null,
                referredPhone: $validated['referred_phone'] ?? null,
                referredCustomerId: null
            );

            return response()->json([
                'message' => 'Referral recorded successfully.',
                'data' => $referral,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function redeemBill(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('customer');

        $validated = $request->validate([
            'points' => ['required', 'numeric', 'min:1'],
            'invoice_id' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $redemption = $this->referrals->redeemForBillDiscount(
                customerId: (int) $customer->id,
                pointsToUse: (float) $validated['points'],
                invoiceId: isset($validated['invoice_id']) ? (int) $validated['invoice_id'] : null,
                notes: $validated['notes'] ?? null
            );

            return response()->json([
                'message' => 'Bill discount applied successfully.',
                'data' => $redemption,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }

    public function leaderboard(Request $request): JsonResponse
    {
        $month = $request->query('month');
        if ($month !== null && ! preg_match('/^\d{4}-\d{2}$/', (string) $month)) {
            return response()->json(['message' => 'Invalid month format. Use YYYY-MM.'], 422);
        }

        $limit = min(max((int) $request->query('limit', 10), 1), 50);
        $rows = $this->referrals->getMonthlyLeaderboard($month ?: null, $limit)->map(function ($row) {
            return [
                'rank' => (int) $row->rank,
                'customer_id' => (int) $row->referrer_customer_id,
                'name' => $row->referrer->name ?? $row->referrer->username ?? ('Customer #' . $row->referrer_customer_id),
                'successful_count' => (int) $row->successful_count,
                'total_rewards' => (float) $row->total_rewards,
            ];
        });

        return response()->json([
            'month' => $month ?: now()->format('Y-m'),
            'data' => $rows,
        ]);
    }
}
