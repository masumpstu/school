@extends('layouts.app')
@section('title', __('Due Reminder'))
@section('content')
<div class="card mb-4">
    <div class="card-h"><h3 class="font-semibold">{{ __('Send due reminder SMS to guardians') }}</h3><span class="badge-blue">{{ __('SMS Balance') }}: {{ tenant()->sms_balance }}</span></div>
    <div class="card-b">@include('admin.partials.student-filters', ['only' => ['branch_id', 'school_class_id', 'section_id', 'study_group_id'], 'button' => __('Preview'),
        'extra' => '<input type="hidden" name="preview" value="1"><div><label class="label">'.__('Due up to month').'</label><input type="month" name="month" value="'.e(request('month')).'" class="input"></div>'])</div>
</div>
@if (request('preview'))
<form method="POST" action="{{ t_url('fees/due-reminder') }}" class="card" x-data="{msg: @js($templates->first()?->body ?? '')}">
    @csrf
    @foreach (request()->only(['branch_id', 'school_class_id', 'section_id', 'study_group_id', 'month']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <div class="card-h"><h3 class="font-semibold">{{ $rows->count() }} {{ __('students with due') }} · {{ money($rows->sum('total_due')) }}</h3></div>
    <div class="card-b grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="space-y-2">
            <label class="label">{{ __('Template') }}</label>
            <select class="input" @change="msg = $event.target.value">@foreach ($templates as $t)<option value="{{ $t->body }}">{{ $t->name }}</option>@endforeach</select>
            <label class="label">{{ __('Message') }}</label>
            <textarea name="message" x-model="msg" rows="5" class="input" required></textarea>
            <p class="text-xs text-slate-500">{{ __('Placeholders') }}: {name} {class} {roll} {due} {month} {institute}</p>
            <button class="btn-primary" @if(!$rows->count()) disabled @endif>{{ __('Send SMS') }}</button>
        </div>
        <div class="max-h-80 overflow-auto"><table class="table text-xs"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th class="text-right">{{ __('Due') }}</th></tr></thead>
            <tbody>@foreach ($rows as $s)<tr><td>{{ $s->name }}</td><td>{{ $s->guardian?->primaryPhone() ?: $s->phone }}</td><td class="text-right">{{ money($s->total_due, false) }}</td></tr>@endforeach</tbody></table></div>
    </div>
</form>
@endif
@endsection
