<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUsageRequest;
use App\Models\Subscription;
use App\Models\UsageEvent;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class UsageController extends Controller
{
    /**
     * Record customer usage.
     */
    public function store(StoreUsageRequest $request)
    {
        $data = $request->validated();
        $merchantId = (int) $request->user()->merchant_id;

        abort_unless((int) $data['merchant_id'] === $merchantId, 404);

        $subscription = Subscription::query()
            ->where('merchant_id', $merchantId)
            ->findOrFail($data['subscription_id']);

        if ((int) $subscription->customer_id !== (int) $data['customer_id']) {
            abort(404);
        }

        // Only active subscriptions can record usage
        if ($subscription->status !== 'active') {
            return response()->json([
                'message' => 'Subscription is not active.',
            ], 422);
        }

        $occurredAt = Carbon::parse($data['occurred_at']);

        // Validate usage date against subscription period
        if (
            $occurredAt->lt($subscription->start_date->copy()->startOfDay()) ||
            $occurredAt->gt($subscription->billing_end->copy()->endOfDay())
        ) {
            return response()->json([
                'message' => 'Usage date is outside the subscription billing period.',
            ], 422);
        }

        // Check cancellation/end date, if present
        if (
            $subscription->end_date &&
            $occurredAt->gt($subscription->end_date->copy()->endOfDay())
        ) {
            return response()->json([
                'message' => 'Usage date is after the subscription end date.',
            ], 422);
        }

        try {
            $usage = DB::transaction(function () use ($data, $occurredAt) {
                return UsageEvent::create([
                    'merchant_id' => $data['merchant_id'],
                    'customer_id' => $data['customer_id'],
                    'subscription_id' => $data['subscription_id'],
                    'event_id' => $data['event_id'],
                    'event_type' => $data['event_type'],
                    'quantity' => $data['quantity'],
                    'occurred_at' => $occurredAt,
                    'usage_date' => $occurredAt->toDateString(),
                ]);
            });
        } catch (QueryException $exception) {
            // Handle duplicate event ID using the database unique constraint
            $existingUsage = UsageEvent::where('merchant_id', $data['merchant_id'])
                ->where('event_id', $data['event_id'])
                ->first();

            if (! $existingUsage) {
                throw $exception;
            }

            // Same event ID with different data is a conflict
            $samePayload =
                $existingUsage->customer_id == $data['customer_id'] &&
                $existingUsage->subscription_id == $data['subscription_id'] &&
                $existingUsage->event_type == $data['event_type'] &&
                $existingUsage->quantity == $data['quantity'] &&
                $existingUsage->occurred_at->equalTo($occurredAt);

            if (! $samePayload) {
                return response()->json([
                    'message' => 'This event ID has already been used with different data.',
                ], 409);
            }

            // Retry of an already accepted event
            return response()->json([
                'message' => 'Usage event was already recorded.',
                'data' => $existingUsage,
            ], 200);
        }

        return response()->json([
            'message' => 'Usage recorded successfully.',
            'data' => $usage,
        ], 201);
    }
}
