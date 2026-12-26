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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('subscription_id')->constrained();

            $table->string('invoice_number')->unique();

            $table->date('billing_start');
            $table->date('billing_end');

            $table->decimal('base_amount', 12, 2);
            $table->decimal('overage_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);

            $table->string('status')->default('generated');

            $table->timestamps();

            $table->unique(
                ['subscription_id', 'billing_start', 'billing_end'],
                'invoice_subscription_period_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
