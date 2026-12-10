@extends('layouts.print')
@section('title', __('Academic Transcript'))
@section('noheader', true)
@section('wrap', 'max-w-4xl mx-auto p-4')
@section('content')
@php $inst = tenant(); @endphp
@foreach ($sheets as $d)
@php $s = $d['student']; $r = $d['result']; @endphp
<div class="border-[6px] border-double border-primary/70 p-6 mb-8 relative bg-white" style="page-break-after: always;">
    <div class="flex items-center gap-4 border-b pb-3">
        <img src="{{ $inst->logoUrl() }}" class="h-20 w-20 object-contain" alt="">
        <div class="flex-1 text-center">
            <div class="text-2xl font-bold text-primary">{{ $inst->name }}</div>
            <div class="text-xs text-slate-600">{{ $inst->address }} @if($inst->eiin) · EIIN: {{ $inst->eiin }} @endif</div>
            <div class="mt-2 inline-block bg-primary text-white px-5 py-1 rounded-full text-sm font-semibold">{{ __('Academic Transcript') }}</div>
            <div class="text-sm font-semibold mt-1">{{ $exam->name }} · {{ $exam->academicSession?->name }}</div>
        </div>
        <img src="{{ $s->photoUrl() }}" class="h-24 w-20 object-cover border" alt="">
    </div>
    <div class="grid grid-cols-2 gap-x-8 text-sm mt-3">
        <div>{{ __('Name') }}: <b>{{ $s->name }}</b></div><div>{{ __('Student ID') }}: <b>{{ $s->sid }}</b></div>
        <div>{{ __('Father Name') }}: <b>{{ $s->guardian?->father_name }}</b></div><div>{{ __('Class') }}: <b>{{ $s->enrollment?->label() }}</b></div>
        <div>{{ __('Mother Name') }}: <b>{{ $s->guardian?->mother_name }}</b></div><div>{{ __('Roll') }}: <b>{{ $s->enrollment?->roll }}</b> @if($s->enrollment?->studyGroup) · {{ __('Group') }}: <b>{{ $s->enrollment->studyGroup->name }}</b> @endif</div>
    </div>
    <table class="w-full text-sm mt-4 border-collapse" border="1" cellpadding="5">
        <thead class="bg-slate-100"><tr><th class="text-left">{{ __('Subject') }}</th><th>{{ __('Marks Breakdown') }}</th><th>{{ __('Total') }}</th><th>{{ __('Highest') }}</th><th>{{ __('Grade') }}</th><th>{{ __('Point') }}</th></tr></thead>
        <tbody>
        @foreach ($d['marks'] as $m)
            <tr><td>{{ $m->subject?->name }} @if(($d['types'][$m->subject_id] ?? '') === 'fourth')<span class="text-xs">({{ __('4th') }})</span>@endif</td>
                <td class="text-center text-xs">@if($m->is_absent){{ __('Absent') }}@else @foreach ($d['components'][$m->subject_id] ?? [] as $c){{ $c->code }}: {{ ($m->components[$c->mark_component_id] ?? 0) + 0 }}@if(!$loop->last), @endif @endforeach @endif</td>
                <td class="text-center font-semibold">{{ $m->total + 0 }}</td><td class="text-center">{{ ($d['highest'][$m->subject_id] ?? 0) + 0 }}</td>
                <td class="text-center {{ $m->grade === 'F' ? 'text-red-600 font-bold' : '' }}">{{ $m->grade }}</td><td class="text-center">{{ number_format($m->point, 2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="grid grid-cols-4 gap-2 mt-4 text-center text-sm">
        <div class="rounded border p-2"><div class="text-xs text-slate-500">{{ __('Total Marks') }}</div><div class="font-bold">{{ ($r?->total_marks ?? 0) + 0 }}</div></div>
        <div class="rounded border p-2"><div class="text-xs text-slate-500">{{ __('GPA') }}</div><div class="font-bold text-lg">{{ number_format($r?->gpa ?? 0, 2) }}</div></div>
        <div class="rounded border p-2"><div class="text-xs text-slate-500">{{ __('Grade') }}</div><div class="font-bold text-lg">{{ $r?->grade }}</div></div>
        <div class="rounded border p-2"><div class="text-xs text-slate-500">{{ __('Merit Position') }}</div><div class="font-bold">{{ $r?->class_position }}</div></div>
    </div>
    <div class="flex justify-between items-end mt-14 text-sm">
        <div class="text-center w-40 border-t pt-1">{{ __('Class Teacher') }}</div>
        <div class="w-16 h-16" data-qr="{{ t_url('results?sid='.$s->sid.'&exam='.$exam->id) }}" data-size="80"></div>
        <div class="text-center w-40 border-t pt-1">{{ __('Principal') }}</div>
    </div>
</div>
@endforeach
@endsection
