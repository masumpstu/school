@extends('layouts.app')
@section('title', __('Super Admin Dashboard'))
@section('content')
<div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
    @foreach ([__('Institutes') => $stats['institutes'], __('Active') => $stats['active'], __('On Trial') => $stats['trial'], __('Active Students') => number_format($stats['students']), __('Revenue (this year)') => money($stats['revenue']), __('Pending Requests') => $stats['pending']] as $l => $v)
        <div class="stat"><div><div class="text-xs text-slate-500">{{ $l }}</div><div class="text-xl font-bold">{{ $v }}</div></div></div>
    @endforeach
</div>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mt-4">
    <div class="card xl:col-span-2"><div class="card-h"><h3 class="font-semibold">{{ __('Latest Institutes') }}</h3><a href="{{ route('sa.institutes.create') }}" class="btn-primary btn-sm">+ {{ __('Add Institute') }}</a></div>
        <table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Slug') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Expires') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@foreach ($latest as $i)<tr><td>{{ $i->name }}</td><td><a class="text-primary" target="_blank" href="{{ url('/school/'.$i->slug) }}">/school/{{ $i->slug }}</a></td><td>{{ $i->plan?->name }}</td><td>{{ fmt_date($i->expiresAt()) }}</td><td><span class="{{ $i->status === 'active' ? 'badge-green' : 'badge-red' }}">{{ __(ucfirst($i->status)) }}</span></td></tr>@endforeach</tbody></table></div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Expiring in 10 days') }}</h3></div><div class="card-b space-y-2 text-sm">@forelse ($expiring as $i)<div class="flex justify-between"><span>{{ $i->name }}</span><span class="text-red-600">{{ fmt_date($i->expiresAt()) }}</span></div>@empty<p class="text-slate-400">{{ __('None') }}</p>@endforelse</div></div>
</div>
@endsection
