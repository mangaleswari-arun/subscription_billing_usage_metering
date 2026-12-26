<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyUsage;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-15 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_displays_live_usage_projection_churn_and_status(): void
    {
        $merchant = Merchant::create([
            'name' => 'Acme Corp',
            'email' => 'merchant@example.test',
        ]);
        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price' => 50,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 2.5,
        ]);
        $beta = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Beta Retail',
            'email' => 'beta@example.test',
        ]);
        $nova = Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Nova Trading',
            'email' => 'nova@example.test',
        ]);
        $betaSubscription = $this->activeSubscription($merchant, $beta, $plan);
        $novaSubscription = $this->activeSubscription($merchant, $nova, $plan);

        DailyUsage::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $beta->id,
            'subscription_id' => $betaSubscription->id,
            'usage_date' => '2026-12-10',
            'total_units' => 600,
        ]);
        DailyUsage::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $nova->id,
            'subscription_id' => $novaSubscription->id,
            'usage_date' => '2026-11-10',
            'total_units' => 100,
        ]);
        DailyUsage::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $nova->id,
            'subscription_id' => $novaSubscription->id,
            'usage_date' => '2026-12-12',
            'total_units' => 40,
        ]);
        $pendingEvent = UsageEvent::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $beta->id,
            'subscription_id' => $betaSubscription->id,
            'event_id' => 'pending-beta-usage',
            'event_type' => 'api_call',
            'quantity' => 100,
            'occurred_at' => '2026-12-15 10:00:00',
            'usage_date' => '2026-12-15',
        ]);
        $this->assertSame('2026-12-15', $pendingEvent->fresh()->usage_date->toDateString());
        $this->assertNull($pendingEvent->fresh()->aggregated_at);
        $this->actingAsMerchant($merchant);

        $response = $this->get(route('merchants.dashboard', $merchant));

        $response->assertOk()
            ->assertViewIs('merchant.dashboard')
            ->assertSee('Merchant Dashboard')
            ->assertSee('Acme Corp')
            ->assertSee('Beta Retail')
            ->assertSee('Nova Trading')
            ->assertSee('60% drop')
            ->assertSee('Pending')
            ->assertSee('unaggregated');

        $response->assertViewHas('dashboard', function (array $dashboard): bool {
            $this->assertSame(740, $dashboard['cycle']['usage']);
            $this->assertSame(2000, $dashboard['cycle']['allowance']);
            $this->assertSame(700, $dashboard['top_customers'][0]['usage']);
            $this->assertSame(70, $dashboard['top_customers'][0]['percentage']);
            $this->assertSame('Nova Trading', $dashboard['churn_risks'][0]['name']);
            $this->assertSame(60, $dashboard['churn_risks'][0]['percentage_drop']);
            $this->assertSame(100, $dashboard['daily_usage']['values'][29]);
            $this->assertEqualsWithDelta(1116.67, $dashboard['projected_overage_revenue'], 0.01);

            return true;
        });
    }

    public function test_dashboard_returns_an_empty_state_for_a_merchant_without_active_subscriptions(): void
    {
        $merchant = Merchant::create([
            'name' => 'New Merchant',
            'email' => 'new@example.test',
        ]);
        $this->actingAsMerchant($merchant);

        $this->get(route('merchants.dashboard', $merchant))
            ->assertOk()
            ->assertSee('No active billing cycle')
            ->assertSee('No active plan')
            ->assertSee('No daily usage data is available');
    }

    private function activeSubscription(
        Merchant $merchant,
        Customer $customer,
        Plan $plan,
    ): Subscription {
        return Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'start_date' => '2026-12-01',
            'billing_start' => '2026-12-01',
            'billing_end' => '2026-12-31',
            'status' => 'active',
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
