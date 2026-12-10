@extends('layouts.app')
@section('title', __('Institutes'))
@section('content')
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Institutes') }}</h3><a href="{{ route('sa.institutes.create') }}" class="btn-primary btn-sm">+ {{ __('Add Institute') }}</a></div>
    <form class="px-4 py-3 border-b flex gap-2"><input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="{{ __('Search') }}"><select name="status" class="input w-auto"><option value="">{{ __('All') }}</option><option value="active">{{ __('Active') }}</option><option value="suspended">{{ __('Suspended') }}</option></select><button class="btn-primary">{{ __('Filter') }}</button></form>
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>{{ __('Institute') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Students') }}</th><th>SMS</th><th>{{ __('Trial / Expiry') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $i)
            <tr><td><div class="font-medium">{{ $i->name }}</div><a href="{{ url('/school/'.$i->slug) }}" target="_blank" class="text-xs text-primary">/school/{{ $i->slug }}</a> <span class="text-xs text-slate-400">· {{ $i->phone }}</span></td>
                <td>{{ $i->plan?->name }}</td><td>{{ $counts[$i->id] ?? 0 }}</td><td>{{ $i->sms_balance }}</td>
                <td class="text-xs">{{ $i->onTrial() ? __('Trial').' → ' : '' }}{{ fmt_date($i->expiresAt()) }} @if($i->isExpired())<span class="badge-red">{{ __('Expired') }}</span>@endif</td>
                <td><span class="{{ $i->status === 'active' ? 'badge-green' : 'badge-red' }}">{{ __(ucfirst($i->status)) }}</span></td>
                <td class="text-right whitespace-nowrap">
                    <form method="POST" action="{{ route('sa.institutes.extend', $i) }}" class="inline-flex gap-1">@csrf<input name="days" value="30" class="input py-1 w-16"><button class="btn-light btn-sm">+{{ __('days') }}</button></form>
                    <a href="{{ route('sa.institutes.login', $i) }}" class="btn-light btn-sm">{{ __('Login') }}</a>
                    <a href="{{ route('sa.institutes.edit', $i) }}" class="btn-light btn-sm"><x-icon name="edit" class="w-4 h-4"/></a>
                    <form method="POST" action="{{ route('sa.institutes.toggle', $i) }}" class="inline">@csrf<button class="btn-sm {{ $i->status === 'active' ? 'btn-danger' : 'btn-success' }}">{{ $i->status === 'active' ? __('Suspend') : __('Activate') }}</button></form>
                    <form method="POST" action="{{ route('sa.institutes.destroy', $i) }}" class="inline" data-confirm="{{ __('Delete this institute and ALL its data permanently?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
                </td></tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $rows->links() }}</div>
</div>
@endsection
