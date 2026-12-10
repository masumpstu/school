<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\SmsRecharge;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function subscriptions()
    {
        $rows = Subscription::with('institute', 'plan')->orderByRaw("status = 'pending' desc")->orderByDesc('id')->paginate(30);
        return view('superadmin.subscriptions', compact('rows'));
    }

    public function subscriptionStatus(Subscription $subscription, string $status)
    {
        abort_unless(in_array($status, ['approved', 'rejected'], true), 404);
        DB::transaction(function () use ($subscription, $status) {
            if ($subscription->status === 'pending' && $status === 'approved') {
                $inst = Institute::find($subscription->institute_id);
                $inst->update(['plan_id' => $subscription->plan_id, 'subscription_ends_at' => $subscription->ends_at->toDateString()]);
                if ($subscription->plan?->sms_bonus) {
                    $inst->increment('sms_balance', $subscription->plan->sms_bonus);
                }
            }
            $subscription->update(['status' => $status]);
        });
        return back()->with('success', __('Updated.'));
    }

    public function recharges()
    {
        $rows = SmsRecharge::with('institute', 'package')->orderByRaw("status = 'pending' desc")->orderByDesc('id')->paginate(30);
        return view('superadmin.recharges', compact('rows'));
    }

    public function rechargeStatus(SmsRecharge $recharge, string $status)
    {
        abort_unless(in_array($status, ['approved', 'rejected'], true), 404);
        DB::transaction(function () use ($recharge, $status) {
            if ($recharge->status === 'pending' && $status === 'approved') {
                Institute::whereKey($recharge->institute_id)->increment('sms_balance', $recharge->credits);
                $recharge->approved_at = now();
            }
            $recharge->status = $status;
            $recharge->save();
        });
        return back()->with('success', __('Updated.'));
    }
}
