<?php

namespace App\Http\Middleware;

use App\Support\Perm;
use App\Support\Resources;
use Closure;
use Illuminate\Http\Request;

/** Usage: ->middleware('perm:module,action'). Module "resource" = the {resource} route parameter. */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string $module, ?string $action = null)
    {
        if ($module === 'resource') {
            $def = Resources::get((string) $request->route('resource'));
            abort_if(! $def, 404);
            $module = $def['perm'];
        }
        $action ??= match (true) {
            $request->isMethod('get') => 'view',
            $request->isMethod('delete') => 'delete',
            $request->isMethod('put'), $request->isMethod('patch') => 'edit',
            default => 'create',
        };
        abort_unless(Perm::allows($request->user(), $module, $action), 403, __('You do not have permission for this action.'));
        return $next($request);
    }
}
