@extends('layouts.app')
@section('title', $mine ? __('My Routine') : __('Routine View'))
@section('content')
@unless ($mine)
<div class="card card-b mb-4">@include('admin.partials.student-filters', ['only' => ['school_class_id', 'section_id'], 'classRequired' => true, 'button' => __('Show Routine')])</div>
@endunless
@if ($rows->count())
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ $mine ? __('My Weekly Routine') : __('Class Routine') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
    <div class="overflow-x-auto"><table class="table text-xs" id="data-table">
        <thead><tr><th>{{ __('Day') }}</th>@foreach ($slots as $s)<th class="text-center">{{ \Carbon\Carbon::parse(explode('-', $s)[0])->format('h:i A') }}<br>{{ \Carbon\Carbon::parse(explode('-', $s)[1])->format('h:i A') }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($days as $d)
            @continue(empty($grid[$d]))
            <tr><td class="font-semibold">{{ __(enum_options('day')[$d]) }}</td>
                @foreach ($slots as $s)
                    <td class="text-center align-top">@foreach ($grid[$d][$s] ?? [] as $r)<div class="rounded bg-primary/10 p-1.5 mb-1"><div class="font-semibold text-primary">{{ $r->subject?->name }}</div><div>{{ $mine ? ($r->schoolClass?->name.' '.$r->section?->name) : $r->employee?->name }}</div>@if($r->room)<div class="text-slate-500">{{ __('Room') }} {{ $r->room }}</div>@endif</div>@endforeach</td>
                @endforeach</tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@elseif ($mine || request('school_class_id'))
<div class="card card-b text-center text-slate-400">{{ __('No routine found. Add entries in Class Schedule.') }}</div>
@endif
@endsection
