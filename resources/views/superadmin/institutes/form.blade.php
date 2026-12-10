@extends('layouts.app')
@section('title', $inst ? __('Edit Institute') : __('Add Institute'))
@section('content')
<form method="POST" action="{{ $inst ? route('sa.institutes.update', $inst) : route('sa.institutes.store') }}" class="card max-w-3xl">
    @csrf @if($inst) @method('PUT') @endif
    <div class="card-h"><h3 class="font-semibold">{{ $inst ? __('Edit Institute') : __('Add Institute') }}</h3></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="label">{{ __('Institute Name') }} *</label><input name="name" value="{{ old('name', $inst?->name) }}" class="input" required></div>
        <div><label class="label">{{ __('Slug (URL)') }} *</label><input name="slug" value="{{ old('slug', $inst?->slug) }}" class="input" required pattern="[a-z0-9-]{3,40}"></div>
        <div><label class="label">{{ __('Phone') }} *</label><input name="phone" value="{{ old('phone', $inst?->phone) }}" class="input" required></div>
        <div><label class="label">{{ __('Email') }}</label><input name="email" value="{{ old('email', $inst?->email) }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">{{ __('Address') }}</label><input name="address" value="{{ old('address', $inst?->address) }}" class="input"></div>
        <div><label class="label">{{ __('Plan') }}</label><select name="plan_id" class="input"><option value="">—</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected(old('plan_id', $inst?->plan_id) == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('SMS Balance') }}</label><input type="number" name="sms_balance" value="{{ old('sms_balance', $inst?->sms_balance ?? 50) }}" class="input"></div>
        <div><label class="label">{{ __('Trial ends') }}</label><input type="date" name="trial_ends_at" value="{{ old('trial_ends_at', $inst?->trial_ends_at?->toDateString() ?? now()->addDays(14)->toDateString()) }}" class="input"></div>
        <div><label class="label">{{ __('Subscription ends') }}</label><input type="date" name="subscription_ends_at" value="{{ old('subscription_ends_at', $inst?->subscription_ends_at?->toDateString()) }}" class="input"></div>
        @if ($inst)
            <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="active" @selected($inst->status === 'active')>{{ __('Active') }}</option><option value="suspended" @selected($inst->status === 'suspended')>{{ __('Suspended') }}</option></select></div>
        @else
            <div><label class="label">{{ __('Admin Name') }} *</label><input name="admin_name" value="{{ old('admin_name') }}" class="input" required></div>
            <div><label class="label">{{ __('Admin Password') }} *</label><input name="admin_password" class="input" required minlength="6"><p class="text-xs text-slate-400">{{ __('Admin logs in with the phone number.') }}</p></div>
        @endif
    </div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
