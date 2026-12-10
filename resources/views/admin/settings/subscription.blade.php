@extends('layouts.app')
@section('title', __('Subscription'))
@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Current Plan') }}</div><div class="text-xl font-bold">{{ $inst->plan?->name ?? __('Trial') }}</div></div></div>
    <div class="stat"><div><div class="text-xs text-slate-500">{{ $inst->onTrial() ? __('Trial ends') : __('Valid until') }}</div><div class="text-xl font-bold {{ $inst->isExpired() ? 'text-red-600' : '' }}">{{ fmt_date($inst->expiresAt()) ?: __('Unlimited') }}</div></div></div>
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Status') }}</div><div class="text-xl font-bold">{{ $inst->isExpired() ? __('Expired') : __('Active') }}</div></div></div>
</div>
@if (auth()->user()->isAdmin())
<form method="POST" action="{{ t_url('subscription') }}" class="card mb-4">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('Renew / Upgrade') }}</h3></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($plans as $p)
            <label class="cursor-pointer"><input type="radio" name="plan_id" value="{{ $p->id }}" class="peer sr-only" @checked($inst->plan_id === $p->id)>
                <div class="rounded-xl border-2 peer-checked:border-primary p-4 h-full"><div class="font-bold text-lg">{{ $p->name }}</div><div class="text-2xl font-bold text-primary">{{ money($p->price) }}<span class="text-sm text-slate-500">/{{ $p->duration_days }} {{ __('days') }}</span></div>
                    <ul class="text-sm text-slate-600 mt-2 space-y-0.5"><li>✓ {{ $p->max_students ? __('Up to :n students', ['n' => $p->max_students]) : __('Unlimited students') }}</li><li>✓ {{ __(':n branches', ['n' => $p->max_branches ?: '∞']) }}</li>@if($p->sms_bonus)<li>✓ {{ $p->sms_bonus }} {{ __('bonus SMS') }}</li>@endif @foreach (array_filter(explode("\n", (string) $p->features)) as $f)<li>✓ {{ $f }}</li>@endforeach</ul></div></label>
        @endforeach
    </div>
    <div class="card-b border-t grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
        <div><label class="label">{{ __('Duration') }}</label><select name="months" class="input">@foreach ([1, 3, 6, 12] as $m)<option value="{{ $m }}">{{ $m }} {{ __('month(s)') }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Payment Method') }}</label><select name="payment_method" class="input"><option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="rocket">Rocket</option><option value="bank">{{ __('Bank') }}</option></select></div>
        <div><label class="label">{{ __('Transaction ID') }}</label><input name="payment_ref" class="input" required></div>
        <button class="btn-primary">{{ __('Submit') }}</button>
        @if ($payInfo)<div class="md:col-span-4 text-xs text-slate-600 bg-slate-50 rounded p-2 whitespace-pre-line">{{ $payInfo }}</div>@endif
    </div>
</form>
@endif
<div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('History') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Period') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Payment Reference') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>@forelse ($history as $h)<tr><td>{{ $h->plan?->name }}</td><td>{{ fmt_date($h->starts_at) }} - {{ fmt_date($h->ends_at) }}</td><td>{{ money($h->amount) }}</td><td class="text-xs">{{ $h->payment_method }} · {{ $h->payment_ref }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $h->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="5" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
</div>
@endsection
