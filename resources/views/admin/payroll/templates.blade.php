@extends('layouts.app')
@section('title', __('Salary Template'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-5 gap-4">
    <form method="POST" action="{{ t_url('payroll/templates') }}" class="card xl:col-span-2"
          x-data="{ basic: {{ (float) ($edit->basic ?? 0) }}, al: @js($edit->allowances ?? [['name' => 'House Rent', 'amount' => ''], ['name' => 'Medical', 'amount' => '']]), de: @js($edit->deductions ?? [['name' => 'Provident Fund', 'amount' => '']]),
                    sum(a){ return a.reduce((s,r)=>s+(parseFloat(r.amount)||0),0) } }">
        @csrf
        @if ($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
        <div class="card-h"><h3 class="font-semibold">{{ $edit ? __('Edit') : __('New') }} {{ __('Salary Template') }}</h3></div>
        <div class="card-b space-y-3">
            <div><label class="label">{{ __('Template Name') }} *</label><input name="name" value="{{ $edit->name ?? '' }}" class="input" required placeholder="{{ __('e.g. Senior Teacher') }}"></div>
            <div><label class="label">{{ __('Basic Salary') }} *</label><input type="number" step="0.01" name="basic" x-model="basic" class="input" required></div>
            <div><div class="flex justify-between"><label class="label">{{ __('Allowances') }}</label><button type="button" class="text-xs text-primary" @click="al.push({name:'',amount:''})">+ {{ __('Add') }}</button></div>
                <template x-for="(r,i) in al" :key="'a'+i"><div class="flex gap-2 mb-1"><input :name="`allowances[${i}][name]`" x-model="r.name" class="input" placeholder="{{ __('Name') }}"><input :name="`allowances[${i}][amount]`" x-model="r.amount" type="number" step="0.01" class="input w-32" placeholder="0"><button type="button" class="btn-light" @click="al.splice(i,1)">&times;</button></div></template></div>
            <div><div class="flex justify-between"><label class="label">{{ __('Deductions') }}</label><button type="button" class="text-xs text-primary" @click="de.push({name:'',amount:''})">+ {{ __('Add') }}</button></div>
                <template x-for="(r,i) in de" :key="'d'+i"><div class="flex gap-2 mb-1"><input :name="`deductions[${i}][name]`" x-model="r.name" class="input" placeholder="{{ __('Name') }}"><input :name="`deductions[${i}][amount]`" x-model="r.amount" type="number" step="0.01" class="input w-32" placeholder="0"><button type="button" class="btn-light" @click="de.splice(i,1)">&times;</button></div></template></div>
            <div class="rounded-lg bg-slate-50 p-3 text-sm grid grid-cols-3 text-center">
                <div><div class="text-xs text-slate-500">{{ __('Gross') }}</div><div class="font-bold" x-text="(parseFloat(basic||0)+sum(al)).toFixed(2)"></div></div>
                <div><div class="text-xs text-slate-500">{{ __('Deduction') }}</div><div class="font-bold text-red-600" x-text="sum(de).toFixed(2)"></div></div>
                <div><div class="text-xs text-slate-500">{{ __('Net') }}</div><div class="font-bold text-emerald-600" x-text="(parseFloat(basic||0)+sum(al)-sum(de)).toFixed(2)"></div></div>
            </div>
            <div class="flex justify-end gap-2">@if($edit)<a href="{{ t_url('payroll/templates') }}" class="btn-light">{{ __('Cancel') }}</a>@endif<button class="btn-primary">{{ __('Save') }}</button></div>
        </div>
    </form>
    <div class="card xl:col-span-3">
        <div class="card-h"><h3 class="font-semibold">{{ __('Templates') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
        <table class="table" id="data-table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Basic') }}</th><th>{{ __('Allowances') }}</th><th>{{ __('Deductions') }}</th><th>{{ __('Net') }}</th><th class="no-export"></th></tr></thead>
            <tbody>@forelse ($templates as $t)<tr><td class="font-medium">{{ $t->name }}</td><td>{{ money($t->basic, false) }}</td><td class="text-xs">@foreach ($t->allowances ?? [] as $a){{ $a['name'] }}: {{ $a['amount'] }}<br>@endforeach</td><td class="text-xs">@foreach ($t->deductions ?? [] as $a){{ $a['name'] }}: {{ $a['amount'] }}<br>@endforeach</td><td class="font-semibold">{{ money($t->net, false) }}</td>
                <td class="text-right whitespace-nowrap no-export"><a href="{{ t_url('payroll/templates?edit='.$t->id) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-4 h-4"/></a><form method="POST" action="{{ t_url('payroll/templates/'.$t->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form></td></tr>
            @empty<tr><td colspan="6" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
    </div>
</div>
@endsection
