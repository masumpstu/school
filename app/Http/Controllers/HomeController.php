<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\IssuedCertificate;
use App\Models\Plan;

class HomeController extends Controller
{
    public function index()
    {
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $count = Institute::count();
        return view('home', compact('plans', 'count'));
    }

    /** Public QR verification for certificates / ID cards. */
    public function verify(string $code)
    {
        $cert = IssuedCertificate::withoutGlobalScopes()->where('code', $code)->first();
        $inst = $cert ? Institute::find($cert->institute_id) : null;
        $holder = null;
        if ($cert && $inst) {
            app(\App\Support\Tenant::class)->set($inst);
            $holder = $cert->holder_type === 'student' ? \App\Models\Student::find($cert->holder_id) : \App\Models\Employee::find($cert->holder_id);
        }
        return view('verify', compact('cert', 'inst', 'holder'));
    }
}
