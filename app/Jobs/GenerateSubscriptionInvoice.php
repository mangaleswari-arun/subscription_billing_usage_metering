<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class GenerateSubscriptionInvoice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [10, 30];

    public function __construct(
        public int $merchantId,
        public int $subscriptionId,
    ) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $subscription = Subscription::query()
                ->with('plan')
                ->where('merchant_id', $this->merchantId)
                ->whereIn('status', ['active', 'cancelled'])
                ->lockForUpdate()
                ->find($this->subscriptionId);

            if (! $subscription) {
                return;
            }

            $cycleStart = CarbonImmutable::parse($subscription->billing_start)->startOfDay();
            $cycleEnd = CarbonImmutable::parse($subscription->billing_end)->startOfDay();

            if ($cycleEnd->greaterThanOrEqualTo(CarbonImmutable::today())) {
                return;
            }

            $serviceStart = $cycleStart->greaterThan($subscription->start_date)
                ? $cycleStart
                : CarbonImmutable::parse($subscription->start_date)->startOfDay();
            $serviceEnd = $cycleEnd;

            if ($subscription->end_date) {
                $endDate = CarbonImmutable::parse($subscription->end_date)->startOfDay();
                $serviceEnd = $endDate->lessThan($cycleEnd) ? $endDate : $cycleEnd;
            }

            if ($serviceStart->greaterThan($serviceEnd)) {
                return;
            }

            $existingInvoice = Invoice::query()
                ->where('subscription_id', $subscription->id)
                ->whereDate('billing_start', $cycleStart->toDateString())
                ->whereDate('billing_end', $serviceEnd->toDateString())
                ->exists();

            if ($existingInvoice) {
                return;
            }

            $pricing = $subscription->pricing_snapshot ?? [
                'name' => $subscription->plan->name,
                'base_price' => $subscription->plan->base_price,
                'billing_cycle' => $subscription->plan->billing_cycle,
                'included_units' => $subscription->plan->included_units,
                'overage_rate' => $subscription->plan->overage_rate,
            ];

            $usageStart = $serviceStart->toDateString();
            $usageEnd = $serviceEnd->endOfDay()->toDateTimeString();
            $dailyUsage = DB::table('daily_usages')
                ->where('merchant_id', $subscription->merchant_id)
                ->where('subscription_id', $subscription->id)
                ->whereBetween('usage_date', [$usageStart, $usageEnd])
                ->sum('total_units');
            $unaggregatedUsage = DB::table('usage_events')
                ->where('merchant_id', $subscription->merchant_id)
                ->where('subscription_id', $subscription->id)
                ->whereNull('aggregated_at')
                ->whereBetween('usage_date', [$usageStart, $usageEnd])
                ->sum('quantity');
            $totalUsage = (int) $dailyUsage + (int) $unaggregatedUsage;
            $cycleDays = (int) $cycleStart->diffInDays($cycleEnd) + 1;
            $billableDays = (int) $serviceStart->diffInDays($serviceEnd) + 1;
            $baseAmount = round(
                (float) $pricing['base_price'] * $billableDays / $cycleDays,
                2,
            );
            $includedUnits = (int) $pricing['included_units'];
            $overageUnits = max(0, $totalUsage - $includedUnits);
            $overageAmount = round(
                $overageUnits * (float) $pricing['overage_rate'],
                2,
            );
            $totalAmount = round($baseAmount + $overageAmount, 2);

            $invoice = Invoice::create([
                'merchant_id' => $subscription->merchant_id,
                'customer_id' => $subscription->customer_id,
                'subscription_id' => $subscription->id,
                'invoice_number' => sprintf(
                    'INV-%d-%s-%s',
                    $subscription->id,
                    $cycleStart->format('Ymd'),
                    $serviceEnd->format('Ymd'),
                ),
                'billing_start' => $cycleStart->toDateString(),
                'billing_end' => $serviceEnd->toDateString(),
                'base_amount' => $baseAmount,
                'overage_amount' => $overageAmount,
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            $prorationLabel = $billableDays === $cycleDays
                ? ''
                : sprintf(' (%d of %d days)', $billableDays, $cycleDays);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => 'Base plan: '.$pricing['name'].$prorationLabel,
                'quantity' => 1,
                'unit_price' => $baseAmount,
                'amount' => $baseAmount,
            ]);

            if ($overageUnits > 0) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => "Usage over included allowance ({$totalUsage} total units)",
                    'quantity' => $overageUnits,
                    'unit_price' => $pricing['overage_rate'],
                    'amount' => $overageAmount,
                ]);
            }

            $invoice->update(['status' => 'generated']);

            if ($subscription->status === 'active' && $subscription->end_date === null) {
                $nextCycleStart = $cycleEnd->addDay();
                $nextCycleEnd = $pricing['billing_cycle'] === 'yearly'
                    ? $nextCycleStart->addYearNoOverflow()->subDay()
                    : $nextCycleStart->addMonthNoOverflow()->subDay();

                $subscription->update([
                    'billing_start' => $nextCycleStart->toDateString(),
                    'billing_end' => $nextCycleEnd->toDateString(),
                ]);
            }
        }, 3);
    }
}
