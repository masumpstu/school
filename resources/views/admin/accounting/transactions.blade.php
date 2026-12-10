@extends('layouts.app')
@section('title', __('All Transactions'))
@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    @foreach ($accounts as $a)
        <div class="stat"><div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center"><x-icon name="bank"/></div><div><div class="text-xs text-slate-500">{{ $a->name }}</div><div class="font-bold">{{ money($a->balance) }}</div></div></div>
    @endforeach
</div>
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Ledger') }}</h3>@include('partials.export-bar')</div>
    <form class="px-4 py-3 border-b grid grid-cols-2 md:grid-cols-7 gap-2 items-end no-print">
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
        <div><label class="label">{{ __('Account') }}</label><select name="account_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Type') }}</label><select name="type" class="input"><option value="">{{ __('All') }}</option><option value="deposit" @selected(request('type') === 'deposit')>{{ __('Deposit') }}</option><option value="expense" @selected(request('type') === 'expense')>{{ __('Expense') }}</option></select></div>
        <div><label class="label">{{ __('Voucher Head') }}</label><select name="voucher_head_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($heads as $id => $n)<option value="{{ $id }}" @selected(request('voucher_head_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Account') }}</th><th>{{ __('Voucher Head') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Note') }}</th><th class="text-right">{{ __('Deposit') }}</th><th class="text-right">{{ __('Expense') }}</th><th class="text-right">{{ __('Balance') }}</th></tr></thead>
        <tbody>
        @php $bal = $opening; @endphp
        @if (request('account_id'))<tr class="bg-slate-50"><td colspan="7" class="font-semibold">{{ __('Opening Balance') }}</td><td class="text-right font-semibold">{{ money($opening, false) }}</td></tr>@endif
        @forelse ($rows as $t)
            @php $bal += $t->type === 'deposit' ? $t->amount : -$t->amount; @endphp
            <tr><td>{{ fmt_date($t->date) }}</td><td>{{ $t->account?->name }}</td><td>{{ $t->voucherHead?->name }} @if($t->source_type)<span class="badge-gray">{{ __('Auto') }}</span>@endif</td><td class="text-xs">{{ $t->reference }}</td><td class="text-xs">{{ \Illuminate\Support\Str::limit($t->note, 40) }}</td>
                <td class="text-right text-emerald-600">{{ $t->type === 'deposit' ? money($t->amount, false) : '' }}</td><td class="text-right text-red-600">{{ $t->type === 'expense' ? money($t->amount, false) : '' }}</td><td class="text-right">{{ money($bal, false) }}</td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr class="font-semibold bg-slate-50"><td colspan="5" class="text-right">{{ __('Total') }}</td><td class="text-right text-emerald-700">{{ money($rows->where('type', 'deposit')->sum('amount'), false) }}</td><td class="text-right text-red-700">{{ money($rows->where('type', 'expense')->sum('amount'), false) }}</td><td></td></tr></tfoot>
    </table></div>
</div>
@endsection
