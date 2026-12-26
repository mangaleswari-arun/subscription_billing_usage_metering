<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function forMerchant(Merchant $merchant): array
    {
        $today = CarbonImmutable::today();
        $subscriptions = $merchant->subscriptions()
            ->where('status', 'active')
            ->whereDate('billing_start', '<=', $today->toDateString())
            ->whereDate('billing_end', '>=', $today->toDateString())
            ->with(['customer', 'plan'])
            ->get();

        $usageBySubscription = $this->usageBySubscription($merchant, $subscriptions, $today);
        $cycleUsage = 0;
        $cycleAllowance = 0;
        $projectedOverageRevenue = 0.0;
        $customerUsage = [];
        $activePlans = [];

        foreach ($subscriptions as $subscription) {
            $pricing = $subscription->pricing_snapshot ?? [
                'name' => $subscription->plan->name,
                'included_units' => $subscription->plan->included_units,
                'overage_rate' => $subscription->plan->overage_rate,
                'billing_cycle' => $subscription->plan->billing_cycle,
            ];
            $subscriptionUsage = $usageBySubscription[$subscription->id] ?? 0;
            $allowance = (int) $pricing['included_units'];
            $cycleUsage += $subscriptionUsage;
            $cycleAllowance += $allowance;

            $cycleDays = max(
                1,
                $subscription->billing_start->diffInDays($subscription->billing_end) + 1,
            );
            $elapsedDays = max(
                1,
                $subscription->billing_start->diffInDays($today) + 1,
            );
            $projectedUnits = $subscriptionUsage * $cycleDays / $elapsedDays;
            $projectedOverageRevenue += max(0, $projectedUnits - $allowance)
                * (float) $pricing['overage_rate'];

            $customerId = $subscription->customer_id;
            $customerUsage[$customerId] ??= [
                'name' => $subscription->customer->name,
                'usage' => 0,
                'allowance' => 0,
            ];
            $customerUsage[$customerId]['usage'] += $subscriptionUsage;
            $customerUsage[$customerId]['allowance'] += $allowance;

            $activePlans[] = $pricing['name']
                .' — '.ucfirst($pricing['billing_cycle']);
        }

        $topCustomers = collect($customerUsage)
            ->map(fn (array $customer) => [
                ...$customer,
                'percentage' => $customer['allowance'] > 0
                    ? (int) round($customer['usage'] / $customer['allowance'] * 100)
                    : null,
            ])
            ->sortByDesc('usage')
            ->take(5)
            ->values()
            ->all();

        $currentMonthStart = $today->startOfMonth();
        $previousMonthStart = $currentMonthStart->subMonth();
        $previousMonthEnd = $previousMonthStart
            ->setDay(min($today->day, $previousMonthStart->daysInMonth))
            ->endOfDay();
        $currentUsageByCustomer = $this->usageByCustomer(
            $merchant,
            $currentMonthStart,
            $today,
        );
        $previousUsageByCustomer = $this->usageByCustomer(
            $merchant,
            $previousMonthStart,
            $previousMonthEnd,
        );
        $activeCustomers = $merchant->customers()
            ->where('status', 'active')
            ->whereIn('id', array_keys($previousUsageByCustomer))
            ->get()
            ->keyBy('id');
        $churnRisks = [];

        foreach ($previousUsageByCustomer as $customerId => $previousUsage) {
            $currentUsage = $currentUsageByCustomer[$customerId] ?? 0;

            if ($previousUsage <= 0 || $currentUsage >= $previousUsage * 0.5) {
                continue;
            }

            $customer = $activeCustomers->get($customerId);

            if ($customer) {
                $churnRisks[] = [
                    'name' => $customer->name,
                    'percentage_drop' => (int) round((1 - $currentUsage / $previousUsage) * 100),
                ];
            }
        }

        usort(
            $churnRisks,
            fn (array $left, array $right) => $right['percentage_drop'] <=> $left['percentage_drop'],
        );

        $trendStart = $today->subDays(29);
        $dailyUsage = $this->usageByDate($merchant, $trendStart, $today);
        $trendLabels = [];
        $trendValues = [];

        for ($date = $trendStart; $date <= $today; $date = $date->addDay()) {
            $dateKey = $date->toDateString();
            $trendLabels[] = $date->format('M j');
            $trendValues[] = $dailyUsage[$dateKey] ?? 0;
        }

        $pendingEvents = DB::table('usage_events')
            ->where('merchant_id', $merchant->id)
            ->whereNull('aggregated_at')
            ->count();
        $rateLimit = (int) config('usage.rate_limit');
        $rateLimitWindow = (int) config('usage.rate_limit_window_minutes');

        return [
            'cycle' => [
                'usage' => $cycleUsage,
                'allowance' => $cycleAllowance,
                'percentage' => $cycleAllowance > 0
                    ? min(100, (int) round($cycleUsage / $cycleAllowance * 100))
                    : 0,
                'has_active_subscriptions' => $subscriptions->isNotEmpty(),
            ],
            'projected_overage_revenue' => round($projectedOverageRevenue, 2),
            'active_plan' => match (count(array_unique($activePlans))) {
                0 => null,
                1 => $activePlans[0],
                default => count(array_unique($activePlans)).' active plans',
            },
            'top_customers' => $topCustomers,
            'churn_risks' => $churnRisks,
            'has_churn_comparison_data' => $previousUsageByCustomer !== [],
            'daily_usage' => [
                'labels' => $trendLabels,
                'values' => $trendValues,
                'has_data' => array_sum($trendValues) > 0,
            ],
            'system_status' => [
                'plan_pricing_cache' => match (config('usage.plan_pricing_cache_store')) {
                    'failover' => 'Redis with array fallback',
                    'redis' => 'Redis',
                    'array' => 'Array',
                    default => ucfirst((string) config('cache.default')),
                },
                'cache_ttl' => ((int) config('usage.plan_pricing_cache_ttl_seconds') / 60).' minutes',
                'aggregation_job' => $pendingEvents > 0 ? 'Pending' : 'Up to date',
                'pending_events' => $pendingEvents,
                'chunk_size' => (int) config('usage.aggregation_chunk_size'),
                'usage_endpoint_rate_limit' => sprintf(
                    '%s requests / %s minute%s',
                    number_format($rateLimit),
                    number_format($rateLimitWindow),
                    $rateLimitWindow === 1 ? '' : 's',
                ),
            ],
        ];
    }

    private function usageBySubscription(
        Merchant $merchant,
        Collection $subscriptions,
        CarbonImmutable $endDate,
    ): array {
        if ($subscriptions->isEmpty()) {
            return [];
        }

        $subscriptionsById = $subscriptions->keyBy('id');
        $startDate = $subscriptions
            ->min(fn (Subscription $subscription) => $subscription->billing_start->toDateString());
        $dateRange = [$startDate, $endDate->endOfDay()->toDateTimeString()];
        $usage = [];

        $dailyRows = DB::table('daily_usages')
            ->where('merchant_id', $merchant->id)
            ->whereIn('subscription_id', $subscriptionsById->keys())
            ->whereBetween('usage_date', $dateRange)
            ->select('subscription_id', 'usage_date')
            ->selectRaw('SUM(total_units) AS units')
            ->groupBy('subscription_id', 'usage_date')
            ->get();

        $pendingRows = DB::table('usage_events')
            ->where('merchant_id', $merchant->id)
            ->whereIn('subscription_id', $subscriptionsById->keys())
            ->whereNull('aggregated_at')
            ->whereBetween('usage_date', $dateRange)
            ->select('subscription_id', 'usage_date')
            ->selectRaw('SUM(quantity) AS units')
            ->groupBy('subscription_id', 'usage_date')
            ->get();

        foreach ($dailyRows->concat($pendingRows) as $row) {
            $subscription = $subscriptionsById->get($row->subscription_id);

            if ($row->usage_date < $subscription->billing_start->toDateString()) {
                continue;
            }

            $usage[$row->subscription_id] = ($usage[$row->subscription_id] ?? 0) + (int) $row->units;
        }

        return $usage;
    }

    private function usageByCustomer(
        Merchant $merchant,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): array {
        $dateRange = [$startDate->toDateString(), $endDate->endOfDay()->toDateTimeString()];
        $dailyRows = DB::table('daily_usages')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', $dateRange)
            ->select('customer_id')
            ->selectRaw('SUM(total_units) AS units')
            ->groupBy('customer_id')
            ->get();

        $pendingRows = DB::table('usage_events')
            ->where('merchant_id', $merchant->id)
            ->whereNull('aggregated_at')
            ->whereBetween('usage_date', $dateRange)
            ->select('customer_id')
            ->selectRaw('SUM(quantity) AS units')
            ->groupBy('customer_id')
            ->get();

        $usage = [];

        foreach ($dailyRows->concat($pendingRows) as $row) {
            $usage[$row->customer_id] = ($usage[$row->customer_id] ?? 0) + (int) $row->units;
        }

        return $usage;
    }

    private function usageByDate(
        Merchant $merchant,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
    ): array {
        $dateRange = [$startDate->toDateString(), $endDate->endOfDay()->toDateTimeString()];
        $dailyRows = DB::table('daily_usages')
            ->where('merchant_id', $merchant->id)
            ->whereBetween('usage_date', $dateRange)
            ->select('usage_date')
            ->selectRaw('SUM(total_units) AS units')
            ->groupBy('usage_date')
            ->get();

        $pendingRows = DB::table('usage_events')
            ->where('merchant_id', $merchant->id)
            ->whereNull('aggregated_at')
            ->whereBetween('usage_date', $dateRange)
            ->select('usage_date')
            ->selectRaw('SUM(quantity) AS units')
            ->groupBy('usage_date')
            ->get();

        $usage = [];

        foreach ($dailyRows->concat($pendingRows) as $row) {
            $date = CarbonImmutable::parse($row->usage_date)->toDateString();
            $usage[$date] = ($usage[$date] ?? 0) + (int) $row->units;
        }

        return $usage;
    }
}
