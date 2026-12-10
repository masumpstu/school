@extends('layouts.app')
@section('title', __('Plans'))
@section('content')
<div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Plans') }}</h3><a href="{{ route('sa.plans.create') }}" class="btn-primary btn-sm">+ {{ __('Add') }}</a></div>
<table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Price') }}</th><th>{{ __('Days') }}</th><th>{{ __('Max Students') }}</th><th>{{ __('Branches') }}</th><th>{{ __('Bonus SMS') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
<tbody>@foreach ($rows as $r)<tr><td>{{ $r->name }}</td><td>{{ money($r->price) }}</td><td>{{ $r->duration_days }}</td><td>{{ $r->max_students ?: '∞' }}</td><td>{{ $r->max_branches ?: '∞' }}</td><td>{{ $r->sms_bonus }}</td><td>{{ $r->is_active ? '✓' : '' }}</td>
<td class="text-right"><a href="{{ route('sa.plans.edit', $r) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-4 h-4"/></a><form method="POST" action="{{ route('sa.plans.destroy', $r) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form></td></tr>@endforeach</tbody></table></div>
@endsection
