@extends('layouts.app')
@section('title', __('Evaluate Homework'))
@section('content')
<div class="card mb-4 card-b">
    <div class="font-semibold text-lg">{{ $hw->title }}</div>
    <div class="text-sm text-slate-500">{{ $hw->schoolClass?->name }} {{ $hw->section?->name }} · {{ $hw->subject?->name }} · {{ __('Assigned') }}: {{ fmt_date($hw->assign_date) }} · {{ __('Submission') }}: {{ fmt_date($hw->submission_date) }}</div>
    @if ($hw->description)<p class="mt-2 text-sm">{{ $hw->description }}</p>@endif
    @if ($hw->attachment)<a href="{{ upload_url($hw->attachment) }}" target="_blank" class="text-primary text-sm underline">{{ __('Attachment') }}</a>@endif
</div>
<form method="POST" action="{{ t_url('homework/'.$hw->id.'/evaluate') }}" class="card">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('Students') }} ({{ $students->count() }})</h3><button type="button" class="btn-light btn-sm" onclick="document.querySelectorAll('select.st').forEach(s=>s.value='complete')">{{ __('All Complete') }}</button></div>
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>{{ __('Roll') }}</th><th>{{ __('Student') }}</th><th>{{ __('Status') }}</th><th>{{ __('Marks') }}</th><th>{{ __('Remark') }}</th></tr></thead>
        <tbody>@foreach ($students as $s) @php $e = $evals[$s->id] ?? null; @endphp
            <tr><td>{{ $s->roll }}</td><td>{{ $s->name }}</td>
                <td><select name="status[{{ $s->id }}]" class="input st">@foreach (enum_options('homework_status') as $k => $l)<option value="{{ $k }}" @selected(($e->status ?? 'incomplete') === $k)>{{ __($l) }}</option>@endforeach</select></td>
                <td><input type="number" step="0.5" name="marks[{{ $s->id }}]" value="{{ $e?->marks }}" class="input w-24"></td>
                <td><input name="remark[{{ $s->id }}]" value="{{ $e?->remark }}" class="input"></td></tr>
        @endforeach</tbody>
    </table></div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save Evaluation') }}</button></div>
</form>
@endsection
