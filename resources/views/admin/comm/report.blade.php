@extends('layouts.app')
@section('title', __('Delivery Report'))
@section('content')
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    @foreach (['sent' => 'text-emerald-600', 'queued' => 'text-amber-600', 'failed' => 'text-red-600'] as $k => $c)
        <div class="stat"><div><div class="text-xs text-slate-500">{{ __(ucfirst($k)) }}</div><div class="text-xl font-bold {{ $c }}">{{ $summary[$k]->c ?? 0 }}</div></div></div>
    @endforeach
    <div class="stat"><div><div class="text-xs text-slate-500">{{ __('Credits used') }}</div><div class="text-xl font-bold">{{ $summary['sent']->cr ?? 0 }}</div></div></div>
</div>
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Delivery Report') }}</h3>@include('partials.export-bar')</div>
    <form class="px-4 py-3 border-b grid grid-cols-2 md:grid-cols-7 gap-2 items-end no-print">
        <div class="md:col-span-2"><label class="label">{{ __('Campaign') }}</label><select name="campaign_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($campaigns as $id => $t)<option value="{{ $id }}" @selected(request('campaign_id') == $id)>{{ $t }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Channel') }}</label><select name="channel" class="input"><option value="">{{ __('All') }}</option><option value="sms" @selected(request('channel') === 'sms')>SMS</option><option value="email" @selected(request('channel') === 'email')>{{ __('Email') }}</option></select></div>
        <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="">{{ __('All') }}</option>@foreach (['sent', 'queued', 'failed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __(ucfirst($s)) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Recipient') }}</th><th>{{ __('Message') }}</th><th>{{ __('Credits') }}</th><th>{{ __('Status') }}</th><th>{{ __('Response') }}</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr><td class="text-xs whitespace-nowrap">{{ $l->created_at?->format('d M, h:i A') }}</td><td>{{ strtoupper($l->channel) }}</td><td>{{ $l->recipient }}<div class="text-xs text-slate-400">{{ $l->name }}</div></td><td class="text-xs max-w-md">{{ \Illuminate\Support\Str::limit($l->message, 120) }}</td><td>{{ $l->credits }}</td>
                <td><span class="{{ ['sent' => 'badge-green', 'failed' => 'badge-red'][$l->status] ?? 'badge-yellow' }}">{{ __(ucfirst($l->status)) }}</span></td><td class="text-xs text-slate-500 max-w-xs truncate">{{ $l->response }}</td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
