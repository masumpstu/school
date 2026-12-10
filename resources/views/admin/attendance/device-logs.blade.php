@extends('layouts.app')
@section('title', __('Device Punch Logs'))
@section('content')
<div class="card mb-4 card-b text-sm text-slate-600 space-y-1">
    <div class="font-semibold text-slate-800">{{ __('ZKTeco device setup (ADMS / Cloud push)') }}</div>
    <p>{{ __('On the device go to Comm → Cloud Server Setting (ADMS) and set:') }} <b>{{ __('Server Address') }}</b> = <code class="bg-slate-100 px-1">{{ request()->getHost() }}</code>, <b>{{ __('Port') }}</b> = <code class="bg-slate-100 px-1">{{ request()->getPort() }}</code>, {{ __('HTTPS off/on as your site.') }}</p>
    <p>{{ __('Then add the device here with the same Serial Number. Punches are pushed to the server automatically and converted to attendance.') }}</p>
    <div class="flex flex-wrap gap-2 pt-1">@foreach ($devices as $d)<span class="badge-gray">{{ $d->name }} · {{ $d->serial }} · {{ __('Last Connection') }}: {{ $d->last_connected_at ? $d->last_connected_at->diffForHumans() : __('Never') }}</span>@endforeach</div>
</div>
<div class="card">
    <form class="card-h"><h3 class="font-semibold">{{ __('Punch Logs') }}</h3><div class="flex gap-2"><input type="date" name="date" value="{{ request('date') }}" class="input"><input name="pin" value="{{ request('pin') }}" class="input w-32" placeholder="PIN"><button class="btn-primary btn-sm">{{ __('Filter') }}</button></div></form>
    <table class="table"><thead><tr><th>{{ __('Device') }}</th><th>PIN</th><th>{{ __('Time') }}</th><th>{{ __('Processed') }}</th></tr></thead>
        <tbody>@forelse ($logs as $l)<tr><td>{{ $l->device?->name }}</td><td>{{ $l->pin }}</td><td>{{ $l->punched_at?->format('d-m-Y h:i:s A') }}</td><td>{{ $l->processed ? '✓' : '' }}</td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
    <div class="px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
