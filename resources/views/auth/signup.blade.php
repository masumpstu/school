@extends('layouts.guest')
@section('title', __('Create your institute'))
@section('content')
<div class="min-h-screen flex items-center justify-center p-6">
    <form method="POST" action="{{ route('signup.store') }}" class="card w-full max-w-2xl" x-data="{ name: @js(old('institute_name', '')), slug: @js(old('slug', '')), touched: false,
          mk(v){ return v.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,40) } }">
        @csrf
        <div class="card-h"><a href="{{ url('/') }}" class="flex items-center gap-2"><img src="{{ asset('images/logo.svg') }}" class="h-9" alt=""><b>{{ config('app.name') }}</b></a><span class="badge-green">{{ __('Free trial') }}</span></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2"><h1 class="text-xl font-bold">{{ __('Create your institute account') }}</h1><p class="text-sm text-slate-500">{{ __('No credit card needed. Your website & panel will be ready instantly.') }}</p></div>
            @if ($errors->any())<div class="md:col-span-2">@include('partials.flash')</div>@endif
            <div class="md:col-span-2"><label class="label">{{ __('Institute Name') }} *</label><input name="institute_name" x-model="name" @input="if(!touched) slug = mk(name)" class="input" required></div>
            <div class="md:col-span-2"><label class="label">{{ __('Website address') }} *</label>
                <div class="flex items-center rounded-md border border-slate-300 overflow-hidden"><span class="bg-slate-50 px-2 text-xs text-slate-500 whitespace-nowrap">{{ url('/school') }}/</span><input name="slug" x-model="slug" @input="touched=true" class="flex-1 border-0 focus:ring-0 text-sm" required pattern="[a-z0-9-]{3,40}"></div></div>
            <div><label class="label">{{ __('Admin Name') }} *</label><input name="admin_name" value="{{ old('admin_name') }}" class="input" required></div>
            <div><label class="label">{{ __('Mobile (login)') }} *</label><input name="phone" value="{{ old('phone') }}" class="input" required placeholder="01XXXXXXXXX"></div>
            <div><label class="label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email') }}" class="input"></div>
            <div><label class="label">{{ __('Plan') }}</label><select name="plan_id" class="input">@foreach ($plans as $p)<option value="{{ $p->id }}" @selected(old('plan_id', request('plan')) == $p->id)>{{ $p->name }} — {{ money($p->price) }}</option>@endforeach</select></div>
            <div class="md:col-span-2"><label class="label">{{ __('Address') }}</label><input name="address" value="{{ old('address') }}" class="input"></div>
            <div><label class="label">{{ __('Password') }} *</label><input type="password" name="password" class="input" required minlength="6"></div>
            <div><label class="label">{{ __('Confirm Password') }} *</label><input type="password" name="password_confirmation" class="input" required></div>
        </div>
        <div class="px-4 py-3 border-t flex items-center justify-between"><a href="{{ url('/') }}" class="text-sm text-slate-500">← {{ __('Back') }}</a><button class="btn-primary px-6">{{ __('Create Institute') }}</button></div>
    </form>
</div>
@endsection
