@extends('layouts.guest')
@section('title', 'Installer')
@section('content')
@php $ok = !in_array(false, $checks, true); @endphp
<div class="min-h-screen flex items-center justify-center p-6">
<div class="w-full max-w-3xl space-y-4">
    <div class="text-center"><img src="{{ asset('images/logo.svg') }}" class="h-14 mx-auto" alt=""><h1 class="text-2xl font-bold mt-2">{{ config('app.name') }} — {{ __('Web Installer') }}</h1></div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">1. {{ __('Server Requirements') }}</h3><span class="{{ $ok ? 'badge-green' : 'badge-red' }}">{{ $ok ? __('OK') : __('Fix required') }}</span></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-1 text-sm">@foreach ($checks as $k => $v)<div class="flex justify-between border-b border-dashed py-1"><span>{{ $k }}</span><span class="{{ $v ? 'text-emerald-600' : 'text-red-600 font-bold' }}">{{ $v ? '✓' : '✗' }}</span></div>@endforeach</div></div>
    <form method="POST" action="{{ url('/install') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">2. {{ __('Database & Super Admin') }}</h3></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
            @include('partials.flash')
            <div class="md:col-span-2"><label class="label">{{ __('Site URL') }}</label><input name="app_url" value="{{ old('app_url', $url) }}" class="input" required></div>
            <div><label class="label">{{ __('Database Host') }}</label><input name="db_host" value="{{ old('db_host', 'localhost') }}" class="input" required></div>
            <div><label class="label">{{ __('Port') }}</label><input name="db_port" value="{{ old('db_port', 3306) }}" class="input" required></div>
            <div><label class="label">{{ __('Database Name') }}</label><input name="db_database" value="{{ old('db_database') }}" class="input" required></div>
            <div><label class="label">{{ __('Database Username') }}</label><input name="db_username" value="{{ old('db_username') }}" class="input" required></div>
            <div class="md:col-span-2"><label class="label">{{ __('Database Password') }}</label><input type="password" name="db_password" class="input"></div>
            <div class="md:col-span-2 border-t pt-3 font-semibold">{{ __('Super Admin account') }}</div>
            <div><label class="label">{{ __('Name') }}</label><input name="admin_name" value="{{ old('admin_name', 'Super Admin') }}" class="input" required></div>
            <div><label class="label">{{ __('Email (login)') }}</label><input type="email" name="admin_email" value="{{ old('admin_email') }}" class="input" required></div>
            <div><label class="label">{{ __('Mobile') }}</label><input name="admin_phone" value="{{ old('admin_phone') }}" class="input"></div>
            <div></div>
            <div><label class="label">{{ __('Password') }}</label><input type="password" name="admin_password" class="input" required minlength="6"></div>
            <div><label class="label">{{ __('Confirm Password') }}</label><input type="password" name="admin_password_confirmation" class="input" required></div>
            <label class="md:col-span-2 flex items-center gap-2"><input type="checkbox" name="demo" value="1" class="rounded" checked> {{ __('Install demo school (75 students, 20 employees, fees, exams, events) at /school/demo') }}</label>
        </div>
        <div class="px-4 py-3 border-t text-right"><button class="btn-primary px-8" @disabled(!$ok)>{{ __('Install Now') }}</button></div>
    </form>
</div>
</div>
@endsection
