@extends('site.layout')
@section('title', __('Events'))
@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-5">
    @forelse ($events as $e)
        <div class="rounded-xl border overflow-hidden">@if($e->image)<img src="{{ upload_url($e->image) }}" class="h-44 w-full object-cover" alt="">@else<div class="h-44" style="background: {{ $e->eventType?->color ?? '#2563eb' }}"></div>@endif
            <div class="p-4"><div class="text-xs font-semibold text-primary">{{ fmt_date($e->start_date) }} @if($e->end_date && $e->end_date != $e->start_date)- {{ fmt_date($e->end_date) }}@endif · {{ $e->eventType?->name }}</div><div class="font-semibold text-lg">{{ $e->title }}</div><p class="text-sm text-slate-600 mt-1">{{ $e->description }}</p></div></div>
    @empty<p class="text-slate-400">{{ __('No upcoming events.') }}</p>@endforelse
</div>
<div class="mt-4">{{ $events->links() }}</div>
@endsection
