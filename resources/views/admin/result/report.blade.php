@extends('layouts.app')
@section('title', __('Result Report'))
@section('content')
<form method="GET" class="card card-b mb-4 grid grid-cols-2 md:grid-cols-6 gap-2 items-end no-print">
    <div class="col-span-2"><label class="label">{{ __('Exam') }}</label><select name="exam_id" class="input" onchange="this.form.submit()"><option value="">{{ __('Select') }}</option>@foreach ($exams as $e)<option value="{{ $e->id }}" @selected(request('exam_id') == $e->id)>{{ $e->name }} ({{ $e->academicSession?->name }})</option>@endforeach</select></div>
    @if ($exam)
        <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['sections']->where('school_class_id', $exam->school_class_id) as $s)<option value="{{ $s->id }}" @selected(request('section_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Report') }}</label><select name="tab" class="input"><option value="tabulation" @selected($tab === 'tabulation')>{{ __('Tabulation Sheet') }}</option><option value="marksheet" @selected($tab === 'marksheet')>{{ __('Marksheet') }}</option><option value="subject" @selected($tab === 'subject')>{{ __('Subject-wise Report') }}</option></select></div>
        @if ($tab === 'subject')<div><label class="label">{{ __('Subject') }}</label><select name="subject_id" class="input">@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>@endif
        <button class="btn-primary">{{ __('Show') }}</button>
    @endif
</form>
@if ($exam)
    @if ($tab === 'tabulation')
        <div class="card">
            <div class="card-h"><h3 class="font-semibold">{{ __('Tabulation Sheet') }} · {{ $exam->name }}</h3>@include('partials.export-bar')</div>
            <div class="overflow-x-auto"><table class="table text-xs" id="data-table">
                <thead><tr><th>{{ __('Pos.') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Name') }}</th>@foreach ($subjects as $s)<th class="text-center">{{ $s->name }}</th>@endforeach<th>{{ __('Total') }}</th><th>{{ __('GPA') }}</th><th>{{ __('Grade') }}</th></tr></thead>
                <tbody>
                @forelse ($results as $r) @php $sm = $marks[$r->student_id] ?? collect(); @endphp
                    <tr><td class="font-bold">{{ $r->class_position }}</td><td>{{ $r->enrollment?->roll }}</td><td class="whitespace-nowrap"><a class="text-primary" href="{{ t_url('result/marksheet/'.$exam->id.'/'.$r->student_id) }}">{{ $r->student?->name }}</a></td>
                        @foreach ($subjects as $s) @php $m = $sm->firstWhere('subject_id', $s->id); @endphp
                            <td class="text-center {{ $m && $m->grade === 'F' ? 'text-red-600 font-semibold' : '' }}">@if($m){{ $m->is_absent ? __('Abs') : $m->total + 0 }} <span class="text-slate-400">{{ $m->grade }}</span>@endif</td>
                        @endforeach
                        <td class="font-semibold">{{ $r->total_marks + 0 }}</td><td class="font-semibold">{{ number_format($r->gpa, 2) }}</td><td><span class="{{ $r->grade === 'F' ? 'badge-red' : 'badge-green' }}">{{ $r->grade }}</span></td></tr>
                @empty
                    <tr><td colspan="{{ $subjects->count() + 6 }}" class="text-center text-slate-400 py-8">{{ __('Result not generated yet.') }} <a class="text-primary" href="{{ t_url('result/generate') }}">{{ __('Generate Position') }}</a></td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($results->count())
                <div class="px-4 py-3 border-t text-sm flex flex-wrap gap-4"><span>{{ __('Total') }}: <b>{{ $results->count() }}</b></span><span class="text-emerald-600">{{ __('Pass') }}: <b>{{ $results->where('status', 'pass')->count() }}</b></span><span class="text-red-600">{{ __('Fail') }}: <b>{{ $results->where('status', 'fail')->count() }}</b></span><span>A+: <b>{{ $results->where('grade', 'A+')->count() }}</b></span><span>{{ __('Pass rate') }}: <b>{{ round($results->where('status', 'pass')->count() / max(1, $results->count()) * 100, 1) }}%</b></span></div>
            @endif
        </div>
    @elseif ($tab === 'marksheet')
        <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Marksheet') }}</h3><a target="_blank" href="{{ t_url('result/marksheet/'.$exam->id.'/all?section_id='.request('section_id')) }}" class="btn-primary btn-sm"><x-icon name="printer" class="w-4 h-4"/> {{ __('Print All Marksheets') }}</a></div>
            <table class="table"><thead><tr><th>{{ __('Pos.') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Name') }}</th><th>{{ __('GPA') }}</th><th></th></tr></thead>
                <tbody>@foreach ($results as $r)<tr><td>{{ $r->class_position }}</td><td>{{ $r->enrollment?->roll }}</td><td>{{ $r->student?->name }}</td><td>{{ number_format($r->gpa, 2) }} ({{ $r->grade }})</td><td class="text-right"><a target="_blank" class="btn-light btn-sm" href="{{ t_url('result/marksheet/'.$exam->id.'/'.$r->student_id) }}">{{ __('Marksheet') }}</a></td></tr>@endforeach</tbody></table>
        </div>
    @else
        @php $sm = $subjectMarks ?? collect(); @endphp
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
            <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Students') }}</div><div class="text-xl font-bold">{{ $sm->count() }}</div></div></div>
            <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Highest') }}</div><div class="text-xl font-bold">{{ $sm->max('total') + 0 }}</div></div></div>
            <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Average') }}</div><div class="text-xl font-bold">{{ round($sm->avg('total') ?? 0, 2) }}</div></div></div>
            <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Pass') }}</div><div class="text-xl font-bold text-emerald-600">{{ $sm->where('grade', '!=', 'F')->count() }}</div></div></div>
            <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Fail') }}</div><div class="text-xl font-bold text-red-600">{{ $sm->where('grade', 'F')->count() }}</div></div></div>
        </div>
        <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Subject-wise Report') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
            <table class="table" id="data-table"><thead><tr><th>#</th><th>{{ __('Student') }}</th><th>{{ __('Total') }}</th><th>{{ __('Grade') }}</th><th>{{ __('Point') }}</th></tr></thead>
                <tbody>@foreach ($sm as $i => $m)<tr><td>{{ $i + 1 }}</td><td>{{ $m->student?->name }}</td><td>{{ $m->total + 0 }}</td><td>{{ $m->grade }}</td><td>{{ number_format($m->point, 2) }}</td></tr>@endforeach</tbody></table>
        </div>
    @endif
@endif
@endsection
