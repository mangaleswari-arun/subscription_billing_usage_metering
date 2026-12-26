<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use App\Services\PlanPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $plans = Plan::query()
            ->where('merchant_id', $request->user()->merchant_id)
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        return PlanResource::collection($plans);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlanRequest $request)
    {
        $plan = DB::transaction(function () use ($request) {
            return Plan::create($request->validated());
        });

        return response()->json([
            'success' => true,
            'message' => 'Plan created successfully',
            'data' => new PlanResource($plan),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Plan $plan, PlanPricingService $pricingService)
    {
        return response()->json([
            'success' => true,
            'data' => [
                ...$pricingService->forMerchant($plan->merchant_id, $plan->id),
                'merchant_id' => $plan->merchant_id,
                'created_at' => $plan->created_at,
                'updated_at' => $plan->updated_at,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdatePlanRequest $request,
        Plan $plan,
        PlanPricingService $pricingService,
    ) {
        DB::transaction(function () use ($request, $plan) {
            $plan->update($request->validated());
        });

        $pricingService->forget($plan);

        return response()->json([
            'success' => true,
            'message' => 'Plan updated successfully',
            'data' => new PlanResource($plan->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Plan $plan, PlanPricingService $pricingService)
    {
        if ($plan->subscriptions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This plan has subscriptions and cannot be deleted. Deactivate it instead.',
            ], 409);
        }

        $plan->delete();
        $pricingService->forget($plan);

        return response()->json([
            'success' => true,
            'message' => 'Plan deleted successfully.',
        ]);
    }
}
