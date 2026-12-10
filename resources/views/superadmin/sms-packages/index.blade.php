@extends('layouts.app')
@section('title', __('SMS Packages'))
@section('content')
<div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('SMS Packages') }}</h3><a href="{{ route('sa.sms-packages.create') }}" class="btn-primary btn-sm">+ {{ __('Add') }}</a></div>
<table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Credits') }}</th><th>{{ __('Price') }}</th><th>{{ __('Per SMS') }}</th><th>{{ __('Active') }}</th><th></th></tr></thead>
<tbody>@foreach ($rows as $r)<tr><td>{{ $r->name }}</td><td>{{ number_format($r->credits) }}</td><td>{{ money($r->price) }}</td><td>{{ number_format($r->price / max(1, $r->credits), 2) }}</td><td>{{ $r->is_active ? '✓' : '' }}</td>
<td class="text-right"><a href="{{ route('sa.sms-packages.edit', $r) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-4 h-4"/></a><form method="POST" action="{{ route('sa.sms-packages.destroy', $r) }}" class="inline">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600">{{ __('Disable') }}</button></form></td></tr>@endforeach</tbody></table></div>
@endsection
