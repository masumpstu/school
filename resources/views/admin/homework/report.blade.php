@extends('layouts.app')
@section('title', __('Evaluation Report'))
@section('content')
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Homework Evaluation Report') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
    <form class="px-4 py-3 border-b grid grid-cols-2 md:grid-cols-5 gap-2 items-end no-print">
        <div><label class="label">{{ __('Class') }}</label><select name="school_class_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Subject') }}</label><select name="subject_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Title') }}</th><th>{{ __('Class') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th>{{ __('Complete') }}</th><th>{{ __('Partial') }}</th><th>{{ __('Incomplete') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($rows as $h) @php $st = ($stats[$h->id] ?? collect())->pluck('c', 'status'); @endphp
            <tr><td>{{ fmt_date($h->assign_date) }}</td><td>{{ $h->title }}</td><td>{{ $h->schoolClass?->name }} {{ $h->section?->name }}</td><td>{{ $h->subject?->name }}</td><td>{{ $h->employee?->name }}</td>
                <td class="text-emerald-600 font-semibold">{{ $st['complete'] ?? 0 }}</td><td class="text-amber-600">{{ $st['partial'] ?? 0 }}</td><td class="text-red-600">{{ $st['incomplete'] ?? 0 }}</td>
                <td class="no-export"><a href="{{ t_url('homework/'.$h->id.'/evaluate') }}" class="btn-light btn-sm">{{ __('Evaluate') }}</a></td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $rows->links() }}</div>
</div>
@endsection
