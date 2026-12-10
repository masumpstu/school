<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale') ?? $request->user()?->locale ?? config('app.locale', 'bn');
        app()->setLocale(in_array($locale, ['bn', 'en'], true) ? $locale : 'bn');
        \Carbon\Carbon::setLocale(app()->getLocale());
        return $next($request);
    }
}
