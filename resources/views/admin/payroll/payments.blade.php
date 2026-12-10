@extends('layouts.app')
@section('title', __('Salary Payment'))
@section('content')
<form method="GET" class="card card-b mb-4 flex flex-wrap gap-2 items-end">
    <div><label class="label">{{ __('Month') }}</label><input type="month" name="month" value="{{ $month }}" class="input"></div>
    <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <button class="btn-primary">{{ __('Load') }}</button>
</form>
<form method="POST" action="{{ t_url('payroll/payments') }}" class="card">
    @csrf <input type="hidden" name="month" value="{{ $month }}">
    <div class="card-h"><h3 class="font-semibold">{{ __('Salary for') }} {{ month_label($month) }}</h3>@include('partials.export-bar')</div>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th class="no-export"><input type="checkbox" data-check-all=".pay-check" class="rounded"></th><th>{{ __('Name') }}</th><th>{{ __('Template') }}</th><th class="text-right">{{ __('Gross') }}</th><th class="text-right">{{ __('Deduction') }}</th><th class="text-right">{{ __('Advance') }}</th><th>{{ __('Bonus') }}</th><th class="text-right">{{ __('Net') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>
        @foreach ($employees as $e) @php $p = $paid[$e->id] ?? null; $t = $e->salaryTemplate; $adv = (float) ($advances[$e->id] ?? 0); @endphp
            <tr><td class="no-export">@if(!$p && $t)<input type="checkbox" name="employee_ids[]" value="{{ $e->id }}" class="pay-check rounded">@endif</td>
                <td>{{ $e->name }}<div class="text-xs text-slate-400">{{ $e->emp_id }} · {{ $e->designation?->name }}</div></td><td>{{ $t?->name ?? '—' }}</td>
                <td class="text-right">{{ $t ? money($t->gross, false) : '' }}</td><td class="text-right text-red-600">{{ $t ? money($t->deductionTotal(), false) : '' }}</td><td class="text-right text-amber-600">{{ $p ? money($p->advance_deduction, false) : ($adv ? money($adv, false) : '') }}</td>
                <td>@if(!$p && $t)<input type="number" step="0.01" name="bonus[{{ $e->id }}]" class="input w-24 py-1" placeholder="0">@else{{ $p?->bonus > 0 ? money($p->bonus, false) : '' }}@endif</td>
                <td class="text-right font-semibold">{{ $p ? money($p->net, false) : ($t ? money(max(0, $t->net - $adv), false) : '') }}</td>
                <td>@if($p)<a href="{{ t_url('payroll/slip/'.$p->id) }}" target="_blank" class="badge-green">{{ __('Paid') }} · {{ __('Slip') }}</a>@elseif(!$t)<span class="badge-gray">{{ __('No template') }}</span>@else<span class="badge-red">{{ __('Unpaid') }}</span>@endif</td></tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-b border-t grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
        <div><label class="label">{{ __('Payment Method') }}</label><select name="method" class="input">@foreach (enum_options('payment_method') as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Account') }}</label><select name="account_id" class="input"><option value="">{{ __('Auto') }}</option>@foreach ($accounts as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Date') }}</label><input type="date" name="paid_at" value="{{ now()->toDateString() }}" class="input"></div>
        <button class="btn-primary">{{ __('Pay Selected') }}</button>
    </div>
</form>
<div class="card mt-4"><div class="card-h"><h3 class="font-semibold">{{ __('Recent Payments') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Slip') }}</th><th>{{ __('Employee') }}</th><th>{{ __('Month') }}</th><th class="text-right">{{ __('Net') }}</th><th></th></tr></thead>
    <tbody>@foreach ($history as $h)<tr><td class="font-mono text-xs">{{ $h->slip_no }}</td><td>{{ $h->employee?->name }}</td><td>{{ month_label($h->month) }}</td><td class="text-right">{{ money($h->net) }}</td>
        <td class="text-right whitespace-nowrap"><a href="{{ t_url('payroll/slip/'.$h->id) }}" target="_blank" class="btn-light btn-sm"><x-icon name="printer" class="w-4 h-4"/></a>@if(auth()->user()->allows('salary_payments', 'delete'))<form method="POST" action="{{ t_url('payroll/payments/'.$h->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td></tr>@endforeach</tbody></table>
</div>
@endsection
