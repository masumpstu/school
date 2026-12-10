<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\User;
use App\Services\TenantSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InstituteController extends Controller
{
    public function index(Request $request)
    {
        $rows = Institute::with('plan')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('slug', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')->paginate(25)->withQueryString();
        $counts = DB::table('students')->where('status', 'active')->selectRaw('institute_id, count(*) as c')->groupBy('institute_id')->pluck('c', 'institute_id');
        return view('superadmin.institutes.index', compact('rows', 'counts'));
    }

    public function create()
    {
        return view('superadmin.institutes.form', ['inst' => null, 'plans' => Plan::orderBy('price')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'slug' => ['required', 'regex:/^[a-z0-9-]{3,40}$/', 'unique:institutes,slug'],
            'phone' => 'required|string|max:20', 'email' => 'nullable|email', 'address' => 'nullable|string|max:500',
            'plan_id' => 'nullable|exists:plans,id', 'trial_ends_at' => 'nullable|date', 'subscription_ends_at' => 'nullable|date',
            'sms_balance' => 'nullable|integer|min:0', 'admin_name' => 'required|string|max:255', 'admin_password' => 'required|string|min:6',
        ]);
        DB::transaction(function () use ($data) {
            $inst = Institute::create(collect($data)->except(['admin_name', 'admin_password'])->all() + ['status' => 'active', 'short_name' => $data['name']]);
            app(\App\Support\Tenant::class)->set($inst);
            TenantSetup::bootstrap($inst);
            User::create(['institute_id' => $inst->id, 'name' => $data['admin_name'], 'login_id' => $data['phone'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'password' => $data['admin_password'], 'role' => 'admin']);
            app(\App\Support\Tenant::class)->set(null);
        });
        return redirect()->route('sa.institutes.index')->with('success', __('Institute created.'));
    }

    public function edit(Institute $institute)
    {
        return view('superadmin.institutes.form', ['inst' => $institute, 'plans' => Plan::orderBy('price')->get()]);
    }

    public function update(Request $request, Institute $institute)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'slug' => ['required', 'regex:/^[a-z0-9-]{3,40}$/', Rule::unique('institutes', 'slug')->ignore($institute->id)],
            'phone' => 'required|string|max:20', 'email' => 'nullable|email', 'address' => 'nullable|string|max:500',
            'plan_id' => 'nullable|exists:plans,id', 'trial_ends_at' => 'nullable|date', 'subscription_ends_at' => 'nullable|date',
            'sms_balance' => 'nullable|integer|min:0', 'status' => 'required|in:active,suspended',
        ]);
        $institute->update($data);
        return redirect()->route('sa.institutes.index')->with('success', __('Institute updated.'));
    }

    public function destroy(Institute $institute)
    {
        DB::transaction(function () use ($institute) {
            foreach (\App\Support\SchemaSpec::tenantTables() as $t) {
                DB::table($t)->where('institute_id', $institute->id)->delete();
            }
            DB::table('activity_logs')->where('institute_id', $institute->id)->delete();
            $institute->delete();
        });
        return back()->with('success', __('Institute and all its data deleted.'));
    }

    public function toggle(Institute $institute)
    {
        $institute->update(['status' => $institute->status === 'active' ? 'suspended' : 'active']);
        return back()->with('success', __('Status changed.'));
    }

    public function extend(Request $request, Institute $institute)
    {
        $days = (int) $request->validate(['days' => 'required|integer|min:1|max:3650'])['days'];
        $base = $institute->subscription_ends_at && $institute->subscription_ends_at->isFuture() ? $institute->subscription_ends_at : now();
        $institute->update(['subscription_ends_at' => $base->copy()->addDays($days)->toDateString()]);
        return back()->with('success', __('Subscription extended.'));
    }

    /** Support: open the institute's admin panel as its admin. */
    public function loginAs(Institute $institute)
    {
        $admin = User::where('institute_id', $institute->id)->where('role', 'admin')->first();
        abort_if(! $admin, 404);
        Auth::login($admin);
        return redirect(url('/school/'.$institute->slug.'/dashboard'));
    }
}
