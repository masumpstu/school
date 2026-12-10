@extends('layouts.guest')
@section('title', __('Certificate Verification'))
@section('content')
<div class="min-h-screen flex items-center justify-center p-4">
    <div class="card card-b max-w-md w-full text-center">
        @if ($cert && $inst)
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-3xl">✓</div>
            <h1 class="text-xl font-bold mt-3">{{ __('Verified Certificate') }}</h1>
            <p class="text-slate-500 text-sm">{{ __('This certificate was issued by') }} <b>{{ $inst->name }}</b></p>
            <dl class="mt-4 text-sm text-left space-y-1">
                <div class="flex justify-between border-b py-1"><dt>{{ __('Serial') }}</dt><dd class="font-mono">{{ $cert->serial }}</dd></div>
                <div class="flex justify-between border-b py-1"><dt>{{ __('Name') }}</dt><dd class="font-semibold">{{ $holder?->name }}</dd></div>
                <div class="flex justify-between border-b py-1"><dt>{{ __('ID') }}</dt><dd>{{ $holder?->sid ?? $holder?->emp_id }}</dd></div>
                <div class="flex justify-between border-b py-1"><dt>{{ __('Issue Date') }}</dt><dd>{{ fmt_date($cert->issued_at) }}</dd></div>
            </dl>
        @else
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto text-3xl">✗</div>
            <h1 class="text-xl font-bold mt-3">{{ __('Certificate not found') }}</h1>
            <p class="text-slate-500 text-sm">{{ __('This verification code is not valid.') }}</p>
        @endif
    </div>
</div>
@endsection
