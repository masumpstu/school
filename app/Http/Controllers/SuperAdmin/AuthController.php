<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function show()
    {
        if (auth()->user()?->isSuperAdmin()) {
            return redirect()->route('sa.dashboard');
        }
        return view('auth.superadmin-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string', 'password' => 'required|string']);
        $user = User::whereNull('institute_id')->where('role', 'superadmin')
            ->where(fn ($q) => $q->where('login_id', $data['login'])->orWhere('email', $data['login'])->orWhere('phone', $data['login']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()->withInput()->withErrors(['login' => __('Invalid credentials.')]);
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        return redirect()->route('sa.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('sa.login');
    }
}
