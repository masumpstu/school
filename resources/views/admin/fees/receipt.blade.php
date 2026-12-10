@extends('layouts.print')
@section('title', __('Money Receipt'))
@section('noheader', true)
@section('wrap', 'max-w-3xl mx-auto p-4')
@section('content')
@php $inst = tenant(); $s = $payment->student; @endphp
@foreach ([__('Student Copy'), __('Office Copy')] as $copy)
<div class="border-2 border-slate-800 rounded-lg p-5 mb-6 relative {{ $loop->first ? '' : 'page-break-before' }}">
    <span class="absolute top-2 right-3 text-[10px] uppercase tracking-wide text-slate-500">{{ $copy }}</span>
    <div class="flex items-center gap-3 border-b-2 border-slate-800 pb-3">
        <img src="{{ $inst->logoUrl() }}" class="h-16 w-16 object-contain" alt="">
        <div class="flex-1 text-center">
            <div class="text-xl font-bold">{{ $inst->name }}</div>
            <div class="text-xs">{{ $inst->address }}</div>
            <div class="text-xs">{{ __('Phone') }}: {{ $inst->phone }} @if($inst->eiin) · EIIN: {{ $inst->eiin }} @endif</div>
        </div>
        <div class="w-16"></div>
    </div>
    <div class="text-center my-2"><span class="inline-block bg-slate-800 text-white px-4 py-0.5 rounded text-sm font-semibold">{{ __('Money Receipt') }}</span></div>
    <div class="grid grid-cols-2 gap-x-6 text-sm">
        <div>{{ __('Receipt No') }}: <b>{{ $payment->receipt_no }}</b></div><div class="text-right">{{ __('Date') }}: <b>{{ fmt_date($payment->paid_at, 'd-m-Y') }}</b></div>
        <div>{{ __('Student') }}: <b>{{ $s->name }}</b></div><div class="text-right">{{ __('Student ID') }}: <b>{{ $s->sid }}</b></div>
        <div>{{ __('Class') }}: <b>{{ $s->enrollment?->label() }}</b></div><div class="text-right">{{ __('Roll') }}: <b>{{ $s->enrollment?->roll }}</b></div>
    </div>
    <table class="w-full text-sm mt-3 border-collapse" border="1" cellpadding="5">
        <thead><tr class="bg-slate-100"><th class="text-left">#</th><th class="text-left">{{ __('Description') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
        <tbody>
        @foreach ($payment->items as $i => $it)
            <tr><td>{{ $i + 1 }}</td><td>{{ $it->invoice?->title }} <span class="text-xs text-slate-500">({{ $it->invoice?->items->pluck('title')->implode(', ') }})</span></td><td class="text-right">{{ money($it->amount, false) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot>
            @if ($payment->fine > 0)<tr><td colspan="2" class="text-right">{{ __('Fine') }}</td><td class="text-right">{{ money($payment->fine, false) }}</td></tr>@endif
            @if ($payment->discount > 0)<tr><td colspan="2" class="text-right">{{ __('Discount') }}</td><td class="text-right">- {{ money($payment->discount, false) }}</td></tr>@endif
            <tr class="font-bold"><td colspan="2" class="text-right">{{ __('Total Paid') }}</td><td class="text-right">{{ money($payment->amount) }}</td></tr>
        </tfoot>
    </table>
    <div class="grid grid-cols-2 text-sm mt-2">
        <div>{{ __('Payment Method') }}: {{ __(enum_options('payment_method')[$payment->method] ?? $payment->method) }} @if($payment->reference) ({{ $payment->reference }}) @endif</div>
        <div class="text-right">{{ __('Remaining Due') }}: <b>{{ money($s->totalDue()) }}</b></div>
    </div>
    <div class="flex justify-between items-end mt-10 text-sm">
        <div data-qr="{{ t_url('fees/receipt/'.$payment->id) }}" data-size="70" class="w-16 h-16"></div>
        <div class="text-center"><div class="border-t border-slate-600 w-40 pt-1">{{ __('Collected By') }}: {{ $payment->collector?->name }}</div></div>
    </div>
    @if ($inst->receipt_footer)<div class="mt-3 pt-2 border-t text-center text-xs text-slate-600">{{ $inst->receipt_footer }}</div>@endif
</div>
@endforeach
@endsection
