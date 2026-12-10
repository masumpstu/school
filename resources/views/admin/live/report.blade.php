@extends('layouts.app')
@section('title', __('Live Class Report'))
@section('content')
<form class="card card-b mb-4 flex flex-wrap gap-2 items-end no-print">
    <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <button class="btn-primary">{{ __('Show') }}</button>
</form>
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Total Classes') }}</div><div class="text-xl font-bold">{{ $rows->count() }}</div></div></div>
    @foreach (enum_options('live_status') as $k => $l)<div class="stat"><div><div class="text-xs text-slate-500">{{ __($l) }}</div><div class="text-xl font-bold">{{ $byStatus[$k] ?? 0 }}</div></div></div>@endforeach
</div>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Classes per Teacher') }}</h3></div><div class="card-b space-y-1 text-sm">@foreach ($byTeacher as $n => $c)<div class="flex justify-between border-b border-dashed py-1"><span>{{ $n }}</span><b>{{ $c }}</b></div>@endforeach</div></div>
    <div class="card xl:col-span-2"><div class="card-h"><h3 class="font-semibold">{{ __('Live Classes') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
        <div class="overflow-x-auto"><table class="table" id="data-table"><thead><tr><th>{{ __('Time') }}</th><th>{{ __('Title') }}</th><th>{{ __('Class') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th>{{ __('Platform') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>@forelse ($rows as $r)<tr><td class="text-xs">{{ $r->start_at?->format('d M, h:i A') }}</td><td><a href="{{ $r->link }}" target="_blank" class="text-primary">{{ $r->title }}</a></td><td>{{ $r->schoolClass?->name }} {{ $r->section?->name }}</td><td>{{ $r->subject?->name }}</td><td>{{ $r->employee?->name }}</td><td>{{ __(enum_options('platform')[$r->platform] ?? $r->platform) }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:live_status'], $r->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="7" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection
