@extends('layouts.app')
@section('title', __('Live Classes'))
@section('content')
@include('portal._child')
<div class="card"><table class="table"><thead><tr><th>{{ __('Time') }}</th><th>{{ __('Title') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
<tbody>@forelse ($rows as $l)<tr><td class="text-xs">{{ $l->start_at?->format('d M, h:i A') }}</td><td>{{ $l->title }}</td><td>{{ $l->subject?->name }}</td><td>{{ $l->employee?->name }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:live_status'], $l->status, [], 'status') !!}</td>
    <td class="text-right">@if(in_array($l->status, ['scheduled', 'live']))<a href="{{ $l->link }}" target="_blank" class="btn-primary btn-sm">{{ __('Join') }}</a>@endif</td></tr>
@empty<tr><td colspan="6" class="text-center text-slate-400 py-6">{{ __('No live class.') }}</td></tr>@endforelse</tbody></table></div>
@endsection
