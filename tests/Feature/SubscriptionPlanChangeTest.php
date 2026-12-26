<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionPlanChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_change_plan_during_the_billing_cycle(): void
    {
        $this->travelTo('2027-01-15 10:00:00');
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);
        $oldPlan = $this->createPlan($merchant, 'Starter', 30);
        $newPlan = $this->createPlan($merchant, 'Growth', 80);
        $subscription = $this->createSubscription(
            $merchant,
            $customer,
            $oldPlan,
        );
        $this->actingAsMerchant($merchant);

        $this->putJson("/api/subscriptions/{$subscription->id}", [
            'plan_id' => $newPlan->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.plan_id', $newPlan->id)
            ->assertJsonPath('data.pricing_snapshot.id', $newPlan->id)
            ->assertJsonPath('data.pricing_snapshot.name', 'Growth');

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'plan_id' => $newPlan->id,
        ]);
        $this->assertDatabaseHas('subscription_history', [
            'subscription_id' => $subscription->id,
            'from_plan_id' => $oldPlan->id,
            'to_plan_id' => $newPlan->id,
            'effective_date' => '2027-01-15',
        ]);
        $this->assertSame(
            '2027-01-01',
            $subscription->fresh()->billing_start->toDateString(),
        );
        $this->assertSame(
            '2027-01-31',
            $subscription->fresh()->billing_end->toDateString(),
        );
    }

    public function test_plan_change_rejects_a_plan_from_another_merchant(): void
    {
        $merchant = $this->createMerchant();
        $otherMerchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant);
        $oldPlan = $this->createPlan($merchant, 'Starter', 30);
        $otherPlan = $this->createPlan($otherMerchant, 'Foreign', 80);
        $subscription = $this->createSubscription(
            $merchant,
            $customer,
            $oldPlan,
        );
        $this->actingAsMerchant($merchant);

        $this->putJson("/api/subscriptions/{$subscription->id}", [
            'plan_id' => $otherPlan->id,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'plan_id' => $oldPlan->id,
        ]);
        $this->assertDatabaseCount('subscription_history', 0);
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'name' => 'Merchant '.fake()->unique()->word(),
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    private function createCustomer(Merchant $merchant): Customer
    {
        return Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Customer',
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    private function createPlan(
        Merchant $merchant,
        string $name,
        int $basePrice,
    ): Plan {
        return Plan::create([
            'merchant_id' => $merchant->id,
            'name' => $name,
            'base_price' => $basePrice,
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => 2,
        ]);
    }

    private function createSubscription(
        Merchant $merchant,
        Customer $customer,
        Plan $plan,
    ): Subscription {
        return Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'start_date' => '2027-01-01',
            'billing_start' => '2027-01-01',
            'billing_end' => '2027-01-31',
            'status' => 'active',
            'pricing_snapshot' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'base_price' => $plan->base_price,
                'billing_cycle' => $plan->billing_cycle,
                'included_units' => $plan->included_units,
                'overage_rate' => $plan->overage_rate,
            ],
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
