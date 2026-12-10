@extends('site.layout')
@section('title', __('Gallery'))
@section('content')
<div class="grid grid-cols-2 md:grid-cols-4 gap-3" x-data="{ open: null }">
    @foreach ($images as $g)<button @click="open='{{ upload_url($g->image) }}'"><img src="{{ upload_url($g->image) }}" class="rounded-lg h-44 w-full object-cover" alt="{{ $g->title }}"><div class="text-xs text-slate-500 mt-1 text-left">{{ $g->title }}</div></button>@endforeach
    <div x-show="open" x-cloak @click="open=null" class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"><img :src="open" class="max-h-full max-w-full rounded-lg" alt=""></div>
    @if ($images->isEmpty())<p class="text-slate-400">{{ __('No photo yet.') }}</p>@endif
</div>
@endsection
