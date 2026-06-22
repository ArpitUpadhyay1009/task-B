<?php

namespace Arpit\UserDiscounts\Events;

use Arpit\UserDiscounts\Models\Discount;
use Illuminate\Foundation\Events\Dispatchable;

class DiscountAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly Discount $discount,
    ) {}
}