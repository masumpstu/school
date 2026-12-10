@extends('layouts.app')
@section('title', __('Add').' '.__($c['title']))
@section('content')
<form method="POST" action="{{ t_url('inventory/'.$type) }}" class="card"
      x-data="{ products: @js($products->keyBy('id')), items: [{product_id:'', qty:1, price:0}], issueTo: 'employee',
                setPrice(it){ const p = this.products[it.product_id]; if(p) it.price = parseFloat({{ $type === 'purchases' ? 'p.purchase_price' : 'p.sale_price' }}) || 0; },
                get total(){ return this.items.reduce((s,i)=>s+(parseFloat(i.qty)||0)*(parseFloat(i.price)||0),0) } }">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('Add') }} {{ __($c['title']) }}</h3><a href="{{ t_url('inventory/'.$type) }}" class="btn-light btn-sm">{{ __('Back to list') }}</a></div>
    <div class="card-b grid grid-cols-1 md:grid-cols-4 gap-3">
        <div><label class="label">{{ __('Date') }} *</label><input type="date" name="date" value="{{ now()->toDateString() }}" class="input" required></div>
        @if ($type === 'purchases')
            <div><label class="label">{{ __('Supplier') }}</label><select name="supplier_id" class="input"><option value="">—</option>@foreach ($suppliers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Store') }}</label><select name="store_id" class="input"><option value="">—</option>@foreach ($stores as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
        @elseif ($type === 'sales')
            <div><label class="label">{{ __('Customer') }}</label><select name="customer_id" class="input"><option value="">{{ __('Walk-in') }}</option>@foreach ($customers as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
        @else
            <div><label class="label">{{ __('Issue To') }}</label><select name="issue_to" x-model="issueTo" class="input"><option value="employee">{{ __('Employee') }}</option><option value="student">{{ __('Student') }}</option></select></div>
            <div x-show="issueTo==='employee'">@include('admin.resource.field', ['name' => 'employee_id', 'f' => ['type' => 'rel:employees', 'label' => 'Employee', 'ajax' => true], 'value' => null, 'options' => []])</div>
            <div x-show="issueTo==='student'">@include('admin.resource.field', ['name' => 'student_id', 'f' => ['type' => 'rel:students', 'label' => 'Student', 'ajax' => true], 'value' => null, 'options' => []])</div>
            <div><label class="label">{{ __('Return Date') }}</label><input type="date" name="return_date" class="input"></div>
        @endif
        <div class="md:col-span-2"><label class="label">{{ __('Note') }}</label><input name="note" class="input"></div>
    </div>
    <div class="px-4"><table class="table">
        <thead><tr><th>{{ __('Product') }}</th><th class="w-32">{{ __('Quantity') }}</th>@if($type !== 'issues')<th class="w-36">{{ __('Price') }}</th><th class="w-36 text-right">{{ __('Total') }}</th>@endif<th class="w-10"></th></tr></thead>
        <tbody>
            <template x-for="(it, i) in items" :key="i">
                <tr>
                    <td><select :name="`items[${i}][product_id]`" x-model="it.product_id" @change="setPrice(it)" class="input" required><option value="">{{ __('Select') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ __('Stock') }}: {{ $p->stock + 0 }})</option>@endforeach</select></td>
                    <td><input type="number" step="0.01" min="0.01" :name="`items[${i}][qty]`" x-model="it.qty" class="input" required></td>
                    @if($type !== 'issues')<td><input type="number" step="0.01" min="0" :name="`items[${i}][price]`" x-model="it.price" class="input" required></td><td class="text-right" x-text="((parseFloat(it.qty)||0)*(parseFloat(it.price)||0)).toFixed(2)"></td>@endif
                    <td><button type="button" class="btn-light btn-sm" @click="items.splice(i,1)" x-show="items.length>1">&times;</button></td>
                </tr>
            </template>
        </tbody>
    </table>
    <button type="button" class="btn-light btn-sm mt-2" @click="items.push({product_id:'', qty:1, price:0})">+ {{ __('Add Item') }}</button></div>
    <div class="px-4 py-3 border-t mt-3 flex flex-wrap justify-end items-end gap-4">
        @if ($type !== 'issues')
            <div class="text-right"><div class="text-xs text-slate-500">{{ __('Grand Total') }}</div><div class="text-xl font-bold">Tk <span x-text="total.toFixed(2)"></span></div></div>
            <div><label class="label">{{ __('Paid Amount') }}</label><input type="number" step="0.01" name="paid" :placeholder="total.toFixed(2)" class="input w-40"></div>
        @endif
        <button class="btn-primary px-6">{{ __('Save') }}</button>
    </div>
</form>
@endsection
