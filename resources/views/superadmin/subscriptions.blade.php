@extends('layouts.app')
@section('title', __('Subscriptions'))
@section('content')
<div class="card"><table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Institute') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Period') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Payment') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
<tbody>@forelse ($rows as $r)<tr><td>{{ fmt_date($r->created_at) }}</td><td>{{ $r->institute?->name }}</td><td>{{ $r->plan?->name }}</td><td class="text-xs">{{ fmt_date($r->starts_at) }} - {{ fmt_date($r->ends_at) }}</td><td>{{ money($r->amount) }}</td><td class="text-xs">{{ $r->payment_method }} · {{ $r->payment_ref }}</td>
<td>{!! \App\Support\Fields::html(['type' => 'select:approval'], $r->status, [], 'status') !!}</td>
<td class="text-right whitespace-nowrap">@if($r->status === 'pending')<form method="POST" action="{{ route('sa.subscriptions.status', [$r, 'approved']) }}" class="inline">@csrf<button class="btn-success btn-sm">{{ __('Approve') }}</button></form><form method="POST" action="{{ route('sa.subscriptions.status', [$r, 'rejected']) }}" class="inline">@csrf<button class="btn-danger btn-sm">{{ __('Reject') }}</button></form>@endif</td></tr>
@empty<tr><td colspan="8" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table><div class="px-4 py-3">{{ $rows->links() }}</div></div>
@endsection
