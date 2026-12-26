<?php

namespace App\Console\Commands;

use App\Jobs\AggregateDailyUsageJob;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AggregateDailyUsage extends Command
{
    protected $signature = 'usage:aggregate {date?}';

    protected $description = 'Aggregate daily customer usage';

    public function handle(): int
    {
        $date = $this->argument('date')
            ?? Carbon::yesterday()->toDateString();

        if (! Carbon::hasFormat($date, 'Y-m-d')) {
            $this->error('Invalid date. Expected format: YYYY-MM-DD');

            return self::FAILURE;
        }

        AggregateDailyUsageJob::dispatch($date);

        $this->info("Aggregation job dispatched for {$date}");

        return self::SUCCESS;
    }
}
