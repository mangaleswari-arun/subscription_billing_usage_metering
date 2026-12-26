<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->where('merchant_id', $request->user()->merchant_id)
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return CustomerResource::collection($customers);
    }

    // Store customer
    public function store(StoreCustomerRequest $request)
    {
        $data = $request->validated();

        $customer = DB::transaction(function () use ($data) {
            return Customer::create($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    // Show customer
    public function show(Customer $customer)
    {
        return response()->json([
            'success' => true,
            'data' => new CustomerResource($customer),
        ]);
    }

    // Update customer
    public function update(
        UpdateCustomerRequest $request,
        Customer $customer
    ) {
        DB::transaction(function () use ($request, $customer) {
            $customer->update($request->validated());
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => new CustomerResource($customer->fresh()),
        ]);
    }

    // Delete / deactivate customer
    public function destroy(Customer $customer)
    {
        if ($customer->subscriptions()->exists()) {
            $customer->update(['status' => 'inactive']);

            $message = 'Customer deactivated because subscriptions exist.';
        } else {
            $customer->delete();

            $message = 'Customer deleted successfully.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }
}
