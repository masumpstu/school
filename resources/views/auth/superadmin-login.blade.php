@extends('layouts.guest')
@section('title', __('Super Admin Login'))
@section('content')
<div class="min-h-screen flex items-center justify-center p-6">
    <form method="POST" action="{{ url('/superadmin/login') }}" class="card card-b w-full max-w-sm space-y-4">
        @csrf
        <div class="text-center"><img src="{{ asset('images/logo.svg') }}" class="h-14 mx-auto" alt=""><h1 class="text-xl font-bold mt-2">{{ config('app.name') }}</h1><p class="text-sm text-slate-500">{{ __('Super Admin Login') }}</p></div>
        @include('partials.flash')
        <div><label class="label">{{ __('Email / Mobile') }}</label><input name="login" value="{{ old('login') }}" class="input" required autofocus></div>
        <div><label class="label">{{ __('Password') }}</label><input type="password" name="password" class="input" required></div>
        <button class="btn-primary w-full">{{ __('Login') }}</button>
    </form>
</div>
@endsection
