<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('merchant_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
        });

        DB::table('merchants')
            ->select('id', 'email')
            ->orderBy('id')
            ->chunk(500, function ($merchants): void {
                foreach ($merchants as $merchant) {
                    DB::table('users')
                        ->where('email', $merchant->email)
                        ->whereNull('merchant_id')
                        ->update(['merchant_id' => $merchant->id]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_id');
        });
    }
};
