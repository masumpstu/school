@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="card lg:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __("Today's Classes") }}</h3><a class="text-sm text-primary" href="{{ t_url('academic/routine?mine=1') }}">{{ __('Full routine') }}</a></div>
        <table class="table">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Class') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Room') }}</th></tr></thead>
            <tbody>
            @forelse ($routine as $r)
                <tr><td>{{ \Carbon\Carbon::parse($r->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($r->end_time)->format('h:i A') }}</td><td>{{ $r->schoolClass?->name }} {{ $r->section?->name }}</td><td>{{ $r->subject?->name }}</td><td>{{ $r->room }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center py-6 text-slate-400">{{ __('No class today.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="space-y-4">
        <div class="stat"><div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center"><x-icon name="clipboard"/></div><div><div class="text-xs text-slate-500">{{ __('My Homework') }}</div><div class="text-xl font-bold">{{ $homeworks }}</div></div></div>
        <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Upcoming Live Classes') }}</h3></div>
            <div class="card-b space-y-2 text-sm">
                @forelse ($live as $l)<div><a href="{{ $l->link }}" target="_blank" class="text-primary font-medium">{{ $l->title }}</a><div class="text-xs text-slate-500">{{ fmt_date($l->start_at, 'd M h:i A') }}</div></div>
                @empty<p class="text-slate-400">{{ __('No upcoming live class.') }}</p>@endforelse
            </div>
        </div>
    </div>
</div>
@include('admin.partials.notice-events')
@endsection
