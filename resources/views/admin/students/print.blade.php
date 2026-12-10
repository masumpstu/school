@extends('layouts.print')
@section('title', __('Student List'))
@section('wrap', 'max-w-none p-6')
@section('content')
<table class="w-full text-xs border-collapse" border="1" cellpadding="4">
    <thead><tr class="bg-slate-100"><th>#</th>@foreach ($head as $h)<th class="text-left">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>@foreach ($data as $i => $r)<tr><td>{{ $i + 1 }}</td>@foreach ($r as $v)<td>{{ $v }}</td>@endforeach</tr>@endforeach</tbody>
</table>
@endsection
