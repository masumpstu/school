@extends('layouts.app')
@section('title', __('Exam Schedule'))
@section('content')
@include('portal._child')
@forelse ($exams as $e)
    <div class="card mb-4"><div class="card-h"><h3 class="font-semibold">{{ $e->name }}</h3><a href="{{ t_url('my/admit-card/'.$e->id) }}" target="_blank" class="btn-light btn-sm"><x-icon name="id" class="w-4 h-4"/> {{ __('Admit Card') }}</a></div>
        <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Time') }}</th><th>{{ __('Hall') }}</th></tr></thead>
        <tbody>@forelse ($schedules[$e->id] ?? [] as $s)<tr><td>{{ fmt_date($s->date, 'd M Y, l') }}</td><td>{{ $s->subject?->name }}</td><td>@if($s->start_time){{ \Carbon\Carbon::parse($s->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($s->end_time)->format('h:i A') }}@endif</td><td>{{ $s->examHall?->name }}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-4">{{ __('Schedule not published yet.') }}</td></tr>@endforelse</tbody></table></div>
@empty
    <div class="card card-b text-slate-400">{{ __('No exam found.') }}</div>
@endforelse
@endsection
