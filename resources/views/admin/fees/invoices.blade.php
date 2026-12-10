@extends('layouts.app')
@section('title', __('Fees Pay / Invoice'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-4" x-data="{tab:'gen'}">
    <div class="card xl:col-span-2">
        <div class="card-h">
            <div class="flex gap-1 text-sm">
                <button @click="tab='gen'" :class="tab==='gen'?'bg-primary text-white':'hover:bg-slate-100'" class="px-3 py-1.5 rounded-md">{{ __('Generate Monthly Invoices') }}</button>
                <button @click="tab='custom'" :class="tab==='custom'?'bg-primary text-white':'hover:bg-slate-100'" class="px-3 py-1.5 rounded-md">{{ __('Single Invoice') }}</button>
            </div>
        </div>
        @if (auth()->user()->allows('fee_invoices', 'create'))
        <form method="POST" action="{{ t_url('fees/invoices/generate') }}" class="card-b grid grid-cols-2 md:grid-cols-4 gap-3" x-show="tab==='gen'">
            @csrf
            <div><label class="label">{{ __('Month') }} *</label><input type="month" name="month" value="{{ now()->format('Y-m') }}" class="input" required></div>
            <div><label class="label">{{ __('Session') }}</label><select name="academic_session_id" class="input"><option value="">{{ __('Current') }}</option>@foreach ($opt['sessions'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['branches'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Class') }}</label><select name="school_class_id" class="input"><option value="">{{ __('All Classes') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('All') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Due Date') }}</label><input type="date" name="due_date" value="{{ now()->day(10)->toDateString() }}" class="input"></div>
            <div class="col-span-2 md:col-span-4">
                <label class="label">{{ __('Fee Types') }} *</label>
                <div class="flex flex-wrap gap-3">
                    @foreach ($feeTypes as $t)<label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" name="fee_type_ids[]" value="{{ $t->id }}" class="rounded" @checked($t->frequency === 'monthly')> {{ $t->name }} <span class="text-xs text-slate-400">({{ __(enum_options('frequency')[$t->frequency] ?? $t->frequency) }})</span></label>@endforeach
                    <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" name="transport" value="1" class="rounded"> {{ __('Transport Fee') }}</label>
                    <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" name="hostel" value="1" class="rounded"> {{ __('Hostel Fee') }}</label>
                </div>
                <p class="text-xs text-slate-400 mt-1">{{ __('Amount comes from Class Fee Setup; a student\'s own Monthly Fee overrides tuition. Already generated invoices are skipped.') }}</p>
            </div>
            <div class="col-span-2 md:col-span-4 text-right"><button class="btn-primary">{{ __('Generate Invoices') }}</button></div>
        </form>
        <form method="POST" action="{{ t_url('fees/invoices/custom') }}" class="card-b space-y-3" x-show="tab==='custom'" x-cloak x-data="{items:[{title:'',amount:''}]}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-1">@include('admin.resource.field', ['name' => 'student_id', 'f' => ['type' => 'rel:students', 'label' => 'Student', 'rules' => 'required', 'ajax' => true], 'value' => null, 'options' => []])</div>
                <div><label class="label">{{ __('Invoice Title') }} *</label><input name="title" class="input" required placeholder="{{ __('e.g. Exam Fee') }}"></div>
                <div><label class="label">{{ __('Due Date') }}</label><input type="date" name="due_date" class="input"></div>
            </div>
            <template x-for="(it, i) in items" :key="i">
                <div class="flex gap-2"><input :name="`items[${i}][title]`" x-model="it.title" class="input" placeholder="{{ __('Item') }}" required><input :name="`items[${i}][amount]`" x-model="it.amount" type="number" step="0.01" class="input w-40" placeholder="0.00" required><button type="button" class="btn-light" @click="items.splice(i,1)" x-show="items.length>1">&times;</button></div>
            </template>
            <div class="flex justify-between"><button type="button" class="btn-light btn-sm" @click="items.push({title:'',amount:''})">+ {{ __('Add Item') }}</button><button class="btn-primary">{{ __('Create Invoice') }}</button></div>
        </form>
        @endif
    </div>
    <div class="grid grid-cols-1 gap-3">
        <div class="stat"><div class="text-xs text-slate-500 w-24">{{ __('Total Billed') }}</div><div class="text-xl font-bold">{{ money($totals->total) }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500 w-24">{{ __('Paid') }}</div><div class="text-xl font-bold text-emerald-600">{{ money($totals->paid) }}</div></div>
        <div class="stat"><div class="text-xs text-slate-500 w-24">{{ __('Due') }}</div><div class="text-xl font-bold text-red-600">{{ money($totals->due) }}</div></div>
    </div>
</div>

<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Invoices') }}</h3>@include('partials.export-bar')</div>
    <form class="px-4 py-3 border-b grid grid-cols-2 md:grid-cols-6 gap-2 items-end no-print">
        <div><label class="label">{{ __('Month') }}</label><input type="month" name="month" value="{{ request('month') }}" class="input"></div>
        <div><label class="label">{{ __('Class') }}</label><select name="school_class_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['branches'] as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="">{{ __('All') }}</option>@foreach (enum_options('invoice_status') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Student') }}</th><th>{{ __('Class') }}</th><th>{{ __('Title') }}</th><th class="text-right">{{ __('Total') }}</th><th class="text-right">{{ __('Paid') }}</th><th class="text-right">{{ __('Due') }}</th><th>{{ __('Status') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($invoices as $i)
            <tr><td class="font-mono text-xs">{{ $i->invoice_no }}</td><td>{{ $i->student?->name }}<div class="text-xs text-slate-400">{{ $i->student?->sid }}</div></td><td>{{ $i->enrollment?->label() }}</td><td>{{ $i->title }}</td>
                <td class="text-right">{{ money($i->total, false) }}</td><td class="text-right text-emerald-600">{{ money($i->paid, false) }}</td><td class="text-right text-red-600">{{ money($i->due, false) }}</td>
                <td>{!! \App\Support\Fields::html(['type' => 'select:invoice_status'], $i->status, [], 'status') !!}</td>
                <td class="text-right whitespace-nowrap no-export">
                    @if ($i->due > 0)<a href="{{ t_url('fees/collect?student_id='.$i->student_id) }}" class="btn-success btn-sm">{{ __('Collect') }}</a>@endif
                    @if ($i->paid == 0 && auth()->user()->allows('fee_invoices', 'delete'))<form method="POST" action="{{ t_url('fees/invoices/'.$i->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
                </td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $invoices->links() }}</div>
</div>
@endsection
