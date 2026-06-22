<?php

namespace Arpit\UserDiscounts\Tests;

use Arpit\UserDiscounts\Models\Discount;
use Arpit\UserDiscounts\Models\UserDiscount;
use Arpit\UserDiscounts\Services\DiscountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DiscountService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DiscountService();
    }

    protected function createDiscount(array $overrides = []): Discount
    {
        return Discount::create(array_merge([
            'name'               => 'Test Discount',
            'code'               => 'TEST' . rand(1000, 9999),
            'percentage'         => 10.00,
            'is_active'          => true,
            'max_usage_per_user' => 3,
            'expires_at'         => null,
        ], $overrides));
    }

    public function test_assign_gives_discount_to_user(): void
    {
        $discount = $this->createDiscount();

        $userDiscount = $this->service->assign(1, $discount->id);

        $this->assertInstanceOf(UserDiscount::class, $userDiscount);
        $this->assertEquals(1, $userDiscount->user_id);
        $this->assertEquals($discount->id, $userDiscount->discount_id);
        $this->assertFalse($userDiscount->is_revoked);
    }

    public function test_eligible_for_returns_active_non_expired_discounts(): void
    {
        $active = $this->createDiscount(['is_active' => true]);
        $inactive = $this->createDiscount(['is_active' => false]);
        $expired = $this->createDiscount(['expires_at' => now()->subDay()]);

        $this->service->assign(1, $active->id);
        $this->service->assign(1, $inactive->id);
        $this->service->assign(1, $expired->id);

        $eligible = $this->service->eligibleFor(1);

        $this->assertCount(1, $eligible);
        $this->assertEquals($active->id, $eligible->first()->id);
    }

    public function test_apply_applies_discount_and_creates_audit(): void
    {
        $discount = $this->createDiscount(['percentage' => 20.00]);
        $this->service->assign(1, $discount->id);

        $result = $this->service->apply(1, 1000.00);

        $this->assertEquals(1000.00, $result['original_amount']);
        $this->assertEquals(800.00, $result['final_amount']);
        $this->assertEquals(20.00, $result['total_discount']);
        $this->assertCount(1, $result['audits']);
    }

    public function test_revoked_discount_not_applied(): void
    {
        $discount = $this->createDiscount(['percentage' => 20.00]);
        $this->service->assign(1, $discount->id);
        $this->service->revoke(1, $discount->id);

        $result = $this->service->apply(1, 1000.00);

        $this->assertEquals(1000.00, $result['final_amount']);
    }

    public function test_usage_cap_is_enforced(): void
    {
        $discount = $this->createDiscount([
            'percentage'         => 10.00,
            'max_usage_per_user' => 2,
        ]);

        $this->service->assign(1, $discount->id);

        // Use it twice (max)
        $this->service->apply(1, 1000.00);
        $this->service->apply(1, 1000.00);

        // Third apply should not apply the discount
        $result = $this->service->apply(1, 1000.00);

        $this->assertEquals(1000.00, $result['final_amount']);
    }

    public function test_max_percentage_cap_is_respected(): void
    {
        $discount1 = $this->createDiscount(['percentage' => 50.00, 'max_usage_per_user' => 5]);
        $discount2 = $this->createDiscount(['percentage' => 50.00, 'max_usage_per_user' => 5]);

        $this->service->assign(1, $discount1->id);
        $this->service->assign(1, $discount2->id);

        $result = $this->service->apply(1, 1000.00);

        // Max cap is 80%, so final amount should be at least 20% of original
        $this->assertGreaterThanOrEqual(200.00, $result['final_amount']);
    }
}