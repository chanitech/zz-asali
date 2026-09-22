<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.reviews', [
            'reviews' => $request->user()->reviews()->with('product.category')->latest('id')->paginate(10),
        ]);
    }
}
