@extends('layouts.app')
@section('title', __('Login Deactivate'))
@section('content')
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ $type === 'parents' ? __('Parent Logins') : __('Employee Logins') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
    <form class="px-4 py-3 border-b flex flex-wrap gap-2 items-end no-print">
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="">{{ __('All') }}</option><option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option><option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option></select></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ $type === 'parents' ? __('Children') : __('Designation') }}</th><th>{{ __('Login ID') }}</th><th>{{ __('Last Login') }}</th><th>{{ __('Status') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ $type === 'parents' ? $r->displayName() : $r->name }}<div class="text-xs text-slate-400">{{ $type === 'parents' ? $r->primaryPhone() : $r->phone }}</div></td>
                <td class="text-sm">{{ $type === 'parents' ? $r->students->pluck('name')->implode(', ') : $r->designation?->name }}</td>
                <td class="font-mono text-xs">{{ $r->user?->login_id ?? '—' }}</td><td class="text-xs">{{ $r->user?->last_login_at?->diffForHumans() ?? __('Never') }}</td>
                <td>{!! $r->login_active ? '<span class="badge-green">'.__('Active').'</span>' : '<span class="badge-red">'.__('Inactive').'</span>' !!}</td>
                <td class="text-right no-export"><form method="POST" action="{{ t_url('logins/'.$type.'/'.$r->id.'/toggle') }}">@csrf<button class="btn-sm {{ $r->login_active ? 'btn-danger' : 'btn-success' }}">{{ $r->login_active ? __('Deactivate') : __('Activate') }}</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $rows->links() }}</div>
</div>
@endsection
