<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\RolePermission;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Menu;
use App\Support\Perm;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function institute()
    {
        return view('admin.settings.institute', ['i' => tenant()]);
    }

    public function instituteUpdate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'short_name' => 'nullable|string|max:60', 'eiin' => 'nullable|string|max:20',
            'reg_no' => 'nullable|string|max:50', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:20',
            'alt_phone' => 'nullable|string|max:20', 'website' => 'nullable|string|max:255', 'address' => 'nullable|string|max:1000',
            'post_office' => 'nullable|string|max:100', 'postal_code' => 'nullable|string|max:10', 'receipt_footer' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'student_late_after' => 'nullable|date_format:H:i', 'absent_template' => 'nullable|string|max:500', 'fine_per_day' => 'nullable|numeric|min:0',
            'smtp_host' => 'nullable|string|max:255', 'smtp_port' => 'nullable|integer', 'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:255', 'smtp_encryption' => 'nullable|in:tls,ssl,none', 'smtp_from' => 'nullable|email',
        ]);
        $inst = tenant();
        $fields = collect($data)->only(['name', 'short_name', 'eiin', 'reg_no', 'email', 'phone', 'alt_phone', 'website', 'address', 'post_office', 'postal_code', 'receipt_footer'])->all();
        if ($request->hasFile('logo')) {
            $fields['logo'] = store_upload($request->file('logo'), 'logo', 'image');
        }
        $inst->update($fields);
        $smtp = $inst->setting('smtp', []);
        $inst->putSettings([
            'attendance.absent_sms' => $request->boolean('absent_sms'),
            'attendance.student_late_after' => $data['student_late_after'] ?? '09:15',
            'attendance.absent_template' => $data['absent_template'] ?? null,
            'library.fine_per_day' => (float) ($data['fine_per_day'] ?? 0),
            'smtp' => [
                'host' => $data['smtp_host'] ?? null, 'port' => $data['smtp_port'] ?? 587, 'username' => $data['smtp_username'] ?? null,
                'password' => filled($data['smtp_password'] ?? null) ? $data['smtp_password'] : ($smtp['password'] ?? null),
                'encryption' => ($data['smtp_encryption'] ?? 'tls') === 'none' ? null : ($data['smtp_encryption'] ?? 'tls'), 'from' => $data['smtp_from'] ?? null,
            ],
        ]);
        return back()->with('success', __('Settings saved.'));
    }

    public function appearance()
    {
        return view('admin.settings.appearance', ['v' => Theme::values(), 'fonts' => Theme::FONTS, 'presets' => Theme::PRESETS]);
    }

    public function appearanceUpdate(Request $request)
    {
        $hex = 'regex:/^#[0-9a-fA-F]{6}$/';
        $data = $request->validate([
            'primary' => ['required', $hex], 'secondary' => ['required', $hex], 'sidebar' => ['required', $hex], 'sidebar_text' => ['required', $hex], 'page' => ['required', $hex],
            'font' => ['required', Rule::in(array_keys(Theme::FONTS))], 'font_size' => 'required|integer|in:13,14,15,16,17,18', 'radius' => 'required|in:none,sm,md,lg,xl',
        ]);
        tenant()->putSettings(['theme' => $data]);
        return back()->with('success', __('Font & color updated for the whole software.'));
    }

    public function roles(Request $request)
    {
        $role = in_array($request->input('role'), ['accountant', 'librarian', 'receptionist', 'teacher'], true) ? $request->role : 'teacher';
        $perms = Perm::forRole(tid(), $role);
        $groups = Menu::groups();
        return view('admin.settings.roles', compact('role', 'perms', 'groups'));
    }

    public function rolesUpdate(Request $request)
    {
        $role = $request->validate(['role' => 'required|in:accountant,librarian,receptionist,teacher'])['role'];
        $perms = [];
        foreach ((array) $request->input('perm', []) as $module => $actions) {
            if (isset(Menu::modules()[$module])) {
                $perms[$module] = array_values(array_intersect((array) $actions, Perm::ACTIONS));
                if ($perms[$module] && ! in_array('view', $perms[$module], true)) {
                    $perms[$module][] = 'view';
                }
            }
        }
        RolePermission::updateOrCreate(['role' => $role], ['permissions' => $perms]);
        Perm::flush();
        return redirect(t_url('settings/roles?role='.$role))->with('success', __('Permissions updated.'));
    }

    public function users(Request $request)
    {
        $users = User::where('institute_id', tid())
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('login_id', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')))
            ->orderBy('role')->orderBy('name')->paginate(30)->withQueryString();
        return view('admin.settings.users', compact('users'));
    }

    public function resetPassword(Request $request, $id)
    {
        $data = $request->validate(['password' => 'required|string|min:6|max:100']);
        $u = User::where('institute_id', tid())->findOrFail($id);
        abort_if($u->role === 'admin' && $request->user()->role !== 'admin', 403);
        $u->update(['password' => $data['password']]);
        activity('Password reset', $u->login_id);
        return back()->with('success', __('Password reset for :u.', ['u' => $u->name]));
    }

    public function toggleUser(Request $request, $id)
    {
        $u = User::where('institute_id', tid())->findOrFail($id);
        abort_if($u->id === $request->user()->id, 422, __('You cannot deactivate yourself.'));
        abort_if($u->role === 'admin' && $request->user()->role !== 'admin', 403);
        $u->update(['is_active' => ! $u->is_active]);
        return back()->with('success', __('Updated.'));
    }

    public function userStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'login_id' => ['required', 'string', 'max:60', Rule::unique('users', 'login_id')->where('institute_id', tid())],
            'phone' => 'nullable|string|max:20', 'password' => 'required|string|min:6', 'role' => 'required|in:admin,accountant,librarian,receptionist',
        ]);
        User::create($data + ['institute_id' => tid(), 'is_active' => true]);
        return back()->with('success', __('User created.'));
    }

    public function profile()
    {
        return view('admin.settings.profile', ['u' => auth()->user()]);
    }

    public function profileUpdate(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:20',
            'current_password' => 'nullable|required_with:password|string', 'password' => 'nullable|string|min:6|confirmed',
        ]);
        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'], $u->password)) {
                return back()->withErrors(['current_password' => __('Current password is incorrect.')]);
            }
            $u->password = $data['password'];
        }
        $u->fill(collect($data)->only(['name', 'email', 'phone'])->all())->save();
        return back()->with('success', __('Profile updated.'));
    }

    public function subscription()
    {
        $inst = tenant();
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $history = Subscription::where('institute_id', $inst->id)->with('plan')->orderByDesc('id')->get();
        $payInfo = \App\Models\PlatformSetting::get('payment_instructions', '');
        return view('admin.settings.subscription', compact('inst', 'plans', 'history', 'payInfo'));
    }

    public function renew(Request $request)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id', 'months' => 'required|integer|in:1,3,6,12', 'payment_method' => 'required|string|max:30', 'payment_ref' => 'required|string|max:100']);
        $plan = Plan::findOrFail($data['plan_id']);
        $start = tenant()->expiresAt() && ! tenant()->isExpired() ? tenant()->expiresAt()->copy()->addDay() : now();
        Subscription::create([
            'institute_id' => tid(), 'plan_id' => $plan->id, 'amount' => $plan->price * $data['months'],
            'starts_at' => $start->toDateString(), 'ends_at' => $start->copy()->addDays($plan->duration_days * $data['months'])->toDateString(),
            'payment_method' => $data['payment_method'], 'payment_ref' => $data['payment_ref'], 'status' => 'pending',
        ]);
        return back()->with('success', __('Renewal request submitted. It will be activated after verification.'));
    }
}
