@extends('layouts.guest')
@section('title', config('app.name'))
@section('content')
@php $title = \App\Models\PlatformSetting::get('landing_title') ?: __('Complete School Management Software'); $sub = \App\Models\PlatformSetting::get('landing_subtitle') ?: __('Admission, attendance with biometric device, fees, exams & results, payroll, SMS and a ready website — for schools, colleges & madrasas in Bangladesh.'); @endphp
<header class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
    <a href="{{ url('/') }}" class="flex items-center gap-2"><img src="{{ asset('images/logo.svg') }}" class="h-10" alt=""><b class="text-lg">{{ config('app.name') }}</b></a>
    <div class="flex items-center gap-2 mr-28"><a href="#pricing" class="btn-light btn-sm hidden sm:inline-flex">{{ __('Pricing') }}</a><a href="{{ route('signup') }}" class="btn-primary btn-sm">{{ __('Start Free Trial') }}</a></div>
</header>
<section class="max-w-7xl mx-auto px-4 py-16 grid lg:grid-cols-2 gap-10 items-center">
    <div>
        <span class="badge-blue">{{ __('Multi-institute SaaS') }} · {{ $count }}+ {{ __('institutes') }}</span>
        <h1 class="text-4xl md:text-5xl font-bold mt-4 leading-tight">{{ $title }}</h1>
        <p class="mt-4 text-lg text-slate-600">{{ $sub }}</p>
        <div class="mt-6 flex gap-3 flex-wrap"><a href="{{ route('signup') }}" class="btn-primary px-6 py-3 text-base">{{ __('Start Free Trial') }}</a><a href="{{ url('/school/demo') }}" class="btn-light px-6 py-3 text-base">{{ __('View Demo School') }}</a></div>
    </div>
    <div class="grid grid-cols-2 gap-3">
        @foreach ([['users', __('Student & Admission')], ['check', __('Attendance + ZKTeco')], ['cash', __('Fees & Accounting')], ['chart', __('Exam, Result & GPA')], ['wallet', __('HR & Payroll')], ['chat', __('Bulk SMS & Email')], ['id', __('ID Card & Certificate')], ['globe', __('School Website')]] as [$i, $l])
            <div class="card p-4 flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center"><x-icon :name="$i"/></div><span class="font-medium text-sm">{{ $l }}</span></div>
        @endforeach
    </div>
</section>
<section id="pricing" class="bg-white py-16"><div class="max-w-6xl mx-auto px-4">
    <h2 class="text-3xl font-bold text-center">{{ __('Simple pricing') }}</h2>
    <div class="grid md:grid-cols-3 gap-5 mt-8">
        @foreach ($plans as $p)
            <div class="card p-6 {{ $loop->index === 1 ? 'ring-2 ring-primary' : '' }}"><div class="font-semibold text-lg">{{ $p->name }}</div><div class="text-3xl font-bold mt-2">{{ money($p->price) }}<span class="text-sm font-normal text-slate-500">/{{ $p->duration_days }} {{ __('days') }}</span></div>
                <ul class="mt-4 space-y-1 text-sm text-slate-600"><li>✓ {{ $p->max_students ? __('Up to :n students', ['n' => $p->max_students]) : __('Unlimited students') }}</li><li>✓ {{ __(':n branches', ['n' => $p->max_branches ?: '∞']) }}</li>@if($p->sms_bonus)<li>✓ {{ $p->sms_bonus }} {{ __('bonus SMS') }}</li>@endif @foreach (array_filter(explode("\n", (string) $p->features)) as $f)<li>✓ {{ $f }}</li>@endforeach</ul>
                <a href="{{ route('signup', ['plan' => $p->id]) }}" class="btn-primary w-full mt-5">{{ __('Start Free Trial') }}</a></div>
        @endforeach
    </div>
</div></section>
<footer class="text-center text-sm text-slate-500 py-8">© {{ date('Y') }} {{ config('app.name') }} · <a href="{{ url('/superadmin/login') }}">{{ __('Super Admin') }}</a></footer>
@endsection
