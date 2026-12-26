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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained();

            $table->foreignId('customer_id')
                ->constrained();

            $table->foreignId('plan_id')
                ->constrained();

            $table->date('start_date');
            $table->date('end_date')->nullable();

            $table->date('billing_start');
            $table->date('billing_end');

            $table->string('status')->default('active');

            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
