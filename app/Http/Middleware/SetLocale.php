<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Locale::isAdminArea($request)) {
            $locale = 'en';
        } elseif (Locale::isSupported($query = $request->query('lang'))) {
            // Shareable ?lang= links, and the hreflang alternates search engines follow.
            $locale = $query;
            $request->session()->put('locale', $locale);
        } else {
            $locale = collect([
                $request->session()->get('locale'),
                $request->user()?->locale,
                $request->cookie(Locale::COOKIE),
            ])->first(fn ($candidate) => Locale::isSupported($candidate)) ?? Locale::default();
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
