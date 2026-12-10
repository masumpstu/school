@extends('layouts.app')
@section('title', __('Study Materials'))
@section('content')
@include('portal._child')
<div class="card"><table class="table"><thead><tr><th>{{ __('Title') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Type') }}</th><th></th></tr></thead>
<tbody>@forelse ($rows as $m)<tr><td>{{ $m->title }}<div class="text-xs text-slate-500">{{ $m->description }}</div></td><td>{{ $m->subject?->name }}</td><td>{{ __(enum_options('material_type')[$m->type] ?? $m->type) }}</td>
    <td class="text-right">@if($m->file)<a href="{{ upload_url($m->file) }}" target="_blank" class="btn-light btn-sm">{{ __('Download') }}</a>@endif @if($m->link)<a href="{{ $m->link }}" target="_blank" class="btn-light btn-sm">{{ __('Open') }}</a>@endif</td></tr>
@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table><div class="px-4 py-3">{{ $rows->links() }}</div></div>
@endsection
