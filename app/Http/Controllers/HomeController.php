<?php

namespace App\Http\Controllers;

use App\Enums\BannerPlacement;
use App\Models\Apiary;
use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $shelf = fn (): Builder => Product::query()->active()->visibleTo($user)->forCards();

        $featured = $shelf()->featured()->orderByDesc('units_sold')->limit(8)->get();

        return view('home', [
            'heroSlides' => Banner::live()->with('media')->where('placement', BannerPlacement::HomeHero)->get(),
            'promo' => Banner::live()->with('media')->where('placement', BannerPlacement::HomePromo)->first(),
            'categories' => Category::query()->active()->ordered()->with('media')
                ->withCount(['products' => fn (Builder $products) => $products->where('is_active', true)->visibleTo($user)])
                ->get(),
            'featured' => $featured,
            'bestSellers' => $shelf()->orderByDesc('units_sold')->limit(4)->get(),
            'testimonials' => Testimonial::active()->limit(5)->get(),
            // MariaDB refuses to sort a query that only returns totals, so the scope's order is dropped.
            'apiaryStats' => Apiary::active()->reorder()
                ->selectRaw('COALESCE(SUM(hives_count), 0) as hives, COALESCE(SUM(beekeepers_count), 0) as beekeepers, COUNT(DISTINCT region) as regions')
                ->first(),
            'posts' => Route::has('blog.index') ? BlogPost::published()->limit(3)->get() : collect(),
        ]);
    }
}
