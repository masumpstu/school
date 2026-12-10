@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach ($stats as [$label, $value, $icon])
        <div class="stat"><div class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center"><x-icon :name="$icon"/></div><div><div class="text-xs text-slate-500">{{ $label }}</div><div class="text-xl font-bold">{{ $value }}</div></div></div>
    @endforeach
</div>
@include('admin.partials.notice-events')
@endsection
