@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
@include('portal._child')
@php $present = ($att['P'] ?? 0) + ($att['L'] ?? 0); $total = $att->sum(); @endphp
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <a href="{{ t_url('my/attendance') }}" class="stat"><div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center"><x-icon name="check"/></div><div><div class="text-xs text-slate-500">{{ __('Attendance this month') }}</div><div class="text-xl font-bold">{{ $total ? round($present / $total * 100) : 0 }}%</div><div class="text-xs text-slate-400">{{ $present }}/{{ $total }}</div></div></a>
    <a href="{{ t_url('my/fees') }}" class="stat"><div class="w-12 h-12 rounded-xl bg-red-500 text-white flex items-center justify-center"><x-icon name="cash"/></div><div><div class="text-xs text-slate-500">{{ __('Due Fees') }}</div><div class="text-xl font-bold">{{ money($due) }}</div></div></a>
    <a href="{{ t_url('my/results') }}" class="stat"><div class="w-12 h-12 rounded-xl bg-violet-500 text-white flex items-center justify-center"><x-icon name="chart"/></div><div><div class="text-xs text-slate-500">{{ __('Latest GPA') }}</div><div class="text-xl font-bold">{{ $result ? number_format($result->gpa, 2) : '—' }}</div><div class="text-xs text-slate-400">{{ $result?->exam?->name }}</div></div></a>
    <a href="{{ t_url('my/homework') }}" class="stat"><div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center"><x-icon name="clipboard"/></div><div><div class="text-xs text-slate-500">{{ __('Homework') }}</div><div class="text-xl font-bold">{{ $homeworks->count() }}</div></div></a>
</div>
<div class="card mt-4"><div class="card-h"><h3 class="font-semibold">{{ __('Recent Homework') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Title') }}</th><th>{{ __('Submission') }}</th></tr></thead>
    <tbody>@forelse ($homeworks as $h)<tr><td>{{ fmt_date($h->assign_date) }}</td><td>{{ $h->subject?->name }}</td><td>{{ $h->title }}</td><td>{{ fmt_date($h->submission_date) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
</div>
@include('admin.partials.notice-events')
@endsection
