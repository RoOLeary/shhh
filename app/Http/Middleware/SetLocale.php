<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('localisation.supported', []);

        $locale = $request->user()?->locale
            ?? $request->session()->get('locale')
            ?? config('localisation.default', 'ga');

        if (!array_key_exists($locale, $supported)) {
            $locale = config('localisation.default', 'ga');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
