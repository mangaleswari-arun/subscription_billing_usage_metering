<?php

namespace Tests\Feature;

use App\Jobs\GenerateSubscriptionInvoice;
use App\Models\Customer;
use App\Models\DailyUsage;
use App\Models\Invoice;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InvoiceGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ended_cycles_dispatch_invoice_jobs_and_skip_future_cycles(): void
    {
        $this->travelTo('2027-01-01 00:30:00');
        $merchant = $this->createMerchant();
        $plan = $this->createPlan($merchant);
        $endedCustomer = $this->createCustomer($merchant, 'ended@example.test');
        $futureCustomer = $this->createCustomer($merchant, 'future@example.test');
        $endedSubscription = $this->createSubscription(
            $merchant,
            $endedCustomer,
            $plan,
            '2026-12-01',
            '2026-12-31',
        );
        $this->createSubscription(
            $merchant,
            $futureCustomer,
            $plan,
            '2027-01-01',
            '2027-01-31',
        );
        Queue::fake();

        $this->artisan('invoices:generate')->assertExitCode(0);

        Queue::assertPushed(
            GenerateSubscriptionInvoice::class,
            fn (GenerateSubscriptionInvoice $job): bool => $job->merchantId === $merchant->id
                && $job->subscriptionId === $endedSubscription->id,
        );
    }

    public function test_invoice_uses_period_usage_and_prorates_the_base_amount_once(): void
    {
        $this->travelTo('2027-01-01 00:30:00');
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant, 'customer@example.test');
        $plan = $this->createPlan($merchant, [
            'base_price' => 310,
            'included_units' => 100,
            'overage_rate' => 2.5,
        ]);
        $subscription = $this->createSubscription(
            $merchant,
            $customer,
            $plan,
            '2026-12-16',
            '2026-12-31',
            '2026-12-01',
        );
        DailyUsage::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'usage_date' => '2026-12-10',
            'total_units' => 900,
        ]);
        DailyUsage::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'usage_date' => '2026-12-20',
            'total_units' => 120,
        ]);
        UsageEvent::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'event_id' => 'invoice-pending-usage',
            'event_type' => 'api_call',
            'quantity' => 10,
            'occurred_at' => '2026-12-25 12:00:00',
            'usage_date' => '2026-12-25',
        ]);
        $job = new GenerateSubscriptionInvoice($merchant->id, $subscription->id);

        $job->handle();
        $job->handle();

        $invoice = Invoice::query()->with('items')->firstOrFail();
        $this->assertSame('generated', $invoice->status);
        $this->assertSame('160.00', $invoice->base_amount);
        $this->assertSame('75.00', $invoice->overage_amount);
        $this->assertSame('235.00', $invoice->total_amount);
        $this->assertSame('2026-12-01', $invoice->billing_start->toDateString());
        $this->assertSame('2026-12-31', $invoice->billing_end->toDateString());
        $this->assertCount(2, $invoice->items);
        $baseItem = $invoice->items->firstWhere('description', 'Base plan: Growth (16 of 31 days)');
        $overageItem = $invoice->items->firstWhere(
            'description',
            'Usage over included allowance (130 total units)',
        );
        $this->assertNotNull($baseItem);
        $this->assertNotNull($overageItem);
        $this->assertSame(30, $overageItem->quantity);
        $this->assertSame('2.5000', $overageItem->unit_price);
        $this->assertSame('75.00', $overageItem->amount);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame(
            '2027-01-01',
            $subscription->fresh()->billing_start->toDateString(),
        );
    }

    public function test_retrying_a_cancelled_cycle_does_not_create_a_duplicate_invoice(): void
    {
        $this->travelTo('2027-01-01 00:30:00');
        $merchant = $this->createMerchant();
        $customer = $this->createCustomer($merchant, 'cancelled@example.test');
        $plan = $this->createPlan($merchant);
        $subscription = $this->createSubscription(
            $merchant,
            $customer,
            $plan,
            '2026-12-01',
            '2026-12-31',
        );
        $subscription->update([
            'status' => 'cancelled',
            'end_date' => '2026-12-31',
        ]);
        $job = new GenerateSubscriptionInvoice($merchant->id, $subscription->id);

        $job->handle();
        $job->handle();

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 1);
    }

    private function createMerchant(): Merchant
    {
        return Merchant::create([
            'name' => 'Acme Corp',
            'email' => fake()->unique()->safeEmail(),
        ]);
    }

    private function createCustomer(Merchant $merchant, string $email): Customer
    {
        return Customer::create([
            'merchant_id' => $merchant->id,
            'name' => 'Customer',
            'email' => $email,
        ]);
    }

    private function createPlan(Merchant $merchant, array $overrides = []): Plan
    {
        return Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price' => 100,
            'billing_cycle' => 'monthly',
            'included_units' => 1000,
            'overage_rate' => 1,
            ...$overrides,
        ]);
    }

    private function createSubscription(
        Merchant $merchant,
        Customer $customer,
        Plan $plan,
        string $startDate,
        string $billingEnd,
        ?string $billingStart = null,
    ): Subscription {
        return Subscription::create([
            'merchant_id' => $merchant->id,
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'start_date' => $startDate,
            'billing_start' => $billingStart ?? $startDate,
            'billing_end' => $billingEnd,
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
}
