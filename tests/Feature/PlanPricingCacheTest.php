<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PlanPricingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlanPricingCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['usage.plan_pricing_cache_store' => 'array']);
    }

    public function test_plan_details_are_cached_under_a_merchant_scoped_key(): void
    {
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $this->actingAsMerchant($merchant);

        $response = $this->getJson("/api/plans/{$plan->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $plan->id)
            ->assertJsonPath('data.name', 'Growth')
            ->assertJsonPath('data.base_price', '50.00')
            ->assertJsonPath('data.billing_cycle', 'monthly')
            ->assertJsonPath('data.included_units', 1000)
            ->assertJsonPath('data.overage_rate', '2.5000')
            ->assertJsonPath('data.merchant_id', $merchant->id);

        $this->assertSame([
            'id' => $plan->id,
            'name' => 'Growth',
            'base_price' => '50.00',
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => '2.5000',
        ], Cache::store(config('usage.plan_pricing_cache_store'))->get(
            app(PlanPricingService::class)->cacheKey($merchant->id, $plan->id),
        ));
    }

    public function test_pricing_lookup_does_not_cross_merchant_boundaries(): void
    {
        $merchant = $this->createMerchant();
        $otherMerchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $pricingService = app(PlanPricingService::class);

        $pricingService->forMerchant($merchant->id, $plan->id);

        $this->expectException(ModelNotFoundException::class);

        $pricingService->forMerchant($otherMerchant->id, $plan->id);
    }

    public function test_plan_update_invalidates_cached_pricing(): void
    {
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $pricingService = app(PlanPricingService::class);
        $this->actingAsMerchant($merchant);

        $this->getJson("/api/plans/{$plan->id}")->assertOk();

        $response = $this->putJson("/api/plans/{$plan->id}", [
            'name' => 'Scale',
            'base_price' => 125,
            'billing_cycle' => 'yearly',
            'included_units' => 5000,
            'overage_rate' => 3.25,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Scale')
            ->assertJsonPath('data.base_price', '125.00');
        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => 'Scale',
            'base_price' => 125,
            'billing_cycle' => 'yearly',
            'included_units' => 5000,
            'overage_rate' => 3.25,
        ]);
        $this->assertFalse(Cache::store(config('usage.plan_pricing_cache_store'))->has(
            $pricingService->cacheKey($merchant->id, $plan->id),
        ));

        $this->getJson("/api/plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Scale')
            ->assertJsonPath('data.included_units', 5000);
    }

    public function test_plan_delete_invalidates_cached_pricing(): void
    {
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $pricingService = app(PlanPricingService::class);
        $this->actingAsMerchant($merchant);

        $this->getJson("/api/plans/{$plan->id}")->assertOk();

        $this->deleteJson("/api/plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Plan deleted successfully.');

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
        $this->assertFalse(Cache::store(config('usage.plan_pricing_cache_store'))->has(
            $pricingService->cacheKey($merchant->id, $plan->id),
        ));
    }

    public function test_cached_pricing_expires_after_ten_minutes(): void
    {
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $this->actingAsMerchant($merchant);

        $this->travelTo('2026-12-25 12:00:00');
        $this->getJson("/api/plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Growth');

        DB::table('plans')
            ->where('id', $plan->id)
            ->update(['name' => 'Fresh from database']);
        $this->travel(9)->minutes();

        $this->getJson("/api/plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Growth');

        $this->travel(2)->minutes();

        $this->getJson("/api/plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Fresh from database');
    }

    public function test_pricing_cache_falls_back_to_the_array_store_when_redis_is_unavailable(): void
    {
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $key = app(PlanPricingService::class)->cacheKey($merchant->id, $plan->id);
        config([
            'usage.plan_pricing_cache_store' => 'failover',
            'cache.stores.redis.host' => '127.0.0.1',
            'cache.stores.redis.port' => 1,
        ]);
        Cache::forgetDriver('failover');
        Cache::forgetDriver('redis');

        $pricing = app(PlanPricingService::class)->forMerchant($merchant->id, $plan->id);

        $this->assertSame($pricing, Cache::store('array')->get($key));
    }

    public function test_new_subscriptions_use_current_pricing_and_keep_subscription_and_invoice_history(): void
    {
        $merchant = $this->createMerchant();
        $customer = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Beta Retail',
            'email' => 'beta@example.test',
        ]);
        $plan = $this->createPlan($merchant);
        $pricingService = app(PlanPricingService::class);
        $stalePricing = $pricingService->forMerchant($merchant->id, $plan->id);
        $this->actingAsMerchant($merchant);

        $this->putJson("/api/plans/{$plan->id}", [
            'base_price' => 125,
            'billing_cycle' => 'yearly',
            'included_units' => 5000,
            'overage_rate' => 3.25,
        ])->assertOk();

        Cache::store(config('usage.plan_pricing_cache_store'))->put(
            $pricingService->cacheKey($merchant->id, $plan->id),
            $stalePricing,
            now()->addMinutes(10),
        );

        $response = $this->postJson('/api/subscriptions', [
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'start_date' => '2026-12-25',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.pricing_snapshot.name', 'Growth')
            ->assertJsonPath('data.pricing_snapshot.base_price', '125.00')
            ->assertJsonPath('data.pricing_snapshot.billing_cycle', 'yearly')
            ->assertJsonPath('data.pricing_snapshot.included_units', 5000)
            ->assertJsonPath('data.pricing_snapshot.overage_rate', '3.2500');

        $subscription = Subscription::query()->firstOrFail();
        $this->assertSame([
            'id' => $plan->id,
            'name' => 'Growth',
            'base_price' => '125.00',
            'billing_cycle' => 'yearly',
            'included_units' => 5000,
            'overage_rate' => '3.2500',
        ], $subscription->pricing_snapshot);
        $this->assertSame('2027-12-24', $subscription->billing_end->toDateString());

        $now = now();
        $invoiceId = DB::table('invoices')->insertGetId([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-1001',
            'billing_start' => '2026-12-25',
            'billing_end' => '2027-12-24',
            'base_amount' => 125,
            'overage_amount' => 10,
            'total_amount' => 135,
            'status' => 'generated',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $invoiceItemId = DB::table('invoice_items')->insertGetId([
            'invoice_id' => $invoiceId,
            'description' => 'Growth subscription',
            'quantity' => 1,
            'unit_price' => 125,
            'amount' => 125,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->putJson("/api/plans/{$plan->id}", [
            'name' => 'Enterprise',
            'base_price' => 250,
            'included_units' => 10000,
        ])->assertOk();

        $this->assertSame('Growth', $subscription->fresh()->pricing_snapshot['name']);
        $this->assertSame('125.00', $subscription->fresh()->pricing_snapshot['base_price']);
        $this->assertSame(125.0, (float) DB::table('invoice_items')
            ->where('id', $invoiceItemId)
            ->value('unit_price'));
        $this->assertSame(125.0, (float) DB::table('invoices')
            ->where('id', $invoiceId)
            ->value('base_amount'));
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'name' => 'Acme Corp',
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    private function createPlan(Merchant $merchant): Plan
    {
        return Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price' => 50,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 2.5,
        ]);
    }

    private function actingAsMerchant(Merchant $merchant): void
    {
        $user = User::factory()->create();
        $user->merchant()->associate($merchant);
        $user->save();

        Sanctum::actingAs($user);
    }
}
