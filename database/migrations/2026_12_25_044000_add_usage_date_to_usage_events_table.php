<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->date('usage_date')->nullable()->index();
        });

        DB::table('usage_events')
            ->whereNull('usage_date')
            ->update(['usage_date' => DB::raw('DATE(occurred_at)')]);
    }

    public function down(): void
    {
        Schema::table('usage_events', function (Blueprint $table) {
            $table->dropIndex(['usage_date']);
            $table->dropColumn('usage_date');
        });
    }
};
