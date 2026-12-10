@extends('layouts.print')
@section('title', __($c['title']).' '.($doc->invoice_no ?? '#'.$doc->id))
@section('content')
<div class="grid grid-cols-2 text-sm mt-4"><div>{{ __('Date') }}: <b>{{ fmt_date($doc->date) }}</b></div><div class="text-right">{{ $type === 'purchases' ? __('Supplier') : ($type === 'sales' ? __('Customer') : __('Issued To')) }}: <b>{{ $party ?? '—' }}</b></div></div>
<table class="w-full text-sm mt-3 border-collapse" border="1" cellpadding="5">
    <thead class="bg-slate-100"><tr><th>#</th><th class="text-left">{{ __('Product') }}</th><th>{{ __('Quantity') }}</th>@if($type !== 'issues')<th>{{ __('Price') }}</th><th class="text-right">{{ __('Total') }}</th>@endif</tr></thead>
    <tbody>@foreach ($items as $i => $it)<tr><td>{{ $i + 1 }}</td><td>{{ $products[$it->product_id] ?? '' }}</td><td class="text-center">{{ $it->qty + 0 }}</td>@if($type !== 'issues')<td class="text-right">{{ money($it->price, false) }}</td><td class="text-right">{{ money($it->total, false) }}</td>@endif</tr>@endforeach</tbody>
    @if ($type !== 'issues')<tfoot><tr class="font-semibold"><td colspan="4" class="text-right">{{ __('Total') }}</td><td class="text-right">{{ money($doc->total) }}</td></tr><tr><td colspan="4" class="text-right">{{ __('Paid') }}</td><td class="text-right">{{ money($doc->paid) }}</td></tr></tfoot>@endif
</table>
@if ($doc->note)<p class="text-sm mt-2">{{ __('Note') }}: {{ $doc->note }}</p>@endif
@endsection
