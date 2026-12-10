@extends('layouts.app')
@section('title', __('Due List'))
@section('content')
<div class="card">
    <div class="card-h"><div class="flex gap-2 items-center"><h3 class="font-semibold">{{ __('Due List') }}</h3><span class="badge-red">{{ money($rows->sum('total_due')) }}</span><span class="badge-gray">{{ $rows->count() }}</span></div>@include('partials.export-bar')</div>
    <div class="px-4 py-3 border-b">@include('admin.partials.student-filters', ['only' => ['branch_id', 'school_class_id', 'section_id', 'study_group_id', 'q'],
        'extra' => '<div><label class="label">'.__('Due up to month').'</label><input type="month" name="month" value="'.e(request('month')).'" class="input"></div>'])</div>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Student ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Class') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Guardian Phone') }}</th><th>{{ __('Invoices') }}</th><th class="text-right">{{ __('Due') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($rows as $s)
            <tr><td class="text-xs font-mono">{{ $s->sid }}</td><td>{{ $s->name }}</td><td>{{ $maps['classes'][$s->school_class_id] ?? '' }} {{ $maps['sections'][$s->section_id] ?? '' }}</td><td>{{ $s->roll }}</td><td>{{ $s->guardian?->primaryPhone() }}</td><td>{{ $s->invoice_count }}</td>
                <td class="text-right font-semibold text-red-600">{{ money($s->total_due, false) }}</td><td class="text-right no-export"><a href="{{ t_url('fees/collect?student_id='.$s->id) }}" class="btn-success btn-sm">{{ __('Collect') }}</a></td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-400 py-8">{{ __('No due found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
