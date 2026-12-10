@extends('layouts.app')
@section('title', __('Admit Card'))
@section('content')
<form method="GET" target="_blank" class="card">
    <input type="hidden" name="go" value="1">
    <div class="card-h"><h3 class="font-semibold">{{ __('Print Admit Cards') }}</h3></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
        <div class="md:col-span-2"><label class="label">{{ __('Exam') }} *</label><select name="exam_id" class="input" required>@foreach ($exams as $e)<option value="{{ $e->id }}">{{ $e->name }} ({{ $e->academicSession?->name }})</option>@endforeach</select></div>
        <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}">{{ $s->schoolClass?->name ?? '' }} {{ $s->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Template') }}</label><select name="template" class="input">@foreach ($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="only_paid" value="1" class="rounded"> {{ __('Only students without due') }}</label>
        <div class="md:col-span-3 text-right"><button class="btn-primary"><x-icon name="printer" class="w-4 h-4"/> {{ __('Print Admit Cards') }}</button></div>
    </div>
</form>
@endsection
