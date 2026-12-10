@extends('layouts.app')
@section('title', __($c['title']))
@section('content')
@if ($lowStock->count())
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800">{{ __('Low stock') }}: @foreach ($lowStock as $p){{ $p->name }} ({{ $p->stock + 0 }})@if(!$loop->last), @endif @endforeach</div>
@endif
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __($c['title']) }}</h3>
        <div class="flex gap-2">@include('partials.export-bar', ['noExcel' => true])@if(auth()->user()->allows($type, 'create'))<a href="{{ t_url('inventory/'.$type.'/create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4"/> {{ __('Add New') }}</a>@endif</div></div>
    <form class="px-4 py-3 border-b flex gap-2 items-end no-print"><div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div><div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div><button class="btn-primary">{{ __('Filter') }}</button></form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Date') }}</th>@if($type !== 'issues')<th>{{ __('Invoice') }}</th><th>{{ $type === 'purchases' ? __('Supplier') : __('Customer') }}</th><th class="text-right">{{ __('Total') }}</th><th class="text-right">{{ __('Paid') }}</th>@else<th>{{ __('Issue To') }}</th><th>{{ __('Person') }}</th><th>{{ __('Return Date') }}</th>@endif<th>{{ __('Note') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ fmt_date($r->date) }}</td>
                @if ($type !== 'issues')<td class="font-mono text-xs">{{ $r->invoice_no }}</td><td>{{ $party[$type === 'purchases' ? $r->supplier_id : $r->customer_id] ?? '—' }}</td><td class="text-right">{{ money($r->total, false) }}</td><td class="text-right">{{ money($r->paid, false) }}</td>
                @else<td>{{ __(ucfirst($r->issue_to)) }}</td><td>{{ $r->issue_to === 'employee' ? ($emp[$r->employee_id] ?? '') : ($stu[$r->student_id] ?? '') }}</td><td>{{ fmt_date($r->return_date) }}</td>@endif
                <td class="text-xs">{{ $r->note }}</td>
                <td class="text-right whitespace-nowrap no-export"><a href="{{ t_url('inventory/'.$type.'/'.$r->id) }}" class="btn-light btn-sm"><x-icon name="eye" class="w-4 h-4"/></a>
                    @if(auth()->user()->allows($type, 'delete'))<form method="POST" action="{{ t_url('inventory/'.$type.'/'.$r->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $rows->links() }}</div>
</div>
@endsection
