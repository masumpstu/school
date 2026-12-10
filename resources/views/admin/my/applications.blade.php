@extends('layouts.app')
@section('title', __('My Application'))
@section('content')
@if (!$e)
    <div class="card card-b text-slate-500">{{ __('Your login is not linked to an employee profile.') }}</div>
@else
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <form method="POST" enctype="multipart/form-data" action="{{ t_url('my/leave') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Apply for Leave') }}</h3></div>
        <div class="card-b grid grid-cols-2 gap-3">
            <div class="col-span-2"><label class="label">{{ __('Leave Category') }} *</label><select name="leave_category_id" class="input" required>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ __('used') }} {{ $used[$c->id] ?? 0 }}/{{ $c->days_per_year }})</option>@endforeach</select></div>
            <div><label class="label">{{ __('From') }} *</label><input type="date" name="from_date" class="input" required></div>
            <div><label class="label">{{ __('To') }} *</label><input type="date" name="to_date" class="input" required></div>
            <div class="col-span-2"><label class="label">{{ __('Reason') }} *</label><textarea name="reason" rows="2" class="input" required></textarea></div>
            <div class="col-span-2"><label class="label">{{ __('Attachment') }}</label><input type="file" name="attachment" class="input py-1.5"></div>
            <div class="col-span-2 text-right"><button class="btn-primary">{{ __('Submit') }}</button></div>
        </div>
    </form>
    <form method="POST" action="{{ t_url('my/advance') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Request Advance Salary') }}</h3></div>
        <div class="card-b grid grid-cols-2 gap-3">
            <div><label class="label">{{ __('Amount') }} *</label><input type="number" step="0.01" name="amount" class="input" required></div>
            <div><label class="label">{{ __('Deduct From Month') }}</label><input type="month" name="deduct_month" class="input"></div>
            <div class="col-span-2"><label class="label">{{ __('Reason') }} *</label><textarea name="reason" rows="2" class="input" required></textarea></div>
            <div class="col-span-2 text-right"><button class="btn-primary">{{ __('Submit') }}</button></div>
        </div>
    </form>
</div>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mt-4">
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('My Leave Applications') }}</h3></div>
        <table class="table"><thead><tr><th>{{ __('Category') }}</th><th>{{ __('Date') }}</th><th>{{ __('Days') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse ($leaves as $l)<tr><td>{{ $l->leaveCategory?->name }}</td><td>{{ fmt_date($l->from_date) }} - {{ fmt_date($l->to_date) }}</td><td>{{ $l->days }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $l->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table></div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('My Advance Requests') }}</h3></div>
        <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Deduct Month') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse ($advances as $a)<tr><td>{{ fmt_date($a->created_at) }}</td><td>{{ money($a->amount) }}</td><td>{{ month_label($a->deduct_month) }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $a->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table></div>
</div>
@endif
@endsection
