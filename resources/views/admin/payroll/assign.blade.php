@extends('layouts.app')
@section('title', __('Salary Assign'))
@section('content')
<form method="GET" class="card card-b mb-4 flex gap-2 items-end"><div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div><button class="btn-primary">{{ __('Filter') }}</button></form>
<form method="POST" action="{{ t_url('payroll/assign') }}" class="card">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('Assign salary template to employees') }}</h3><a href="{{ t_url('payroll/templates') }}" class="btn-light btn-sm">{{ __('Salary Template') }}</a></div>
    <table class="table"><thead><tr><th>{{ __('ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Designation') }}</th><th>{{ __('Salary Template') }}</th><th class="text-right">{{ __('Net') }}</th></tr></thead>
        <tbody>@foreach ($employees as $e)<tr><td class="text-xs font-mono">{{ $e->emp_id }}</td><td>{{ $e->name }}</td><td>{{ $e->designation?->name }}</td>
            <td><select name="template[{{ $e->id }}]" class="input"><option value="">{{ __('Not assigned') }}</option>@foreach ($templates as $t)<option value="{{ $t->id }}" @selected($e->salary_template_id === $t->id)>{{ $t->name }} ({{ money($t->net, false) }})</option>@endforeach</select></td>
            <td class="text-right">{{ $e->salaryTemplate ? money($e->salaryTemplate->net) : '—' }}</td></tr>@endforeach</tbody></table>
    <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
