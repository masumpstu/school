@extends('layouts.print')
@section('title', __($def['title']))
@section('wrap', 'max-w-none p-6')
@section('content')
<table class="w-full text-xs border-collapse" border="1" cellpadding="4">
    <thead><tr class="bg-slate-100"><th>#</th>@foreach ($columns as $f)<th class="text-left">{{ __($f['label']) }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($rows as $i => $row)
        <tr><td>{{ $i + 1 }}</td>@foreach ($columns as $name => $f)<td>{{ \App\Support\Fields::text($f, $row->{$name}, $maps, $name) }}</td>@endforeach</tr>
    @endforeach
    </tbody>
</table>
<p class="text-xs text-slate-500 mt-3">{{ __('Printed on') }} {{ now()->format('d-m-Y h:i A') }} · {{ __('Total') }}: {{ count($rows) }}</p>
@endsection
