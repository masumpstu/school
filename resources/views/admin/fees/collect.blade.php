@extends('layouts.app')
@section('title', __('Fees Collect'))
@section('content')
<form class="card card-b mb-4 flex flex-wrap gap-3 items-end" method="GET">
    <div class="w-full max-w-md">@include('admin.resource.field', ['name' => 'student_id', 'f' => ['type' => 'rel:students', 'label' => 'Search Student', 'rules' => 'required', 'ajax' => true], 'value' => $student?->id, 'options' => []])</div>
    <button class="btn-primary">{{ __('Show Dues') }}</button>
</form>
@if ($student)
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card card-b">
        <div class="flex items-center gap-3">
            <img src="{{ $student->photoUrl() }}" class="w-16 h-16 rounded-full object-cover" alt="">
            <div><div class="font-bold">{{ $student->name }}</div><div class="text-sm text-slate-500">{{ $student->sid }} · {{ $student->enrollment?->label() }} · {{ __('Roll') }} {{ $student->enrollment?->roll }}</div><div class="text-sm text-slate-500">{{ $student->guardian?->displayName() }} · {{ $student->guardian?->primaryPhone() }}</div></div>
        </div>
        <div class="mt-4 rounded-lg bg-red-50 p-3 text-center"><div class="text-xs text-red-600">{{ __('Total Due') }}</div><div class="text-2xl font-bold text-red-700">{{ money($invoices->sum('due')) }}</div></div>
        @if ($recent->count())
            <h4 class="font-semibold mt-4 mb-1 text-sm">{{ __('Recent Payments') }}</h4>
            @foreach ($recent as $p)<a href="{{ t_url('fees/receipt/'.$p->id) }}" class="flex justify-between text-sm py-1 border-b border-dashed"><span>{{ $p->receipt_no }} · {{ fmt_date($p->paid_at) }}</span><span class="font-semibold">{{ money($p->amount) }}</span></a>@endforeach
        @endif
    </div>
    <form method="POST" action="{{ t_url('fees/collect') }}" class="card xl:col-span-2"
          x-data="{ pay: {{ json_encode($invoices->mapWithKeys(fn ($i) => [$i->id => (float) $i->due])) }}, discount: 0, fine: 0,
                    get total(){ return Object.values(this.pay).reduce((a,b)=>a+(parseFloat(b)||0),0) } }">
        @csrf
        <input type="hidden" name="student_id" value="{{ $student->id }}">
        <div class="card-h"><h3 class="font-semibold">{{ __('Unpaid Invoices') }}</h3></div>
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Details') }}</th><th class="text-right">{{ __('Due') }}</th><th class="text-right w-40">{{ __('Pay Now') }}</th></tr></thead>
            <tbody>
            @forelse ($invoices as $i)
                <tr><td class="text-xs font-mono">{{ $i->invoice_no }}<div class="font-sans text-slate-600">{{ $i->title }}</div></td>
                    <td class="text-xs text-slate-500">@foreach ($i->items as $it){{ $it->title }}: {{ money($it->amount, false) }}@if(!$loop->last), @endif @endforeach</td>
                    <td class="text-right text-red-600 font-semibold">{{ money($i->due, false) }}</td>
                    <td><input type="number" step="0.01" min="0" max="{{ $i->due }}" name="pay[{{ $i->id }}]" x-model="pay[{{ $i->id }}]" class="input text-right"></td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No due. All clear!') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if ($invoices->count())
        <div class="card-b grid grid-cols-2 md:grid-cols-4 gap-3 border-t">
            <div><label class="label">{{ __('Discount') }}</label><input type="number" step="0.01" min="0" name="discount" x-model="discount" class="input"></div>
            <div><label class="label">{{ __('Fine') }}</label><input type="number" step="0.01" min="0" name="fine" x-model="fine" class="input"></div>
            <div><label class="label">{{ __('Payment Method') }}</label><select name="method" class="input">@foreach (enum_options('payment_method') as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Account') }}</label><select name="account_id" class="input"><option value="">{{ __('Auto') }}</option>@foreach ($accounts as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Reference / Trx ID') }}</label><input name="reference" class="input"></div>
            <div><label class="label">{{ __('Date') }}</label><input type="date" name="paid_at" value="{{ now()->toDateString() }}" class="input"></div>
            <div class="col-span-2"><label class="label">{{ __('Note') }}</label><input name="note" class="input"></div>
        </div>
        <div class="px-4 py-3 border-t flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="send_sms" value="1" class="rounded"> {{ __('Send SMS confirmation to guardian') }}</label>
            <div class="flex items-center gap-4">
                <div class="text-right"><div class="text-xs text-slate-500">{{ __('Collect Amount') }}</div><div class="text-xl font-bold text-emerald-600">Tk <span x-text="total.toFixed(2)"></span></div></div>
                <button class="btn-success px-6">{{ __('Collect & Print Receipt') }}</button>
            </div>
        </div>
        @endif
    </form>
</div>
@endif
@endsection
