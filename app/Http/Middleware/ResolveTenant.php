<?php

namespace App\Http\Middleware;

use App\Models\Institute;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

class ResolveTenant
{
    public function handle(Request $request, Closure $next)
    {
        $slug = $request->route('slug');
        $inst = Institute::where('slug', $slug)->first();
        abort_if(! $inst, 404, __('Institute not found'));
        app(\App\Support\Tenant::class)->set($inst);
        URL::defaults(['slug' => $inst->slug]);
        View::share('institute', $inst);
        $request->route()->forgetParameter('slug');
        if ($inst->status !== 'active') {
            return response()->view('errors.suspended', ['institute' => $inst], 403);
        }
        return $next($request);
    }
}
