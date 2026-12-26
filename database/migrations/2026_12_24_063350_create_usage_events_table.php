<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usage_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('subscription_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('event_id', 100);

            $table->string('event_type', 100);

            $table->unsignedBigInteger('quantity');

            $table->timestamp('occurred_at');

            $table->timestamps();

            // Idempotency: prevent duplicate events per merchant
            $table->unique(
                ['merchant_id', 'event_id'],
                'usage_events_merchant_event_unique'
            );

            // Indexes for filtering and aggregation
            $table->index(
                ['subscription_id', 'occurred_at'],
                'usage_subscription_occurred_index'
            );

            $table->index(
                ['merchant_id', 'occurred_at'],
                'usage_merchant_occurred_index'
            );

            $table->index(
                ['customer_id', 'occurred_at'],
                'usage_customer_occurred_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_events');
    }
};
