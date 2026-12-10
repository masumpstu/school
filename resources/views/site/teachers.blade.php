@extends('site.layout')
@section('title', __('Teachers & Staff'))
@section('content')
<div class="grid grid-cols-2 md:grid-cols-4 gap-5">
    @foreach ($teachers as $t)
        <div class="rounded-xl border p-5 text-center hover:shadow"><img src="{{ $t->photoUrl() }}" class="w-28 h-28 rounded-full object-cover mx-auto" alt=""><div class="font-semibold mt-3">{{ $t->displayName() }}</div><div class="text-sm text-primary">{{ $t->designation?->name }}</div><div class="text-xs text-slate-500">{{ $t->department?->name }} {{ $t->qualification ? '· '.$t->qualification : '' }}</div></div>
    @endforeach
</div>
@endsection
