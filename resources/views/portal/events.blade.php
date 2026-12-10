@extends('layouts.app')
@section('title', __('Events & Notices'))
@section('content')
@include('portal._child')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Notice Board') }}</h3></div><div class="card-b divide-y">@forelse ($notices as $n)<div class="py-2"><div class="font-medium">{{ $n->title }}</div><div class="text-xs text-slate-500">{{ fmt_date($n->date) }}</div><p class="text-sm mt-1 whitespace-pre-line">{{ $n->body }}</p>@if($n->attachment)<a href="{{ upload_url($n->attachment) }}" class="text-primary text-xs underline" target="_blank">{{ __('Attachment') }}</a>@endif</div>@empty<p class="text-slate-400 text-sm">{{ __('No notice.') }}</p>@endforelse</div></div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Events') }}</h3></div><div class="card-b divide-y">@forelse ($events as $e)<div class="py-2"><div class="font-medium">{{ $e->title }}</div><div class="text-xs text-slate-500">{{ fmt_date($e->start_date) }} · {{ $e->eventType?->name }}</div><p class="text-sm mt-1">{{ $e->description }}</p></div>@empty<p class="text-slate-400 text-sm">{{ __('No upcoming events.') }}</p>@endforelse</div></div>
</div>
@endsection
