<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;

class MerchantDashboardController extends Controller
{
    public function show(Merchant $merchant, DashboardService $dashboardService): View
    {
        return view('merchant.dashboard', [
            'merchant' => $merchant,
            'dashboard' => $dashboardService->forMerchant($merchant),
        ]);
    }
}
