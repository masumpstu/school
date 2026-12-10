@extends('layouts.app')
@section('title', __('Student Attendance Report'))
@section('content')
<div class="card mb-4 card-b">
    @include('admin.partials.student-filters', ['only' => ['branch_id', 'school_class_id', 'section_id', 'study_group_id'], 'classRequired' => true, 'button' => __('Show Report'),
        'extra' => '<div><label class="label">'.__('Month').'</label><input type="month" name="month" value="'.e($month).'" class="input"></div>'])
</div>
@if ($students->count())
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ month_label($month) }}</h3>@include('partials.export-bar')</div>
    <div class="overflow-x-auto">
        <table class="table text-xs" id="data-table">
            <thead><tr><th>{{ __('Roll') }}</th><th>{{ __('Name') }}</th>@for ($d = 1; $d <= $days; $d++)<th class="px-1 text-center {{ $start->copy()->day($d)->isFriday() ? 'bg-red-50' : '' }}">{{ $d }}</th>@endfor<th>P</th><th>A</th><th>%</th></tr></thead>
            <tbody>
            @foreach ($students as $s)
                @php $c = ['P' => 0, 'L' => 0, 'A' => 0, 'LV' => 0]; @endphp
                <tr><td>{{ $s->roll }}</td><td class="whitespace-nowrap">{{ $s->name }}</td>
                    @for ($d = 1; $d <= $days; $d++)
                        @php $v = $grid[$s->id][$d] ?? ''; if ($v) $c[$v]++; @endphp
                        <td class="px-1 text-center font-semibold {{ ['P' => 'text-emerald-600', 'L' => 'text-amber-600', 'A' => 'text-red-600', 'LV' => 'text-sky-600'][$v] ?? 'text-slate-300' }}">{{ $v ?: '·' }}</td>
                    @endfor
                    @php $tot = array_sum($c); @endphp
                    <td>{{ $c['P'] + $c['L'] }}</td><td>{{ $c['A'] }}</td><td>{{ $tot ? round(($c['P'] + $c['L']) / $tot * 100) : 0 }}%</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
