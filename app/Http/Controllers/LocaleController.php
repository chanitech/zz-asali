<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    /** Switch the storefront language and remember it (session, cookie, and the account if signed in). */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(Locale::isSupported($locale), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->saveQuietly();

        // Back to the same page, minus any ?lang= that would override the choice.
        $previous = url()->previous();
        $home = url('/');
        $target = $previous === $home || str_starts_with($previous, $home.'/') || str_starts_with($previous, $home.'?')
            ? preg_replace('/([?&])lang=[a-z]{2}(&|$)/', '$1', $previous)
            : url('/');

        return redirect(rtrim((string) $target, '?&'))
            ->withCookie(Cookie::make(Locale::COOKIE, $locale, 60 * 24 * 365));
    }
}
