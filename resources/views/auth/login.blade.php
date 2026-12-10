@extends('layouts.guest')
@section('title', __('Login'))
@section('content')
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-primary to-primary/70 text-white p-12">
        <a href="{{ t_url('') }}" class="flex items-center gap-3"><img src="{{ $institute->logoUrl() }}" class="h-14 w-14 bg-white rounded-xl p-1 object-contain" alt=""><span class="text-xl font-bold">{{ $institute->name }}</span></a>
        <div><h2 class="text-3xl font-bold leading-snug">{{ __('Smart school management, all in one place.') }}</h2><p class="mt-3 opacity-80">{{ __('Students, attendance, fees, exams, results, payroll and more.') }}</p></div>
        <div class="text-sm opacity-70">{{ $institute->address }}</div>
    </div>
    <div class="flex items-center justify-center p-6">
        <form method="POST" action="{{ t_url('login') }}" class="w-full max-w-sm space-y-4">
            @csrf
            <div class="text-center lg:hidden"><img src="{{ $institute->logoUrl() }}" class="h-16 mx-auto" alt=""><div class="font-bold mt-2">{{ $institute->name }}</div></div>
            <div><h1 class="text-2xl font-bold">{{ __('Welcome back') }}</h1><p class="text-sm text-slate-500">{{ __('Login with your mobile number or login ID') }}</p></div>
            @include('partials.flash')
            <div><label class="label">{{ __('Mobile / Login ID') }}</label><input name="login" value="{{ old('login') }}" class="input py-2.5" required autofocus autocomplete="username"></div>
            <div x-data="{s:false}"><label class="label">{{ __('Password') }}</label><div class="relative"><input :type="s ? 'text' : 'password'" name="password" class="input py-2.5 pr-10" required autocomplete="current-password"><button type="button" @click="s=!s" class="absolute right-2 top-2.5 text-slate-400"><x-icon name="eye" class="w-5 h-5"/></button></div></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded"> {{ __('Remember me') }}</label>
            <button class="btn-primary w-full py-2.5">{{ __('Login') }}</button>
            <p class="text-xs text-slate-500 text-center">{{ __('Forgot password? Please contact the institute office to reset it.') }}</p>
            <p class="text-center text-sm"><a href="{{ t_url('') }}" class="text-primary">← {{ __('Back to website') }}</a></p>
        </form>
    </div>
</div>
@endsection
