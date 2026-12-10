<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckInstalled
{
    public static function installed(): bool
    {
        return env('APP_INSTALLED') || file_exists(storage_path('installed'));
    }

    public function handle(Request $request, Closure $next)
    {
        $isInstallRoute = $request->is('install') || $request->is('install/*');
        if (! static::installed() && ! $isInstallRoute) {
            return redirect('/install');
        }
        if (static::installed() && $isInstallRoute) {
            abort(404);
        }
        return $next($request);
    }
}
