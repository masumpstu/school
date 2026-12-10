@extends('layouts.app')
@section('title', __('Payment History'))
@section('content')
<div class="card">
    <div class="card-h"><div class="flex items-center gap-2"><h3 class="font-semibold">{{ __('Payment History') }}</h3><span class="badge-green">{{ __('Total') }}: {{ money($total) }}</span></div>@include('partials.export-bar')</div>
    <form class="px-4 py-3 border-b grid grid-cols-2 md:grid-cols-6 gap-2 items-end no-print">
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <div><label class="label">{{ __('Method') }}</label><select name="method" class="input"><option value="">{{ __('All') }}</option>@foreach (enum_options('payment_method') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Receipt No') }}</th><th>{{ __('Date') }}</th><th>{{ __('Student') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Method') }}</th><th class="text-right">{{ __('Amount') }}</th><th>{{ __('Collected By') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr><td class="font-mono text-xs">{{ $p->receipt_no }}</td><td>{{ fmt_date($p->paid_at) }}</td><td>{{ $p->student?->name }}<div class="text-xs text-slate-400">{{ $p->student?->sid }}</div></td><td>{{ $p->branch?->name }}</td>
                <td>{{ __(enum_options('payment_method')[$p->method] ?? $p->method) }}</td><td class="text-right font-semibold">{{ money($p->amount, false) }}</td><td>{{ $p->collector?->name }}</td>
                <td class="text-right whitespace-nowrap no-export"><a href="{{ t_url('fees/receipt/'.$p->id) }}" class="btn-light btn-sm"><x-icon name="printer" class="w-4 h-4"/></a>
                    @if (auth()->user()->allows('fee_payments', 'delete'))<form method="POST" action="{{ t_url('fees/payments/'.$p->id) }}" class="inline" data-confirm="{{ __('Delete this payment? Invoices will become due again.') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $payments->links() }}</div>
</div>
@endsection
