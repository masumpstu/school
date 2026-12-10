@extends('layouts.app')
@section('title', __('Results'))
@section('content')
@include('portal._child')
<div class="card"><table class="table"><thead><tr><th>{{ __('Exam') }}</th><th>{{ __('Total') }}</th><th>{{ __('GPA') }}</th><th>{{ __('Grade') }}</th><th>{{ __('Position') }}</th><th></th></tr></thead>
<tbody>@forelse ($results as $r)<tr><td>{{ $r->exam?->name }}</td><td>{{ $r->total_marks + 0 }}</td><td class="font-bold">{{ number_format($r->gpa, 2) }}</td><td><span class="{{ $r->grade === 'F' ? 'badge-red' : 'badge-green' }}">{{ $r->grade }}</span></td><td>{{ $r->class_position }}</td><td class="text-right"><a href="{{ t_url('my/marksheet/'.$r->exam_id) }}" target="_blank" class="btn-light btn-sm">{{ __('Marksheet') }}</a></td></tr>@empty<tr><td colspan="6" class="text-center text-slate-400 py-6">{{ __('No published result.') }}</td></tr>@endforelse</tbody></table></div>
@endsection
