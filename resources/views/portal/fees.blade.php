@extends('layouts.app')
@section('title', __('Fees & Dues'))
@section('content')
@include('portal._child')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Total Billed') }}</div><div class="text-xl font-bold">{{ money($invoices->sum('total')) }}</div></div></div>
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Paid') }}</div><div class="text-xl font-bold text-emerald-600">{{ money($invoices->sum('paid')) }}</div></div></div>
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Due') }}</div><div class="text-xl font-bold text-red-600">{{ money($invoices->sum('due')) }}</div></div></div>
</div>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Invoices') }}</h3></div>
        <table class="table"><thead><tr><th>{{ __('Title') }}</th><th class="text-right">{{ __('Total') }}</th><th class="text-right">{{ __('Due') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse ($invoices as $i)<tr><td>{{ $i->title }}<div class="text-xs text-slate-400">{{ $i->items->pluck('title')->implode(', ') }}</div></td><td class="text-right">{{ money($i->total, false) }}</td><td class="text-right text-red-600">{{ money($i->due, false) }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:invoice_status'], $i->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table></div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Payments') }}</h3></div>
        <table class="table"><thead><tr><th>{{ __('Receipt No') }}</th><th>{{ __('Date') }}</th><th class="text-right">{{ __('Amount') }}</th><th></th></tr></thead>
        <tbody>@forelse ($payments as $p)<tr><td class="font-mono text-xs">{{ $p->receipt_no }}</td><td>{{ fmt_date($p->paid_at) }}</td><td class="text-right">{{ money($p->amount) }}</td><td class="text-right"><a href="{{ t_url('my/receipt/'.$p->id) }}" target="_blank" class="btn-light btn-sm"><x-icon name="download" class="w-4 h-4"/> {{ __('Receipt') }}</a></td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
