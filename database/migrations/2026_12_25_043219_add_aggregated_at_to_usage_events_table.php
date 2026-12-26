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
        Schema::table('usage_events', function (Blueprint $table) {
            $table->timestamp('aggregated_at')
                ->nullable()
                ->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->dropIndex(['aggregated_at']);
            $table->dropColumn('aggregated_at');
        });
    }
};
