<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function show()
    {
        if (auth()->check() && auth()->user()->institute_id === tid()) {
            return redirect(t_url('dashboard'));
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:100',
            'password' => 'required|string|max:100',
        ]);
        $login = trim($data['login']);
        $candidates = User::where('institute_id', tid())
            ->where(fn ($q) => $q->where('login_id', $login)->orWhere('phone', $login))
            ->get();
        $user = $candidates->first(fn ($u) => Hash::check($data['password'], $u->password));
        if (! $user) {
            activity('Failed login', $login);
            return back()->withInput($request->only('login'))->withErrors(['login' => __('Mobile/Login ID or password is incorrect.')]);
        }
        if (! $user->is_active) {
            return back()->withInput($request->only('login'))->withErrors(['login' => __('Your login has been deactivated. Please contact the institute.')]);
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        activity('Login');
        return redirect()->intended(t_url('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect(t_url('login'));
    }
}
