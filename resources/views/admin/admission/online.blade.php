@extends('layouts.app')
@section('title', __('Online Admission'))
@section('content')
<div class="card">
    <div class="card-h">
        <h2 class="font-semibold">{{ __('Online Admission Applications') }}</h2>
        <div class="flex gap-2">@include('partials.export-bar', ['noExcel' => true])<a href="{{ t_url('admission') }}" target="_blank" class="btn-light btn-sm">{{ __('Public Form') }}</a></div>
    </div>
    <form class="px-4 py-3 border-b flex flex-wrap gap-2 items-end no-print">
        <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="">{{ __('All') }}</option>@foreach (enum_options('approval') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($l) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Application No') }}</th><th>{{ __('Name') }}</th><th>{{ __('Class') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th class="no-export"></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td class="font-mono text-xs">{{ $r->application_no }}</td><td>{{ $r->name }}</td><td>{{ $r->schoolClass?->name }}</td><td>{{ $r->phone }}</td><td>{{ fmt_date($r->created_at) }}</td>
                <td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $r->status, [], 'status') !!}</td>
                <td class="text-right whitespace-nowrap no-export">
                    <a href="{{ t_url('admission/online/'.$r->id) }}" class="btn-light btn-sm">{{ __('View') }}</a>
                    @if ($r->status === 'pending')
                        <form method="POST" action="{{ t_url('admission/online/'.$r->id.'/approve') }}" class="inline">@csrf<button class="btn-success btn-sm">{{ __('Approve') }}</button></form>
                        <form method="POST" action="{{ t_url('admission/online/'.$r->id.'/reject') }}" class="inline" data-confirm="{{ __('Reject this application?') }}">@csrf<button class="btn-danger btn-sm">{{ __('Reject') }}</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="7" class="text-center text-slate-400 py-8">{{ __('No data found.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $rows->links() }}</div>
</div>
@endsection
