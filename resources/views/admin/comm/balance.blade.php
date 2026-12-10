@extends('layouts.app')
@section('title', __('SMS Balance & Recharge'))
@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
    <div class="stat"><div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center"><x-icon name="chat"/></div><div><div class="text-xs text-slate-500">{{ __('Current SMS Balance') }}</div><div class="text-2xl font-bold">{{ number_format(tenant()->sms_balance) }}</div></div></div>
    <div class="stat"><div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center"><x-icon name="check"/></div><div><div class="text-xs text-slate-500">{{ __('Used this month') }}</div><div class="text-2xl font-bold">{{ number_format($used) }}</div></div></div>
    <div class="stat"><div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center"><x-icon name="bell"/></div><div><div class="text-xs text-slate-500">{{ __('Pending Requests') }}</div><div class="text-2xl font-bold">{{ $recharges->where('status', 'pending')->count() }}</div></div></div>
</div>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <form method="POST" action="{{ t_url('sms/balance') }}" class="card xl:col-span-1">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Recharge SMS') }}</h3></div>
        <div class="card-b space-y-3">
            <div class="space-y-2">
                @foreach ($packages as $p)
                    <label class="flex items-center justify-between rounded-lg border p-3 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary/5">
                        <span class="flex items-center gap-2"><input type="radio" name="sms_package_id" value="{{ $p->id }}" class="text-primary" @checked($loop->first)> <b>{{ $p->name }}</b></span>
                        <span class="text-sm">{{ number_format($p->credits) }} SMS · <b>{{ money($p->price) }}</b></span>
                    </label>
                @endforeach
            </div>
            <div class="rounded bg-slate-50 p-2 text-xs text-slate-600 whitespace-pre-line">{{ $payInfo }}</div>
            <div><label class="label">{{ __('Payment Method') }}</label><select name="payment_method" class="input"><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="rocket">Rocket</option><option value="bank">{{ __('Bank') }}</option></select></div>
            <div><label class="label">{{ __('Payment Reference / Trx ID') }} *</label><input name="payment_ref" class="input" required></div>
            <button class="btn-primary w-full">{{ __('Submit Request') }}</button>
        </div>
    </form>
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Recharge History') }}</h3></div>
        <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Package') }}</th><th>{{ __('Credits') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Payment Reference') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse ($recharges as $r)<tr><td>{{ fmt_date($r->created_at) }}</td><td>{{ $r->package?->name }}</td><td>{{ number_format($r->credits) }}</td><td>{{ money($r->amount) }}</td><td class="text-xs">{{ strtoupper($r->payment_method) }} · {{ $r->payment_ref }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $r->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="6" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
    </div>
</div>
@endsection
