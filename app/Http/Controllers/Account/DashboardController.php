<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('account.dashboard', [
            'recentOrders' => $user->orders()->withCount('items')->latest('id')->limit(3)->get(),
            'orderCount' => $user->orders()->count(),
            'wishlistCount' => $user->wishlist()->count(),
            'addressCount' => $user->addresses()->count(),
        ]);
    }
}
