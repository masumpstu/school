@extends('layouts.app')
@section('title', __('My Salary'))
@section('content')
<div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Salary Slips') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Month') }}</th><th>{{ __('Slip') }}</th><th class="text-right">{{ __('Net') }}</th><th></th></tr></thead>
    <tbody>@forelse ($rows as $r)<tr><td>{{ month_label($r->month) }}</td><td class="font-mono text-xs">{{ $r->slip_no }}</td><td class="text-right">{{ money($r->net) }}</td><td class="text-right"><a href="{{ t_url('payroll/slip/'.$r->id) }}" target="_blank" class="btn-light btn-sm">{{ __('Print') }}</a></td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
</div>
@endsection
