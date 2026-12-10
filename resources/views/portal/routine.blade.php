@extends('layouts.app')
@section('title', __('Class Routine'))
@section('content')
@include('portal._child')
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach (enum_options('day') as $k => $d)
        @continue(empty($rows[$k]))
        <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __($d) }}</h3></div><div class="card-b space-y-2">
            @foreach ($rows[$k] as $r)<div class="flex justify-between text-sm border-b border-dashed pb-1"><span><b>{{ $r->subject?->name }}</b><br><span class="text-xs text-slate-500">{{ $r->employee?->name }}</span></span><span class="text-xs">{{ \Carbon\Carbon::parse($r->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($r->end_time)->format('h:i A') }}</span></div>@endforeach
        </div></div>
    @endforeach
    @if ($rows->isEmpty())<div class="card card-b text-slate-400">{{ __('No routine found.') }}</div>@endif
</div>
@endsection
