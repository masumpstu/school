@extends('layouts.app')
@section('title', __('Multi Class'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <form method="POST" action="{{ t_url('students/multi-class') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Add student to another class') }}</h3></div>
        <div class="card-b space-y-3">
            @include('admin.resource.field', ['name' => 'student_id', 'f' => ['type' => 'rel:students', 'label' => 'Student', 'rules' => 'required', 'ajax' => true], 'value' => old('student_id'), 'options' => []])
            <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('Select') }}</option>@foreach ($opt['branches'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Session') }} *</label><select name="academic_session_id" class="input" required>@foreach ($opt['sessions'] as $id => $n)<option value="{{ $id }}" @selected(current_session()?->id == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Class') }} *</label><select name="school_class_id" class="input" required><option value="">{{ __('Select') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('Select') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" class="input"><option value="">{{ __('Select') }}</option>@foreach ($opt['groups'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Roll') }}</label><input name="roll" class="input"></div>
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </div>
    </form>
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Students in multiple classes') }}</h3></div>
        <div class="overflow-x-auto"><table class="table" id="data-table">
            <thead><tr><th>{{ __('Student') }}</th><th>{{ __('Session') }}</th><th>{{ __('Class') }}</th><th>{{ __('Section') }}</th><th>{{ __('Roll') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr><td>{{ $r->student?->name }} <span class="text-xs text-slate-400">{{ $r->student?->sid }}</span></td><td>{{ $r->academicSession?->name }}</td><td>{{ $r->schoolClass?->name }}</td><td>{{ $r->section?->name }}</td><td>{{ $r->roll }}</td>
                    <td class="text-right"><form method="POST" action="{{ t_url('students/multi-class/'.$r->id) }}" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form></td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="px-4 py-3">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
