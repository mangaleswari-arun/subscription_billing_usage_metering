<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_usages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('subscription_id')->constrained();

            $table->date('usage_date');
            $table->unsignedBigInteger('total_units')->default(0);

            $table->timestamps();

            $table->unique(
                ['subscription_id', 'usage_date'],
                'daily_subscription_date_unique'
            );

            $table->index(
                ['merchant_id', 'usage_date'],
                'daily_merchant_date_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_usages');
    }
};
