<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMerchantTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $merchantId = (int) $request->user()->merchant_id;

        if ($merchantId === 0) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                abort(403);
            }

            return response()->json([
                'message' => 'This account is not associated with a merchant.',
            ], 403);
        }

        $route = $request->route();

        foreach ([
            'merchant' => Merchant::class,
            'customer' => Customer::class,
            'plan' => Plan::class,
            'subscription' => Subscription::class,
            'invoice' => Invoice::class,
        ] as $parameter => $modelClass) {
            $value = $route?->parameter($parameter);

            if ($value === null) {
                continue;
            }

            $model = $value instanceof Model
                ? $value
                : $modelClass::query()->find($value);

            $resourceMerchantId = $model instanceof Merchant
                ? $model->getKey()
                : $model?->merchant_id;

            abort_unless(
                $resourceMerchantId !== null && (int) $resourceMerchantId === $merchantId,
                404,
            );
        }

        return $next($request);
    }
}
