<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AggregateDailyUsageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public string $date
    ) {}

    public function handle(): void
    {
        Log::info('Daily usage aggregation started', [
            'date' => $this->date,
        ]);

        $date = Carbon::parse($this->date)->toDateString();

        while (true) {

            $processedCount = DB::transaction(function () use ($date) {

                // 1. Fetch unaggregated events
                // Lock selected rows to prevent concurrent processing.

                $eventIds = DB::table('usage_events')
                    ->where('usage_date', $date)
                    ->whereNull('aggregated_at')
                    ->orderBy('id')
                    ->limit(config('usage.aggregation_chunk_size'))
                    ->lockForUpdate()
                    ->pluck('id');

                if ($eventIds->isEmpty()) {
                    return 0;
                }

                // 2. Group events and calculate total units

                $aggregatedData = DB::table('usage_events')
                    ->whereIn('id', $eventIds)
                    ->select(
                        'merchant_id',
                        'customer_id',
                        'subscription_id',
                        'usage_date'
                    )
                    ->selectRaw('SUM(quantity) AS total_units')
                    ->groupBy(
                        'merchant_id',
                        'customer_id',
                        'subscription_id',
                        'usage_date'
                    )
                    ->get();

                // 3. Prepare daily usage records

                $now = now();

                $rows = $aggregatedData->map(function ($item) use ($now) {

                    return [
                        'merchant_id' => $item->merchant_id,
                        'customer_id' => $item->customer_id,
                        'subscription_id' => $item->subscription_id,
                        'usage_date' => $item->usage_date,
                        'total_units' => $item->total_units,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                })->all();

                // 4. Insert new records or increment existing totals

                if (! empty($rows)) {

                    DB::table('daily_usages')->upsert(
                        $rows,
                        [
                            'merchant_id',
                            'customer_id',
                            'subscription_id',
                            'usage_date',
                        ],
                        [
                            'total_units' => DB::raw(
                                'total_units + VALUES(total_units)'
                            ),
                            'updated_at',
                        ]
                    );
                }

                // 5. Mark raw events as aggregated

                DB::table('usage_events')
                    ->whereIn('id', $eventIds)
                    ->whereNull('aggregated_at')
                    ->update([
                        'aggregated_at' => $now,
                    ]);

                return $eventIds->count();

            }, 3);

            // 6. Stop when no pending events remain

            if ($processedCount === 0) {
                break;
            }
        }
    }
}
