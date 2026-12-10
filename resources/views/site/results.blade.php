@extends('site.layout')
@section('title', __('Results'))
@section('content')
<form class="rounded-xl border p-5 max-w-3xl grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
    <div><label class="label">{{ __('Exam') }}</label><select name="exam" class="input" required>@foreach ($exams as $e)<option value="{{ $e->id }}" @selected(request('exam') == $e->id)>{{ $e->name }} ({{ $e->academicSession?->name }})</option>@endforeach</select></div>
    <div><label class="label">{{ __('Student ID') }}</label><input name="sid" value="{{ request('sid') }}" class="input" required></div>
    <button class="btn-primary">{{ __('Search Result') }}</button>
</form>
@if ($sheet)
    @php $s = $sheet['student']; $r = $sheet['result']; @endphp
    <div class="mt-6 rounded-xl border p-5 max-w-3xl">
        <div class="flex items-center gap-4"><img src="{{ $s->photoUrl() }}" class="w-16 h-16 rounded-full object-cover" alt=""><div><div class="font-bold text-lg">{{ $s->name }}</div><div class="text-sm text-slate-500">{{ $s->sid }} · {{ $s->enrollment?->label() }} · {{ __('Roll') }} {{ $s->enrollment?->roll }}</div></div>
            <div class="ml-auto text-center"><div class="text-3xl font-bold text-primary">{{ number_format($r->gpa, 2) }}</div><div class="text-sm">{{ __('GPA') }} · {{ $r->grade }}</div></div></div>
        <table class="table mt-4"><thead><tr><th>{{ __('Subject') }}</th><th>{{ __('Marks') }}</th><th>{{ __('Grade') }}</th><th>{{ __('Point') }}</th></tr></thead>
            <tbody>@foreach ($sheet['marks'] as $m)<tr><td>{{ $m->subject?->name }}</td><td>{{ $m->total + 0 }}</td><td>{{ $m->grade }}</td><td>{{ number_format($m->point, 2) }}</td></tr>@endforeach</tbody></table>
        <div class="mt-3 text-sm">{{ __('Merit Position') }}: <b>{{ $r->class_position }}</b> · {{ __('Total Marks') }}: <b>{{ $r->total_marks + 0 }}</b></div>
    </div>
@endif
@endsection
