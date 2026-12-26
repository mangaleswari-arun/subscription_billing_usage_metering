<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Facades\Cache;

class PlanPricingService
{
    public function forMerchant(int $merchantId, int $planId): array
    {
        $key = $this->cacheKey($merchantId, $planId);

        return Cache::store(config('usage.plan_pricing_cache_store'))->remember(
            $key,
            now()->addSeconds(config('usage.plan_pricing_cache_ttl_seconds')),
            fn (): array => $this->pricingDetails(
                Plan::query()
                    ->where('merchant_id', $merchantId)
                    ->findOrFail($planId),
            ),
        );
    }

    public function freshForSubscription(int $merchantId, int $planId): array
    {
        $plan = Plan::query()
            ->where('merchant_id', $merchantId)
            ->findOrFail($planId);

        return $this->pricingDetails($plan);
    }

    public function forget(Plan $plan): void
    {
        Cache::store(config('usage.plan_pricing_cache_store'))->forget(
            $this->cacheKey($plan->merchant_id, $plan->id),
        );
    }

    public function cacheKey(int $merchantId, int $planId): string
    {
        return "merchant:{$merchantId}:plan:{$planId}:pricing";
    }

    private function pricingDetails(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'base_price' => $plan->base_price,
            'billing_cycle' => $plan->billing_cycle,
            'included_units' => $plan->included_units,
            'overage_rate' => $plan->overage_rate,
        ];
    }
}
