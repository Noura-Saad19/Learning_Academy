<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The coupons table has to carry what the coupon code reads.
 *
 * The refusal reason is placed after approved_at, and approved_at is created by
 * the migration before it. When that first migration lived only on a branch, a
 * fresh database had no approved_at and MySQL refused the second one with
 * "Unknown column 'approved_at'". SQLite ignores the placement and the suite
 * stayed green, so this test asks for the columns themselves: the code in
 * App\Models\Coupon and App\Services\Payments\ApplyCoupon cannot work without
 * them, on any database.
 */
class CouponSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_coupons_table_carries_the_issuer_the_approval_and_the_refusal(): void
    {
        $this->assertTrue(Schema::hasColumn('coupons', 'trainer_id'), 'A coupon cannot say whose it is without trainer_id.');
        $this->assertTrue(Schema::hasColumn('coupons', 'approved_at'), 'A trainer coupon cannot wait for approval without approved_at.');
        $this->assertTrue(Schema::hasColumn('coupons', 'refusal_reason'), 'A refusal cannot carry its reason without refusal_reason.');
    }
}
