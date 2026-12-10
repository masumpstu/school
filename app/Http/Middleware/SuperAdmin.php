<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isSuperAdmin()) {
            return redirect('/superadmin/login');
        }
        return $next($request);
    }
}
