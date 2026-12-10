@extends('layouts.app')
@section('title', __('Attendance'))
@section('content')
@include('portal._child')
@php $start = \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01'); @endphp
<div class="card">
    <form class="card-h"><h3 class="font-semibold">{{ month_label($month) }}</h3><div class="flex gap-2"><input type="month" name="month" value="{{ $month }}" class="input"><button class="btn-primary btn-sm">{{ __('Show') }}</button></div></form>
    <div class="card-b grid grid-cols-7 gap-2 text-center text-sm">
        @foreach (['Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri'] as $d)<div class="font-semibold text-slate-500">{{ __($d) }}</div>@endforeach
        @for ($i = 0; $i < ($start->dayOfWeek + 1) % 7; $i++)<div></div>@endfor
        @for ($d = 1; $d <= $start->daysInMonth; $d++)
            @php $st = $rows[$d]->status ?? null; @endphp
            <div class="rounded-lg py-2 {{ ['P' => 'bg-emerald-100 text-emerald-700', 'L' => 'bg-amber-100 text-amber-700', 'A' => 'bg-red-100 text-red-700', 'LV' => 'bg-sky-100 text-sky-700'][$st] ?? 'bg-slate-50 text-slate-400' }}"><div class="font-bold">{{ $d }}</div><div class="text-[10px]">{{ $st ? __(enum_options('attendance')[$st]) : '' }}</div></div>
        @endfor
    </div>
</div>
@endsection
