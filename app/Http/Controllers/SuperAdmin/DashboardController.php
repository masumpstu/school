<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\SmsRecharge;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'institutes' => Institute::count(),
            'active' => Institute::where('status', 'active')->count(),
            'trial' => Institute::whereNull('subscription_ends_at')->whereDate('trial_ends_at', '>=', now())->count(),
            'students' => DB::table('students')->where('status', 'active')->count(),
            'revenue' => (float) Subscription::where('status', 'approved')->whereYear('created_at', now()->year)->sum('amount') + (float) SmsRecharge::where('status', 'approved')->whereYear('created_at', now()->year)->sum('amount'),
            'pending' => Subscription::where('status', 'pending')->count() + SmsRecharge::where('status', 'pending')->count(),
        ];
        $latest = Institute::with('plan')->orderByDesc('id')->limit(10)->get();
        $expiring = Institute::where('status', 'active')->get()->filter(fn ($i) => $i->expiresAt() && $i->expiresAt()->between(now(), now()->addDays(10)));
        return view('superadmin.dashboard', compact('stats', 'latest', 'expiring'));
    }
}
