<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantAuth
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $inst = tenant();
        if (! $user || $user->institute_id !== $inst?->id) {
            if ($user && ! $user->isSuperAdmin()) {
                Auth::logout();
            }
            return redirect()->guest(url('/school/'.$inst->slug.'/login'));
        }
        if (! $user->is_active) {
            Auth::logout();
            return redirect(url('/school/'.$inst->slug.'/login'))->withErrors(['login' => __('Your login has been deactivated. Please contact the institute.')]);
        }
        $allowedWhenExpired = $request->is('school/*/subscription*') || $request->is('school/*/logout') || $request->is('school/*/sms/balance*');
        if ($inst->isExpired() && ! $allowedWhenExpired) {
            if ($user->role === 'admin') {
                return redirect(t_url('subscription'))->with('error', __('Your subscription has expired. Please renew to continue.'));
            }
            abort(403, __('Subscription expired. Please contact the institute admin.'));
        }
        return $next($request);
    }
}
