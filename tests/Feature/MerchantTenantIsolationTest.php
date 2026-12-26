<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_only_list_and_show_its_own_resources(): void
    {
        $merchant = $this->createMerchant('owned@example.test');
        $otherMerchant = $this->createMerchant('other@example.test');
        $customer = $this->createCustomer($merchant, 'owned-customer@example.test');
        $otherCustomer = $this->createCustomer($otherMerchant, 'other-customer@example.test');
        $plan = $this->createPlan($merchant);
        $otherPlan = $this->createPlan($otherMerchant);
        $subscription = $this->createSubscription($merchant, $customer, $plan);
        $otherSubscription = $this->createSubscription($otherMerchant, $otherCustomer, $otherPlan);
        $invoice = $this->createInvoice($merchant, $customer, $subscription, 'INV-OWNED');
        $otherInvoice = $this->createInvoice(
            $otherMerchant,
            $otherCustomer,
            $otherSubscription,
            'INV-OTHER',
        );
        $this->actingAsMerchant($merchant);

        $this->getJson('/api/merchants')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $merchant->id);
        $this->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer->id);
        $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $plan->id);
        $this->getJson('/api/subscriptions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $subscription->id);
        $this->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $invoice->id);

        $this->getJson("/api/merchants/{$otherMerchant->id}")->assertNotFound();
        $this->getJson("/api/customers/{$otherCustomer->id}")->assertNotFound();
        $this->getJson("/api/plans/{$otherPlan->id}")->assertNotFound();
        $this->getJson("/api/subscriptions/{$otherSubscription->id}")->assertNotFound();
        $this->getJson("/api/invoices/{$otherInvoice->id}")->assertNotFound();
        $this->get(route('merchants.dashboard', $otherMerchant))->assertNotFound();
    }

    public function test_merchant_cannot_create_a_resource_for_another_merchant(): void
    {
        $merchant = $this->createMerchant('owned@example.test');
        $otherMerchant = $this->createMerchant('other@example.test');
        $this->actingAsMerchant($merchant);

        $this->postJson('/api/customers', [
            'merchant_id' => $otherMerchant->id,
            'name' => 'Foreign Customer',
            'email' => 'foreign-customer@example.test',
        ])->assertNotFound();

        $this->postJson('/api/plans', [
            'merchant_id' => $otherMerchant->id,
            'name' => 'Foreign Plan',
            'base_price' => 20,
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate' => 1,
        ])->assertNotFound();

        $this->assertDatabaseMissing('customers', ['email' => 'foreign-customer@example.test']);
        $this->assertDatabaseMissing('plans', ['name' => 'Foreign Plan']);
    }

    public function test_unlinked_user_cannot_use_merchant_resources(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/plans')->assertForbidden();
    }

    public function test_authenticated_user_becomes_owner_when_creating_a_merchant(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/merchants', [
            'name' => 'Acme Corp',
            'email' => 'new-merchant@example.test',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'merchant_id' => $response->json('data.id'),
        ]);
    }

    private function createMerchant(string $email): Merchant
    {
        return Merchant::create([
            'name' => 'Merchant '.fake()->unique()->word(),
            'email' => $email,
        ]);
    }

    private function createCustomer(Merchant $merchant, string $email): Customer
    {
        return Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Customer '.fake()->word(),
            'email' => $email,
        ]);
    }

    private function createPlan(Merchant $merchant): Plan
    {
        return Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Plan '.fake()->unique()->word(),
            'base_price' => 50,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 1,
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
            'start_date' => '2026-12-01',
            'billing_start' => '2026-12-01',
            'billing_end' => '2026-12-31',
            'status' => 'active',
        ]);
    }

    private function createInvoice(
        Merchant $merchant,
        Customer $customer,
        Subscription $subscription,
        string $invoiceNumber,
    ): Invoice {
        return Invoice::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => $invoiceNumber,
            'billing_start' => '2026-12-01',
            'billing_end' => '2026-12-31',
            'base_amount' => 50,
            'overage_amount' => 0,
            'total_amount' => 50,
            'status' => 'generated',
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
