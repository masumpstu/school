@extends('layouts.guest')
@section('title', 'Installed')
@section('content')
<div class="min-h-screen flex items-center justify-center p-6">
    <div class="card card-b max-w-lg w-full text-center space-y-3">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-3xl">✓</div>
        <h1 class="text-2xl font-bold">{{ __('Installation complete!') }}</h1>
        <div class="text-left text-sm space-y-2 bg-slate-50 rounded-lg p-4">
            <div>{{ __('Super Admin') }}: <a class="text-primary" href="{{ $url }}/superadmin/login">{{ $url }}/superadmin/login</a></div>
            <div>{{ __('Signup page') }}: <a class="text-primary" href="{{ $url }}/signup">{{ $url }}/signup</a></div>
            @if ($demo)
                <div>{{ __('Demo website') }}: <a class="text-primary" href="{{ $url }}/school/demo">{{ $url }}/school/demo</a></div>
                <div>{{ __('Demo admin') }}: <code>01700000000</code> / <code>123456</code></div>
            @endif
            <div class="text-xs text-slate-500 pt-2">{{ __('Now add the cron job in cPanel (see README).') }}</div>
        </div>
    </div>
</div>
@endsection
