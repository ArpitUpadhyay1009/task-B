<?php

namespace Arpit\UserDiscounts\Services;

use Arpit\UserDiscounts\Events\DiscountApplied;
use Arpit\UserDiscounts\Events\DiscountAssigned;
use Arpit\UserDiscounts\Events\DiscountRevoked;
use Arpit\UserDiscounts\Models\Discount;
use Arpit\UserDiscounts\Models\DiscountAudit;
use Arpit\UserDiscounts\Models\UserDiscount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    // Assign a discount to a user
    public function assign(int $userId, int $discountId): UserDiscount
    {
        $discount = Discount::findOrFail($discountId);

        $userDiscount = UserDiscount::firstOrCreate(
            ['user_id' => $userId, 'discount_id' => $discountId],
            ['usage_count' => 0, 'is_revoked' => false]
        );

        // If previously revoked, re-activate it
        if ($userDiscount->is_revoked) {
            $userDiscount->is_revoked = false;
            $userDiscount->save();
        }

        DiscountAssigned::dispatch($userId, $discount);

        return $userDiscount;
    }

    // Revoke a discount from a user
    public function revoke(int $userId, int $discountId): void
    {
        $discount = Discount::findOrFail($discountId);

        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->firstOrFail();

        $userDiscount->is_revoked = true;
        $userDiscount->save();

        DiscountRevoked::dispatch($userId, $discount);
    }

    // Get all eligible discounts for a user
    public function eligibleFor(int $userId): Collection
    {
        return Discount::active()
            ->whereHas('userDiscounts', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                      ->where('is_revoked', false)
                      ->whereColumn('usage_count', '<', 'discounts.max_usage_per_user');
            })
            ->get();
    }

    // Apply all eligible discounts to an amount
    public function apply(int $userId, float $amount): array
    {
        $discounts = $this->eligibleFor($userId);

        if ($discounts->isEmpty()) {
            return [
                'original_amount' => $amount,
                'final_amount'    => $amount,
                'total_discount'  => 0,
                'audits'          => [],
            ];
        }

        // Sort by stacking order from config
        $stackingOrder = config('user-discounts.stacking_order', 'desc');
        $discounts = $stackingOrder === 'desc'
            ? $discounts->sortByDesc('percentage')
            : $discounts->sortBy('percentage');

        $maxCap        = config('user-discounts.max_percentage_cap', 80);
        $rounding      = config('user-discounts.rounding', 'round');
        $decimalPlaces = config('user-discounts.decimal_places', 2);

        $totalDiscountPercentage = 0;
        $remainingAmount         = $amount;
        $audits                  = [];

        return DB::transaction(function () use (
            $userId, $amount, $discounts, $maxCap,
            $rounding, $decimalPlaces, &$totalDiscountPercentage,
            &$remainingAmount, &$audits
        ) {
            foreach ($discounts as $discount) {
                // Enforce max cap
                if ($totalDiscountPercentage >= $maxCap) {
                    break;
                }

                $applicablePercentage = min(
                    $discount->percentage,
                    $maxCap - $totalDiscountPercentage
                );

                $discountAmount  = $remainingAmount * ($applicablePercentage / 100);
                $remainingAmount = $remainingAmount - $discountAmount;

                $totalDiscountPercentage += $applicablePercentage;

                // Lock the row to prevent concurrent double-increment
                $userDiscount = UserDiscount::where('user_id', $userId)
                    ->where('discount_id', $discount->id)
                    ->lockForUpdate()
                    ->first();

                $userDiscount->increment('usage_count');

                // Create audit record
                $audit = DiscountAudit::create([
                    'user_id'             => $userId,
                    'discount_id'         => $discount->id,
                    'original_amount'     => $amount,
                    'discounted_amount'   => $remainingAmount,
                    'discount_percentage' => $applicablePercentage,
                ]);

                $audits[] = $audit;
            }

            // Apply rounding
            $finalAmount = match ($rounding) {
                'floor' => floor($remainingAmount * pow(10, $decimalPlaces)) / pow(10, $decimalPlaces),
                'ceil'  => ceil($remainingAmount * pow(10, $decimalPlaces)) / pow(10, $decimalPlaces),
                default => round($remainingAmount, $decimalPlaces),
            };

            DiscountApplied::dispatch($userId, $amount, $finalAmount, $audits);

            return [
                'original_amount' => $amount,
                'final_amount'    => $finalAmount,
                'total_discount'  => $totalDiscountPercentage,
                'audits'          => $audits,
            ];
        });
    }
}