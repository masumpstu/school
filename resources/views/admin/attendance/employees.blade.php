@extends('layouts.app')
@section('title', __('Employee Attendance'))
@section('content')
<form class="card card-b mb-4 flex flex-wrap gap-2 items-end">
    <div><label class="label">{{ __('Date') }}</label><input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="input"></div>
    <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('Department') }}</label><select name="department_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($departments as $id => $n)<option value="{{ $id }}" @selected(request('department_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <button class="btn-primary">{{ __('Load') }}</button>
</form>
<form method="POST" action="{{ t_url('attendance/employees') }}" class="card">
    @csrf <input type="hidden" name="date" value="{{ $date }}">
    <div class="card-h"><h3 class="font-semibold">{{ fmt_date($date) }} <span class="badge-gray">{{ $employees->count() }}</span></h3>
        <button type="button" class="btn-success btn-sm" onclick="document.querySelectorAll('input[type=radio][value=P]').forEach(r => r.checked = true)">{{ __('All Present') }}</button></div>
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Designation') }}</th><th class="text-center">{{ __('Status') }}</th><th>{{ __('In Time') }}</th><th>{{ __('Out Time') }}</th></tr></thead>
        <tbody>
        @foreach ($employees as $e)
            @php $a = $existing[$e->id] ?? null; $cur = $a->status ?? 'P'; @endphp
            <tr><td class="text-xs font-mono">{{ $e->emp_id }}</td><td>{{ $e->name }}</td><td>{{ $e->designation?->name }}</td>
                <td class="text-center whitespace-nowrap">
                    @foreach (['P' => 'peer-checked:bg-emerald-600', 'L' => 'peer-checked:bg-amber-500', 'A' => 'peer-checked:bg-red-600', 'LV' => 'peer-checked:bg-sky-600'] as $k => $c)
                        <label class="inline-block"><input type="radio" class="peer sr-only" name="status[{{ $e->id }}]" value="{{ $k }}" @checked($cur === $k)><span class="inline-flex w-9 h-8 items-center justify-center rounded-md border text-xs font-bold cursor-pointer peer-checked:text-white {{ $c }}">{{ $k }}</span></label>
                    @endforeach
                </td>
                <td><input type="time" name="in_time[{{ $e->id }}]" value="{{ $a?->in_time ? substr($a->in_time, 0, 5) : '' }}" class="input py-1"></td>
                <td><input type="time" name="out_time[{{ $e->id }}]" value="{{ $a?->out_time ? substr($a->out_time, 0, 5) : '' }}" class="input py-1"></td></tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary px-6">{{ __('Save Attendance') }}</button></div>
</form>
@endsection
