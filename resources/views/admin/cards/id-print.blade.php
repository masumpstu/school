@extends('layouts.print')
@section('title', __('ID Cards'))
@section('noheader', true)
@section('wrap', 'p-4')
@push('head')<style>@page{size:A4;margin:8mm} .idc{break-inside:avoid;-webkit-print-color-adjust:exact;print-color-adjust:exact}</style>@endpush
@section('content')
<div class="flex flex-wrap gap-[4mm] justify-center">
    @foreach ($people as $p)
        @include('admin.cards.id-card', ['p' => $p])
    @endforeach
</div>
@endsection
