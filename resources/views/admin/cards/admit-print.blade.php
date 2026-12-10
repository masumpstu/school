@extends('layouts.print')
@section('title', __('Admit Card'))
@section('noheader', true)
@section('wrap', 'p-2')
@push('head')<style>@page{size:A4;margin:8mm} .admit{break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact}</style>@endpush
@section('content')
@php $inst = tenant(); $t = $template; @endphp
@foreach ($students as $i => $s)
<div class="admit border-2 rounded-lg mb-4 overflow-hidden mx-auto max-w-[190mm]" style="border-color: {{ $t->primary_color }}; {{ ($i + 1) % 2 === 0 ? 'page-break-after: always;' : '' }}">
    <div class="flex items-center gap-3 px-4 py-2 text-white" style="background: linear-gradient(90deg, {{ $t->primary_color }}, {{ $t->accent_color }})">
        <img src="{{ $inst->logoUrl() }}" class="h-12 w-12 bg-white rounded p-0.5 object-contain" alt="">
        <div class="flex-1 text-center"><div class="text-lg font-bold">{{ $inst->name }}</div><div class="text-xs">{{ $inst->address }}</div></div>
        <div class="bg-white text-slate-800 rounded px-3 py-1 text-sm font-bold">{{ __('ADMIT CARD') }}</div>
    </div>
    <div class="p-4 flex gap-4">
        <div class="flex-1 text-sm grid grid-cols-2 gap-x-4 gap-y-1">
            <div class="col-span-2 font-semibold text-base">{{ $exam->name }} · {{ $exam->academicSession?->name }}</div>
            <div>{{ __('Name') }}: <b>{{ $s->name }}</b></div><div>{{ __('Student ID') }}: <b>{{ $s->sid }}</b></div>
            <div>{{ __('Class') }}: <b>{{ $exam->schoolClass?->name }} {{ $sections[$s->section_id] ?? '' }}</b></div><div>{{ __('Roll') }}: <b>{{ $s->roll }}</b></div>
            <div>{{ __('Father Name') }}: {{ $s->guardian?->father_name }}</div><div>{{ __('Mother Name') }}: {{ $s->guardian?->mother_name }}</div>
        </div>
        <img src="{{ $s->photoUrl() }}" class="w-24 h-28 object-cover border" alt="">
    </div>
    @if ($schedule->count())
    <table class="w-full text-xs border-collapse mx-4" style="width: calc(100% - 2rem)" border="1" cellpadding="3">
        <thead><tr class="bg-slate-100"><th>{{ __('Date') }}</th><th>{{ __('Day') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Time') }}</th><th>{{ __('Hall') }}</th></tr></thead>
        <tbody>@foreach ($schedule as $sc)<tr><td>{{ fmt_date($sc->date, 'd-m-Y') }}</td><td>{{ fmt_date($sc->date, 'l') }}</td><td>{{ $sc->subject?->name }}</td><td>@if($sc->start_time){{ \Carbon\Carbon::parse($sc->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($sc->end_time)->format('h:i A') }}@endif</td><td>{{ $sc->examHall?->name }}</td></tr>@endforeach</tbody>
    </table>
    @endif
    <div class="flex justify-between items-end px-4 pb-3 pt-6 text-xs">
        <div class="text-slate-500 max-w-sm">{{ __('Bring this admit card to the exam hall. Mobile phones are not allowed.') }}</div>
        @if ($t->show_qr)<div data-qr="{{ $s->sid }} | {{ $exam->name }} | {{ __('Roll') }} {{ $s->roll }}" data-size="70" class="w-14 h-14"></div>@endif
        <div class="text-center">@if($t->signature_image)<img src="{{ upload_url($t->signature_image) }}" class="h-8 mx-auto" alt="">@endif<div class="border-t border-slate-500 w-40 pt-1">{{ $t->signature_title ?: __('Principal') }}</div></div>
    </div>
</div>
@endforeach
@if ($students->isEmpty())<p class="text-center text-slate-500 py-10">{{ __('No student found.') }}</p>@endif
@endsection
