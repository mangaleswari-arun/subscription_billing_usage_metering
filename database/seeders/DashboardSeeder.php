<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DailyUsage;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Seeder;

class DashboardSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::create([
            'name' => 'Acme Corp',
            'email' => 'admin@acme.com',
            'status' => 'active',
        ]);

        $plan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price' => 2000,
            'billing_cycle' => 'monthly',
            'included_units' => 250000,
            'overage_rate' => 0.50,
        ]);

        $customers = [
            ['name' => 'Beta Retail Pvt Ltd', 'usage' => 38200],
            ['name' => 'Craft Foods Co.', 'usage' => 31050],
            ['name' => 'Delta Mart', 'usage' => 27900],
            ['name' => 'Nova Traders', 'usage' => 18000],
            ['name' => 'QuickMart', 'usage' => 15000],
        ];

        foreach ($customers as $item) {

            $customer = Customer::create([
                'merchant_id' => $merchant->id,
                'name' => $item['name'],
                'email' => strtolower(
                    str_replace(' ', '', $item['name'])
                ).'@example.com',
                'status' => 'active',
            ]);

            $subscription = Subscription::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'start_date' => now()->startOfMonth(),
                'billing_start' => now()->startOfMonth(),
                'billing_end' => now()->endOfMonth(),
                'status' => 'active',
            ]);

            // Add today's usage as sample data
            DailyUsage::create([
                'merchant_id' => $merchant->id,
                'customer_id' => $customer->id,
                'subscription_id' => $subscription->id,
                'usage_date' => today(),
                'total_units' => $item['usage'],
            ]);
        }
    }
}
