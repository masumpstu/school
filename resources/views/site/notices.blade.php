@extends('site.layout')
@section('title', __('Notices'))
@section('content')
<div class="space-y-3 max-w-4xl">
    @forelse ($notices as $n)
        <a href="{{ t_url('notices/'.$n->id) }}" class="flex gap-4 rounded-lg border p-4 hover:shadow"><div class="w-16 text-center rounded-lg bg-primary text-white py-1 shrink-0"><div class="text-xl font-bold leading-none">{{ \Carbon\Carbon::parse($n->date)->format('d') }}</div><div class="text-[11px]">{{ \Carbon\Carbon::parse($n->date)->translatedFormat('M Y') }}</div></div><div><div class="font-semibold">{{ $n->title }}</div><p class="text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($n->body, 160) }}</p></div></a>
    @empty<p class="text-slate-400">{{ __('No notice.') }}</p>@endforelse
    {{ $notices->links() }}
</div>
@endsection
