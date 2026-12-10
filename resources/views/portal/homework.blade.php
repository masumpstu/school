@extends('layouts.app')
@section('title', __('Homework'))
@section('content')
@include('portal._child')
<div class="card"><table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Homework') }}</th><th>{{ __('Submission') }}</th><th>{{ __('Evaluation') }}</th></tr></thead>
<tbody>@forelse ($rows as $h) @php $ev = $evals[$h->id] ?? null; @endphp
    <tr><td>{{ fmt_date($h->assign_date) }}</td><td>{{ $h->subject?->name }}</td><td><div class="font-medium">{{ $h->title }}</div><div class="text-xs text-slate-500">{{ $h->description }}</div>@if($h->attachment)<a href="{{ upload_url($h->attachment) }}" target="_blank" class="text-primary text-xs underline">{{ __('Attachment') }}</a>@endif</td><td>{{ fmt_date($h->submission_date) }}</td>
        <td>@if($ev)<span class="{{ $ev->status === 'complete' ? 'badge-green' : 'badge-yellow' }}">{{ __(ucfirst($ev->status)) }}</span> {{ $ev->marks }}@else<span class="text-slate-400">—</span>@endif</td></tr>
@empty<tr><td colspan="5" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
@if (method_exists($rows, 'links'))<div class="px-4 py-3">{{ $rows->links() }}</div>@endif</div>
@endsection
