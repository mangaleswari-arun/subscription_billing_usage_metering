<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMerchantRequest;
use App\Http\Requests\UpdateMerchantRequest;
use App\Http\Resources\MerchantResource;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MerchantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $merchants = Merchant::query()
            ->whereKey($request->user()->merchant_id)
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return MerchantResource::collection($merchants);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMerchantRequest $request)
    {
        $merchant = DB::transaction(function () use ($request) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);
            abort_if($user->merchant_id !== null, 409);

            $merchant = Merchant::create($request->validated());
            $user->merchant()->associate($merchant);
            $user->save();

            return $merchant;
        });

        return response()->json([
            'success' => true,
            'message' => 'Merchant created successfully',
            'data' => new MerchantResource($merchant),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Merchant $merchant)
    {
        return response()->json([
            'success' => true,
            'data' => new MerchantResource($merchant),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateMerchantRequest $request,
        Merchant $merchant
    ) {
        DB::transaction(function () use ($request, $merchant) {
            $merchant->update($request->validated());
        });

        return response()->json([
            'success' => true,
            'message' => 'Merchant updated successfully',
            'data' => new MerchantResource($merchant->fresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Merchant $merchant)
    {
        if ($merchant->subscriptions()->exists()) {
            $merchant->update(['status' => 'inactive']);

            $message = 'Merchant deactivated because subscriptions exist.';
        } else {
            $merchant->delete();

            $message = 'Merchant deleted successfully.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }
}
