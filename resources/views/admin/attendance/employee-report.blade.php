@extends('layouts.app')
@section('title', __('Employee Attendance Report'))
@section('content')
<form class="card card-b mb-4 flex flex-wrap gap-2 items-end">
    <div><label class="label">{{ __('Month') }}</label><input type="month" name="month" value="{{ $month }}" class="input"></div>
    <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <button class="btn-primary">{{ __('Show Report') }}</button>
</form>
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ month_label($month) }}</h3>@include('partials.export-bar')</div>
    <div class="overflow-x-auto"><table class="table text-xs" id="data-table">
        <thead><tr><th>{{ __('Name') }}</th>@for ($d = 1; $d <= $days; $d++)<th class="px-1 text-center">{{ $d }}</th>@endfor<th>P</th><th>L</th><th>A</th><th>LV</th></tr></thead>
        <tbody>
        @foreach ($employees as $e)
            @php $c = ['P' => 0, 'L' => 0, 'A' => 0, 'LV' => 0]; @endphp
            <tr><td class="whitespace-nowrap">{{ $e->name }}</td>
                @for ($d = 1; $d <= $days; $d++) @php $v = $grid[$e->id][$d] ?? ''; if ($v) $c[$v]++; @endphp
                    <td class="px-1 text-center font-semibold {{ ['P' => 'text-emerald-600', 'L' => 'text-amber-600', 'A' => 'text-red-600', 'LV' => 'text-sky-600'][$v] ?? 'text-slate-300' }}">{{ $v ?: '·' }}</td>
                @endfor
                <td>{{ $c['P'] }}</td><td>{{ $c['L'] }}</td><td>{{ $c['A'] }}</td><td>{{ $c['LV'] }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endsection
