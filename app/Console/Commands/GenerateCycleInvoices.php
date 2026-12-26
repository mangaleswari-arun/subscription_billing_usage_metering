<?php

namespace App\Console\Commands;

use App\Jobs\GenerateSubscriptionInvoice;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class GenerateCycleInvoices extends Command
{
    protected $signature = 'invoices:generate';

    protected $description = 'Queue invoices for completed subscription billing cycles';

    public function handle(): int
    {
        $dispatched = 0;

        Subscription::query()
            ->whereIn('status', ['active', 'cancelled'])
            ->whereDate('billing_end', '<', today()->toDateString())
            ->whereDoesntHave('invoices', function (Builder $query): void {
                $query->whereColumn('invoices.billing_start', 'subscriptions.billing_start');
            })
            ->select(['id', 'merchant_id'])
            ->chunkById(100, function ($subscriptions) use (&$dispatched): void {
                foreach ($subscriptions as $subscription) {
                    GenerateSubscriptionInvoice::dispatch(
                        (int) $subscription->merchant_id,
                        (int) $subscription->id,
                    );
                    $dispatched++;
                }
            });

        $this->info("Dispatched {$dispatched} invoice job(s).");

        return self::SUCCESS;
    }
}
