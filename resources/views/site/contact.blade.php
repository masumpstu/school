@extends('site.layout')
@section('title', __('Contact'))
@section('content')
@php $inst = tenant(); @endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="space-y-2"><div class="text-xl font-bold">{{ $inst->name }}</div><p>{{ $inst->address }} {{ $inst->post_office ? ', '.$inst->post_office : '' }} {{ $inst->postal_code ? '- '.$inst->postal_code : '' }}</p>
        <p>{{ __('Phone') }}: {{ $inst->phone }} {{ $inst->alt_phone ? ', '.$inst->alt_phone : '' }}</p><p>{{ __('Hotline') }}: {{ $w['hotline'] ?? $inst->phone }}</p><p>{{ __('Email') }}: {{ $inst->email }}</p>@if($inst->eiin)<p>EIIN: {{ $inst->eiin }}</p>@endif</div>
    @if (!empty($w['map_embed']))<iframe src="{{ $w['map_embed'] }}" class="w-full h-80 rounded-xl border" loading="lazy"></iframe>@endif
</div>
@endsection
