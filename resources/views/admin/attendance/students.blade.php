@extends('layouts.app')
@section('title', __('Student Attendance'))
@section('content')
<div class="card mb-4 card-b">
    @include('admin.partials.student-filters', ['only' => ['branch_id', 'school_class_id', 'section_id', 'study_group_id', 'shift_id'], 'classRequired' => true, 'button' => __('Load Students'),
        'extra' => '<div><label class="label">'.__('Date').'</label><input type="date" name="date" value="'.e($date).'" max="'.now()->toDateString().'" class="input"></div>'])
</div>
@if ($students->count())
<form method="POST" action="{{ t_url('attendance/students') }}" class="card" x-data>
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">
    <div class="card-h">
        <h3 class="font-semibold">{{ __('Attendance for') }} {{ fmt_date($date) }} <span class="badge-gray">{{ $students->count() }}</span></h3>
        <div class="flex gap-1 flex-wrap text-xs">
            @foreach (['P' => 'bg-emerald-600', 'L' => 'bg-amber-500', 'A' => 'bg-red-600', 'LV' => 'bg-sky-600'] as $k => $c)
                <button type="button" class="btn-sm btn text-white {{ $c }}" @click="document.querySelectorAll('input[type=radio][value={{ $k }}]').forEach(r => r.checked = true)">{{ __('All') }} {{ __(enum_options('attendance')[$k]) }}</button>
            @endforeach
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Roll') }}</th><th>{{ __('Student') }}</th><th class="text-center">{{ __('Status') }}</th><th>{{ __('Note') }}</th></tr></thead>
            <tbody>
            @foreach ($students as $s)
                @php $cur = $existing[$s->id]->status ?? 'P'; @endphp
                <tr>
                    <td class="w-16">{{ $s->roll }}</td>
                    <td><div class="flex items-center gap-2"><img src="{{ $s->photoUrl() }}" class="w-8 h-8 rounded-full object-cover" alt=""><div><div class="font-medium">{{ $s->name }}</div><div class="text-xs text-slate-400">{{ $s->sid }} @if(isset($existing[$s->id]) && $existing[$s->id]->source === 'device')· <span class="text-primary">{{ __('Device') }} {{ $existing[$s->id]->in_time }}</span>@endif</div></div></div></td>
                    <td class="text-center whitespace-nowrap">
                        @foreach (['P' => 'peer-checked:bg-emerald-600', 'L' => 'peer-checked:bg-amber-500', 'A' => 'peer-checked:bg-red-600', 'LV' => 'peer-checked:bg-sky-600'] as $k => $c)
                            <label class="inline-block"><input type="radio" class="peer sr-only" name="status[{{ $s->id }}]" value="{{ $k }}" @checked($cur === $k)>
                                <span class="inline-flex w-9 h-8 items-center justify-center rounded-md border text-xs font-bold cursor-pointer peer-checked:text-white {{ $c }}">{{ $k }}</span></label>
                        @endforeach
                    </td>
                    <td><input name="note[{{ $s->id }}]" value="{{ $existing[$s->id]->note ?? '' }}" class="input py-1 text-xs"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t flex items-center justify-between flex-wrap gap-2">
        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="send_sms" value="1" class="rounded" @checked(tsetting('attendance.absent_sms'))> {{ __('Send SMS to guardians of absent students') }}</label>
        <button class="btn-primary px-6">{{ __('Save Attendance') }}</button>
    </div>
</form>
@elseif (request('school_class_id'))
    <div class="card card-b text-center text-slate-400">{{ __('No student found.') }}</div>
@endif
@endsection
