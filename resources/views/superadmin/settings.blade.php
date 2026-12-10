@extends('layouts.app')
@section('title', __('Platform Settings'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
<form method="POST" action="{{ route('sa.settings') }}" class="card xl:col-span-2">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('General') }}</h3></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="label">{{ __('Free trial days') }}</label><input type="number" name="trial_days" value="{{ $s['trial_days'] ?? 14 }}" class="input"></div>
        <div><label class="label">{{ __('Free SMS on signup') }}</label><input type="number" name="trial_sms" value="{{ $s['trial_sms'] ?? 50 }}" class="input"></div>
        <div><label class="label">{{ __('Landing page title') }}</label><input name="landing_title" value="{{ $s['landing_title'] ?? '' }}" class="input"></div>
        <div><label class="label">{{ __('Support phone') }}</label><input name="support_phone" value="{{ $s['support_phone'] ?? '' }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">{{ __('Landing page subtitle') }}</label><input name="landing_subtitle" value="{{ $s['landing_subtitle'] ?? '' }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">{{ __('Payment instructions (shown to institutes)') }}</label><textarea name="payment_instructions" rows="3" class="input">{{ $s['payment_instructions'] ?? '' }}</textarea></div>
    </div>
    <div class="card-h border-t"><h3 class="font-semibold">{{ __('SMS Gateway (generic HTTP API)') }}</h3></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2"><label class="label">{{ __('API URL') }}</label><input name="sms_url" value="{{ $s['sms_url'] ?? '' }}" class="input" placeholder="http://bulksmsbd.net/api/smsapi"></div>
        <div><label class="label">{{ __('Method') }}</label><select name="sms_method" class="input"><option value="POST" @selected(($s['sms_method'] ?? 'POST') === 'POST')>POST</option><option value="GET" @selected(($s['sms_method'] ?? '') === 'GET')>GET</option></select></div>
        <div><label class="label">{{ __('Success keyword in response (optional)') }}</label><input name="sms_success" value="{{ $s['sms_success'] ?? '' }}" class="input" placeholder="202"></div>
        <div class="md:col-span-2"><label class="label">{{ __('Fixed parameters (query string)') }}</label><input name="sms_params" value="{{ $s['sms_params'] ?? '' }}" class="input font-mono text-xs" placeholder="api_key=XXXX&senderid=8809XXXXXXX&type=text"></div>
        <div><label class="label">{{ __('Number parameter name') }}</label><input name="sms_number_param" value="{{ $s['sms_number_param'] ?? 'number' }}" class="input"></div>
        <div><label class="label">{{ __('Message parameter name') }}</label><input name="sms_message_param" value="{{ $s['sms_message_param'] ?? 'message' }}" class="input"></div>
        <p class="md:col-span-2 text-xs text-slate-500">{{ __('Example BulkSMSBD: URL http://bulksmsbd.net/api/smsapi, params api_key=..&senderid=..&type=text, number param "number", message param "message", success keyword "202". Leave URL empty to run in LOG mode (no real SMS).') }}</p>
    </div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
<div class="space-y-4">
    <form method="POST" action="{{ route('sa.settings.test-sms') }}" class="card">@csrf<div class="card-h"><h3 class="font-semibold">{{ __('Test SMS') }}</h3></div>
        <div class="card-b flex gap-2"><input name="phone" class="input" placeholder="01XXXXXXXXX" required><button class="btn-primary">{{ __('Send') }}</button></div></form>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Full Database Backup') }}</h3></div><div class="card-b"><p class="text-sm text-slate-500 mb-2">{{ __('Downloads the whole database as a .sql file (all institutes).') }}</p><a href="{{ route('sa.backup') }}" class="btn-light"><x-icon name="download" class="w-4 h-4"/> {{ __('Download SQL') }}</a></div></div>
</div>
</div>
@endsection
