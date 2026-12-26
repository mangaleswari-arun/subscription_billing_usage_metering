<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $invoices = Invoice::query()
            ->where('merchant_id', $request->user()->merchant_id)
            ->with('items')
            ->latest()
            ->paginate(20);

        return response()->json($invoices);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless(
            (int) $invoice->merchant_id === (int) $request->user()->merchant_id,
            404,
        );

        return response()->json([
            'data' => $invoice->load('items'),
        ]);
    }
}
