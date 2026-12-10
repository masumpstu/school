@extends('layouts.app')
@section('title', __('Mark Entries'))
@section('content')
<form method="GET" class="card card-b mb-4 grid grid-cols-2 md:grid-cols-6 gap-2 items-end">
    <div class="col-span-2"><label class="label">{{ __('Exam') }} *</label><select name="exam_id" class="input" required onchange="this.form.submit()"><option value="">{{ __('Select') }}</option>@foreach ($exams as $e)<option value="{{ $e->id }}" @selected(request('exam_id') == $e->id)>{{ $e->name }} ({{ $e->academicSession?->name }})</option>@endforeach</select></div>
    @if ($exam)
        <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['sections']->where('school_class_id', $exam->school_class_id) as $s)<option value="{{ $s->id }}" @selected(request('section_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['groups'] as $id => $n)<option value="{{ $id }}" @selected(request('study_group_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Subject') }} *</label><select name="subject_id" class="input" required><option value="">{{ __('Select') }}</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <button class="btn-primary">{{ __('Load Students') }}</button>
    @endif
</form>
@if ($exam && request('subject_id'))
<form method="POST" action="{{ t_url('result/mark-entry') }}" class="card">
    @csrf
    <input type="hidden" name="exam_id" value="{{ $exam->id }}"><input type="hidden" name="subject_id" value="{{ request('subject_id') }}">
    <div class="card-h"><h3 class="font-semibold">{{ $exam->name }} · {{ $subjects->firstWhere('id', request('subject_id'))?->name }}</h3>
        <div class="text-xs text-slate-500">@foreach ($components as $c){{ $c->code }}: {{ __('Full') }} {{ $c->full_marks + 0 }} / {{ __('Pass') }} {{ $c->pass_marks + 0 }}@if(!$loop->last) · @endif @endforeach</div></div>
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>{{ __('Roll') }}</th><th>{{ __('Student') }}</th>@foreach ($components as $c)<th class="text-center">{{ $c->code }} <span class="text-xs text-slate-400">/{{ $c->full_marks + 0 }}</span></th>@endforeach<th class="text-center">{{ __('Absent') }}</th><th>{{ __('Total') }}</th><th>{{ __('Grade') }}</th></tr></thead>
        <tbody>
        @forelse ($students as $s) @php $m = $existing[$s->id] ?? null; @endphp
            <tr><td>{{ $s->roll }}<input type="hidden" name="enrollment[{{ $s->id }}]" value="{{ $s->enrollment_id }}"></td><td>{{ $s->name }}<div class="text-xs text-slate-400">{{ $s->sid }}</div></td>
                @foreach ($components as $c)
                    <td class="text-center"><input type="number" step="0.5" min="0" max="{{ $c->full_marks }}" name="marks[{{ $s->id }}][{{ $c->mark_component_id }}]" value="{{ old('marks.'.$s->id.'.'.$c->mark_component_id, $m?->components[$c->mark_component_id] ?? '') }}" class="input w-24 text-center mx-auto"></td>
                @endforeach
                <td class="text-center"><input type="checkbox" name="absent[{{ $s->id }}]" value="1" class="rounded" @checked($m?->is_absent)></td>
                <td class="font-semibold">{{ $m?->total }}</td><td>@if($m)<span class="{{ $m->grade === 'F' ? 'badge-red' : 'badge-green' }}">{{ $m->grade }}</span>@endif</td></tr>
        @empty
            <tr><td colspan="{{ $components->count() + 5 }}" class="text-center text-slate-400 py-8">{{ __('No student found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary px-6">{{ __('Save Marks') }}</button></div>
</form>
@endif
@endsection
