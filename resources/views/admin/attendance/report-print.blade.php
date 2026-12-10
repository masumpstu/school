@extends('layouts.print')
@section('title', $title)
@section('wrap', 'max-w-none p-4')
@push('head')<style>@page{size:landscape}</style>@endpush
@section('content')
<table class="w-full text-[10px] border-collapse" border="1" cellpadding="2">
    <thead><tr class="bg-slate-100">@foreach ($head as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>@foreach ($data as $r)<tr>@foreach ($r as $v)<td class="text-center">{{ $v }}</td>@endforeach</tr>@endforeach</tbody>
</table>
@endsection
