@extends('layouts.print')
@section('title', __('Salary Slip').' - '.month_label($p->month))
@section('wrap', 'max-w-2xl mx-auto p-6')
@section('content')
@php $e = $p->employee; $t = $e->salaryTemplate; @endphp
<div class="grid grid-cols-2 gap-2 text-sm mt-4">
    <div>{{ __('Name') }}: <b>{{ $e->name }}</b></div><div class="text-right">{{ __('Slip No') }}: <b>{{ $p->slip_no }}</b></div>
    <div>{{ __('Employee ID') }}: <b>{{ $e->emp_id }}</b></div><div class="text-right">{{ __('Month') }}: <b>{{ month_label($p->month) }}</b></div>
    <div>{{ __('Designation') }}: <b>{{ $e->designation?->name }}</b></div><div class="text-right">{{ __('Payment Date') }}: <b>{{ fmt_date($p->paid_at) }}</b></div>
</div>
<div class="grid grid-cols-2 gap-4 mt-4 text-sm">
    <table class="w-full border-collapse" border="1" cellpadding="5"><thead><tr class="bg-slate-100"><th colspan="2">{{ __('Earnings') }}</th></tr></thead>
        <tbody><tr><td>{{ __('Basic Salary') }}</td><td class="text-right">{{ money($p->basic, false) }}</td></tr>
        @foreach ($t?->allowances ?? [] as $a)<tr><td>{{ $a['name'] }}</td><td class="text-right">{{ money($a['amount'], false) }}</td></tr>@endforeach
        @if($p->bonus > 0)<tr><td>{{ __('Bonus') }}</td><td class="text-right">{{ money($p->bonus, false) }}</td></tr>@endif
        <tr class="font-semibold"><td>{{ __('Total') }}</td><td class="text-right">{{ money($p->basic + $p->allowance + $p->bonus, false) }}</td></tr></tbody></table>
    <table class="w-full border-collapse" border="1" cellpadding="5"><thead><tr class="bg-slate-100"><th colspan="2">{{ __('Deductions') }}</th></tr></thead>
        <tbody>@foreach ($t?->deductions ?? [] as $a)<tr><td>{{ $a['name'] }}</td><td class="text-right">{{ money($a['amount'], false) }}</td></tr>@endforeach
        @if($p->advance_deduction > 0)<tr><td>{{ __('Advance Salary') }}</td><td class="text-right">{{ money($p->advance_deduction, false) }}</td></tr>@endif
        <tr class="font-semibold"><td>{{ __('Total') }}</td><td class="text-right">{{ money($p->deduction + $p->advance_deduction, false) }}</td></tr></tbody></table>
</div>
<div class="mt-4 rounded-lg bg-slate-100 p-3 flex justify-between font-bold"><span>{{ __('Net Payable') }}</span><span>{{ money($p->net) }}</span></div>
<div class="text-sm mt-1">{{ __('Payment Method') }}: {{ __(enum_options('payment_method')[$p->method] ?? $p->method) }}</div>
<div class="flex justify-between mt-16 text-sm"><div class="border-t w-40 text-center pt-1">{{ __('Employee Signature') }}</div><div class="border-t w-40 text-center pt-1">{{ __('Authorized Signature') }}</div></div>
@endsection
