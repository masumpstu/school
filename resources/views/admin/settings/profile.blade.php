@extends('layouts.app')
@section('title', __('My Profile'))
@section('content')
<form method="POST" action="{{ t_url('profile') }}" class="card max-w-2xl">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('My Profile') }}</h3><span class="badge-blue">{{ __(ucfirst($u->role)) }} · {{ $u->login_id }}</span></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="label">{{ __('Name') }}</label><input name="name" value="{{ old('name', $u->name) }}" class="input" required></div>
        <div><label class="label">{{ __('Mobile') }}</label><input name="phone" value="{{ old('phone', $u->phone) }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">{{ __('Email') }}</label><input name="email" value="{{ old('email', $u->email) }}" class="input"></div>
        <div class="md:col-span-2 border-t pt-3 font-semibold text-sm">{{ __('Change Password') }}</div>
        <div><label class="label">{{ __('Current Password') }}</label><input type="password" name="current_password" class="input"></div>
        <div></div>
        <div><label class="label">{{ __('New Password') }}</label><input type="password" name="password" class="input"></div>
        <div><label class="label">{{ __('Confirm Password') }}</label><input type="password" name="password_confirmation" class="input"></div>
    </div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
