<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->json('pricing_snapshot')->nullable();
        });

        DB::table('subscriptions')
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->select(
                'subscriptions.id',
                'plans.id as plan_id',
                'plans.name',
                'plans.base_price',
                'plans.billing_cycle',
                'plans.included_units',
                'plans.overage_rate',
            )
            ->orderBy('subscriptions.id')
            ->chunk(500, function ($subscriptions): void {
                foreach ($subscriptions as $subscription) {
                    DB::table('subscriptions')
                        ->where('id', $subscription->id)
                        ->update([
                            'pricing_snapshot' => json_encode([
                                'id' => $subscription->plan_id,
                                'name' => $subscription->name,
                                'base_price' => $subscription->base_price,
                                'billing_cycle' => $subscription->billing_cycle,
                                'included_units' => $subscription->included_units,
                                'overage_rate' => $subscription->overage_rate,
                            ], JSON_THROW_ON_ERROR),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('pricing_snapshot');
        });
    }
};
