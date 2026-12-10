<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\TenantSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SignupController extends Controller
{
    public function create()
    {
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        return view('auth.signup', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institute_name' => 'required|string|max:255',
            'slug' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[a-z0-9-]+$/', 'unique:institutes,slug', 'not_in:admin,superadmin,install,api,www,signup,login'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'admin_name' => 'required|string|max:255',
            'password' => 'required|string|min:6|confirmed',
            'plan_id' => 'nullable|exists:plans,id',
        ], ['slug.regex' => __('Only small English letters, numbers and dash are allowed.')]);

        $trialDays = (int) PlatformSetting::get('trial_days', 14);
        $inst = DB::transaction(function () use ($data, $trialDays) {
            $inst = Institute::create([
                'name' => $data['institute_name'],
                'short_name' => Str::limit($data['institute_name'], 30, ''),
                'slug' => $data['slug'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'plan_id' => $data['plan_id'] ?? Plan::where('is_active', true)->orderBy('price')->value('id'),
                'trial_ends_at' => now()->addDays($trialDays)->toDateString(),
                'status' => 'active',
                'sms_balance' => (int) PlatformSetting::get('trial_sms', 50),
            ]);
            app(\App\Support\Tenant::class)->set($inst);
            TenantSetup::bootstrap($inst);
            User::create([
                'institute_id' => $inst->id, 'name' => $data['admin_name'], 'login_id' => $data['phone'],
                'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'password' => $data['password'], 'role' => 'admin',
            ]);
            return $inst;
        });

        $user = User::where('institute_id', $inst->id)->where('role', 'admin')->first();
        Auth::login($user);
        $request->session()->regenerate();
        return redirect(url('/school/'.$inst->slug.'/dashboard'))->with('success', __('Welcome! Your institute is ready. Free trial for :d days.', ['d' => $trialDays]));
    }
}
