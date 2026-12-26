<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionRequest;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Subscription;
use App\Services\PlanPricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    /**
     * List subscriptions
     */
    public function index(Request $request)
    {
        $query = Subscription::with([
            'merchant',
            'customer',
            'plan',
        ])->where('merchant_id', $request->user()->merchant_id);

        if ($request->filled('merchant_id')) {
            $query->where('merchant_id', $request->merchant_id);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $subscriptions = $query
            ->latest()
            ->paginate(10);

        return response()->json($subscriptions);
    }

    /**
     * Create subscription
     */
    public function store(
        StoreSubscriptionRequest $request,
        PlanPricingService $pricingService,
    ) {
        $data = $request->validated();

        $merchant = Merchant::findOrFail($request->user()->merchant_id);
        $customer = $merchant->customers()->findOrFail($data['customer_id']);
        $merchant->plans()->findOrFail($data['plan_id']);

        // Check whether customer already has an active subscription
        $activeSubscription = Subscription::where(
            'customer_id',
            $customer->id
        )
            ->where('merchant_id', $merchant->id)
            ->where('status', 'active')
            ->exists();

        if ($activeSubscription) {
            return response()->json([
                'message' => 'Customer already has an active subscription.',
            ], 409);
        }

        $subscription = DB::transaction(function () use ($data, $pricingService) {
            $pricing = $pricingService->freshForSubscription(
                (int) $data['merchant_id'],
                (int) $data['plan_id'],
            );

            $startDate = isset($data['start_date'])
                ? Carbon::parse($data['start_date'])->startOfDay()
                : Carbon::today();

            // Calculate billing period end date
            if ($pricing['billing_cycle'] === 'yearly') {
                $billingEnd = $startDate->copy()
                    ->addYearNoOverflow()
                    ->subDay();
            } else {
                $billingEnd = $startDate->copy()
                    ->addMonthNoOverflow()
                    ->subDay();
            }

            return Subscription::create([
                'merchant_id' => $data['merchant_id'],
                'customer_id' => $data['customer_id'],
                'plan_id' => $data['plan_id'],
                'start_date' => $startDate->toDateString(),
                'end_date' => null,
                'billing_start' => $startDate->toDateString(),
                'billing_end' => $billingEnd->toDateString(),
                'status' => 'active',
                'pricing_snapshot' => $pricing,
            ]);
        });

        return response()->json([
            'message' => 'Subscription created successfully.',
            'data' => $subscription->load([
                'merchant',
                'customer',
                'plan',
            ]),
        ], 201);
    }

    /**
     * Show single subscription
     */
    public function show(Request $request, Subscription $subscription)
    {
        abort_unless(
            (int) $subscription->merchant_id === (int) $request->user()->merchant_id,
            404,
        );

        return response()->json([
            'data' => $subscription->load([
                'merchant',
                'customer',
                'plan',
            ]),
        ]);
    }

    /**
     * Update subscription
     */
    public function update(
        UpdateSubscriptionRequest $request,
        Subscription $subscription,
        PlanPricingService $pricingService,
    ) {
        abort_unless(
            (int) $subscription->merchant_id === (int) $request->user()->merchant_id,
            404,
        );

        if ($subscription->status !== 'active') {
            return response()->json([
                'message' => 'Only active subscriptions can be updated.',
            ], 422);
        }

        $data = $request->validated();

        if (isset($data['end_date'])) {
            if (Carbon::parse($data['end_date'])->lt($subscription->start_date)) {
                return response()->json([
                    'message' => 'End date cannot be before start date.',
                ], 422);
            }
        }

        DB::transaction(function () use ($data, $pricingService, $subscription): void {
            $subscription = Subscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (isset($data['plan_id']) && (int) $data['plan_id'] !== (int) $subscription->plan_id) {
                $pricing = $pricingService->freshForSubscription(
                    (int) $subscription->merchant_id,
                    (int) $data['plan_id'],
                );

                $oldPlanId = $subscription->plan_id;
                $oldPricing = $subscription->pricing_snapshot;

                $subscription->update([
                    'plan_id' => $data['plan_id'],
                    'pricing_snapshot' => $pricing,
                ]);

                $subscription->history()->create([
                    'subscription_id' => $subscription->id,
                    'from_plan_id' => $oldPlanId,
                    'to_plan_id' => $data['plan_id'],
                    'effective_date' => Carbon::today()->toDateString(),
                    'from_pricing_snapshot' => $oldPricing,
                    'to_pricing_snapshot' => $pricing,
                ]);
            }

            if (array_key_exists('end_date', $data)) {
                $subscription->update(['end_date' => $data['end_date']]);
            }
        });

        return response()->json([
            'message' => 'Subscription updated successfully.',
            'data' => $subscription->fresh()->load([
                'merchant',
                'customer',
                'plan',
            ]),
        ]);
    }

    /**
     * Cancel subscription
     */
    public function cancel(Request $request, Subscription $subscription)
    {
        abort_unless(
            (int) $subscription->merchant_id === (int) $request->user()->merchant_id,
            404,
        );

        if ($subscription->status !== 'active') {
            return response()->json([
                'message' => 'Subscription is not active.',
            ], 422);
        }

        $subscription->update([
            'status' => 'cancelled',
            'end_date' => Carbon::today()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Subscription cancelled successfully.',
            'data' => $subscription->fresh(),
        ]);
    }

    /**
     * Delete subscription
     */
    public function destroy(Request $request, Subscription $subscription)
    {
        abort_unless(
            (int) $subscription->merchant_id === (int) $request->user()->merchant_id,
            404,
        );

        if ($subscription->usageEvents()->exists() ||
            $subscription->dailyUsage()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a subscription with usage records. Cancel it instead.',
            ], 409);
        }

        $subscription->delete();

        return response()->json([
            'message' => 'Subscription deleted successfully.',
        ]);
    }
}
