<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDiscount;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\ReferralRedemption;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ReferralService
{
    public const DEFAULT_REWARD_POINTS = 100.00;
    public const POINTS_TO_TAKA_RATE = 1.00; // 1 point = 1 BDT bill discount

    public function getOrCreateCodeForCustomer(int $customerId): ReferralCode
    {
        return DB::transaction(function () use ($customerId) {
            $existing = ReferralCode::where('customer_id', $customerId)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $customer = Customer::findOrFail($customerId);
            $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) ($customer->code ?? $customer->username ?? 'TC')));
            $prefix = substr($prefix !== '' ? $prefix : 'TC', 0, 5);

            do {
                $code = $prefix . strtoupper(Str::random(5));
            } while (ReferralCode::where('code', $code)->exists());

            return ReferralCode::create([
                'customer_id' => $customer->id,
                'code' => $code,
                'total_invites' => 0,
                'successful_referrals' => 0,
                'available_points' => 0,
                'lifetime_earned' => 0,
                'lifetime_redeemed' => 0,
            ]);
        });
    }

    public function recordReferral(
        int $referrerCustomerId,
        string $code,
        ?string $referredName = null,
        ?string $referredPhone = null,
        ?int $referredCustomerId = null,
        ?string $monthKey = null
    ): Referral {
        $normalizedCode = strtoupper(trim($code));
        $month = $monthKey ?: now()->format('Y-m');

        return DB::transaction(function () use (
            $referrerCustomerId,
            $normalizedCode,
            $referredName,
            $referredPhone,
            $referredCustomerId,
            $month
        ) {
            $refCode = ReferralCode::where('code', $normalizedCode)->lockForUpdate()->first();
            if (! $refCode) {
                throw new InvalidArgumentException('Invalid referral code.');
            }

            if ((int) $refCode->customer_id === $referrerCustomerId || ($referredCustomerId && (int) $refCode->customer_id === $referredCustomerId)) {
                throw new InvalidArgumentException('Self-referral is not allowed.');
            }

            $referral = Referral::create([
                'referrer_customer_id' => $refCode->customer_id,
                'referred_customer_id' => $referredCustomerId,
                'referral_code' => $refCode->code,
                'referred_name' => $referredName,
                'referred_phone' => $referredPhone,
                'status' => 'pending',
                'reward_amount' => 0,
                'month_key' => $month,
            ]);

            $refCode->increment('total_invites');

            return $referral;
        });
    }

    public function qualifyAndRewardReferral(int $referralId, ?float $rewardPoints = null, ?int $referredCustomerId = null): Referral
    {
        $points = round($rewardPoints ?? self::DEFAULT_REWARD_POINTS, 2);
        if ($points <= 0) {
            throw new InvalidArgumentException('Reward points must be greater than zero.');
        }

        return DB::transaction(function () use ($referralId, $points, $referredCustomerId) {
            $referral = Referral::lockForUpdate()->findOrFail($referralId);

            if (in_array($referral->status, ['qualified', 'rewarded'], true)) {
                return $referral;
            }

            $refCode = $this->getOrCreateCodeForCustomer((int) $referral->referrer_customer_id);
            $refCode = ReferralCode::where('id', $refCode->id)->lockForUpdate()->firstOrFail();

            if ($referredCustomerId) {
                $referral->referred_customer_id = $referredCustomerId;
            }

            $referral->status = 'rewarded';
            $referral->reward_amount = $points;
            $referral->qualified_at = now();
            $referral->save();

            $refCode->successful_referrals = (int) $refCode->successful_referrals + 1;
            $refCode->available_points = round((float) $refCode->available_points + $points, 2);
            $refCode->lifetime_earned = round((float) $refCode->lifetime_earned + $points, 2);
            $refCode->save();

            return $referral->fresh();
        });
    }

    public function redeemForBillDiscount(
        int $customerId,
        float $pointsToUse,
        ?int $invoiceId = null,
        ?string $notes = null
    ): ReferralRedemption {
        $points = round($pointsToUse, 2);
        if ($points <= 0) {
            throw new InvalidArgumentException('Points to redeem must be greater than zero.');
        }

        $requestedDiscount = round($points * self::POINTS_TO_TAKA_RATE, 2);

        return DB::transaction(function () use ($customerId, $points, $requestedDiscount, $invoiceId, $notes) {
            $refCode = ReferralCode::where('customer_id', $customerId)->lockForUpdate()->first();
            if (! $refCode || (float) $refCode->available_points < $points) {
                throw new RuntimeException('Insufficient referral points for bill discount.');
            }

            $invoice = null;
            if ($invoiceId) {
                $invoice = Invoice::where('id', $invoiceId)
                    ->where('customer_id', $customerId)
                    ->lockForUpdate()
                    ->firstOrFail();
            } else {
                $invoice = Invoice::where('customer_id', $customerId)
                    ->whereIn('status', ['unpaid', 'partial'])
                    ->orderBy('billing_month')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();
            }

            $appliedDiscount = $requestedDiscount;
            $referenceCode = null;
            $reasonText = $notes ?: 'Referral points bill discount';

            if ($invoice) {
                $due = max(0.0, round((float) $invoice->amount - (float) $invoice->paid_amount, 2));
                if ($due <= 0) {
                    throw new RuntimeException('Selected invoice has no due balance.');
                }

                $appliedDiscount = min($requestedDiscount, $due);
                $actualPointsUsed = round($appliedDiscount / self::POINTS_TO_TAKA_RATE, 2);
                if ($actualPointsUsed <= 0) {
                    throw new RuntimeException('Discount amount is too small to apply.');
                }

                $invoice->discount = round((float) ($invoice->discount ?? 0) + $appliedDiscount, 2);
                $invoice->amount = max(0.0, round((float) $invoice->amount - $appliedDiscount, 2));
                if ((float) $invoice->paid_amount >= (float) $invoice->amount) {
                    $invoice->status = 'paid';
                } elseif ((float) $invoice->paid_amount > 0) {
                    $invoice->status = 'partial';
                }
                $invoice->save();

                InvoiceDiscount::create([
                    'invoice_id' => $invoice->id,
                    'customer_id' => $customerId,
                    'amount' => $appliedDiscount,
                    'reason' => $reasonText,
                    'given_by' => 'referral_points',
                ]);

                $referenceCode = (string) ($invoice->invoice_no ?? $invoice->id);
                $points = $actualPointsUsed;
            }

            $refCode->available_points = round((float) $refCode->available_points - $points, 2);
            $refCode->lifetime_redeemed = round((float) $refCode->lifetime_redeemed + $points, 2);
            $refCode->save();

            return ReferralRedemption::create([
                'customer_id' => $customerId,
                'type' => 'bill_discount',
                'points_used' => $points,
                'discount_amount' => $appliedDiscount,
                'reference_code' => $referenceCode,
                'status' => 'applied',
                'notes' => $reasonText,
            ]);
        });
    }

    public function getMonthlyLeaderboard(?string $monthKey = null, int $limit = 10): Collection
    {
        $month = $monthKey ?: now()->format('Y-m');

        return Referral::query()
            ->select([
                'referrer_customer_id',
                DB::raw('COUNT(*) as successful_count'),
                DB::raw('COALESCE(SUM(reward_amount), 0) as total_rewards'),
            ])
            ->where('month_key', $month)
            ->whereIn('status', ['qualified', 'rewarded'])
            ->groupBy('referrer_customer_id')
            ->orderByDesc('successful_count')
            ->orderByDesc('total_rewards')
            ->limit($limit)
            ->with('referrer')
            ->get()
            ->values()
            ->map(function ($row, $index) {
                $row->rank = $index + 1;
                return $row;
            });
    }

    public function awardMonthlyTopPrize(string $monthKey, float $prizePoints, ?string $notes = null): ReferralRedemption
    {
        $points = round($prizePoints, 2);
        if ($points <= 0) {
            throw new InvalidArgumentException('Prize points must be greater than zero.');
        }

        return DB::transaction(function () use ($monthKey, $points, $notes) {
            $alreadyAwarded = ReferralRedemption::where('type', 'monthly_prize')
                ->where('reference_code', $monthKey)
                ->lockForUpdate()
                ->first();

            if ($alreadyAwarded) {
                throw new RuntimeException("Monthly top referral prize for {$monthKey} has already been awarded.");
            }

            $top = $this->getMonthlyLeaderboard($monthKey, 1)->first();
            if (! $top) {
                throw new RuntimeException("No qualified referrals found for {$monthKey}.");
            }

            $winnerId = (int) $top->referrer_customer_id;
            $refCode = $this->getOrCreateCodeForCustomer($winnerId);
            $refCode = ReferralCode::where('id', $refCode->id)->lockForUpdate()->firstOrFail();

            $refCode->available_points = round((float) $refCode->available_points + $points, 2);
            $refCode->lifetime_earned = round((float) $refCode->lifetime_earned + $points, 2);
            $refCode->save();

            return ReferralRedemption::create([
                'customer_id' => $winnerId,
                'type' => 'monthly_prize',
                'points_used' => 0,
                'discount_amount' => $points * self::POINTS_TO_TAKA_RATE,
                'reference_code' => $monthKey,
                'status' => 'applied',
                'notes' => $notes ?: "Monthly #1 Top Referrer bonus for {$monthKey}",
            ]);
        });
    }
}
