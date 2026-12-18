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
        if ($request->session()->get('adrin_locale') !== 'fr') {
            $request->session()->put('adrin_locale', 'fr');
        }
        App::setLocale('fr');

        return $next($request);
    }
}
