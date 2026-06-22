<?php

namespace Arpit\UserDiscounts\Events;

use Arpit\UserDiscounts\Models\DiscountAudit;
use Illuminate\Foundation\Events\Dispatchable;

class DiscountApplied
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly float $originalAmount,
        public readonly float $finalAmount,
        public readonly array $audits,
    ) {}
}