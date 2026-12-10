@extends('layouts.app')
@section('title', $status === 'active' ? __('Student List') : __('Deactive Student'))
@section('content')
<div class="card">
    <div class="card-h">
        <div class="flex items-center gap-2"><h2 class="font-semibold">{{ $status === 'active' ? __('Student List') : __('Deactive Student') }}</h2><span class="badge-gray">{{ $students->total() }}</span></div>
        <div class="flex gap-2 flex-wrap">
            @include('partials.export-bar')
            @if (auth()->user()->allows('admission', 'create'))<a href="{{ t_url('admission/create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4"/> {{ __('New Admission') }}</a>@endif
        </div>
    </div>
    <div class="px-4 py-3 border-b">@include('admin.partials.student-filters', ['only' => ['branch_id', 'academic_session_id', 'school_class_id', 'section_id', 'study_group_id', 'shift_id', 'q']])</div>
    <div class="overflow-x-auto">
        <table class="table" id="data-table">
            <thead><tr><th>#</th><th class="no-export">{{ __('Photo') }}</th><th>{{ __('Student ID') }}</th><th>{{ __('Name') }}</th><th>{{ __('Class') }}</th><th>{{ __('Section') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Mobile') }}</th><th>{{ __('Guardian') }}</th><th>{{ __('Branch') }}</th><th class="text-right no-export">{{ __('Action') }}</th></tr></thead>
            <tbody>
            @forelse ($students as $i => $s)
                <tr>
                    <td class="text-slate-400">{{ $students->firstItem() + $i }}</td>
                    <td class="no-export"><img src="{{ $s->photoUrl() }}" class="w-9 h-9 rounded-full object-cover" alt=""></td>
                    <td class="font-mono text-xs">{{ $s->sid }}</td>
                    <td><a href="{{ t_url('students/'.$s->id) }}" class="font-medium text-primary">{{ $s->name }}</a>@if($s->name_bn)<div class="text-xs text-slate-500">{{ $s->name_bn }}</div>@endif</td>
                    <td>{{ $maps['classes'][$s->school_class_id] ?? '' }}</td>
                    <td>{{ $maps['sections'][$s->section_id] ?? '' }}</td>
                    <td>{{ $s->roll }}</td>
                    <td>{{ $s->phone }}</td>
                    <td>{{ $s->guardian?->displayName() }}<div class="text-xs text-slate-500">{{ $s->guardian?->primaryPhone() }}</div></td>
                    <td>{{ $maps['branches'][$s->branch_id] ?? '' }}</td>
                    <td class="text-right whitespace-nowrap no-export">
                        <a href="{{ t_url('students/'.$s->id) }}" class="btn-light btn-sm" title="{{ __('View') }}"><x-icon name="eye" class="w-4 h-4"/></a>
                        @if (auth()->user()->allows('students', 'edit'))
                            <a href="{{ t_url('admission/'.$s->id.'/edit') }}" class="btn-light btn-sm" title="{{ __('Edit') }}"><x-icon name="edit" class="w-4 h-4"/></a>
                            <form method="POST" action="{{ t_url('students/'.$s->id.'/status') }}" class="inline" data-confirm="{{ $status === 'active' ? __('Deactivate this student?') : __('Activate this student?') }}">@csrf
                                <button class="btn-light btn-sm {{ $status === 'active' ? 'text-amber-600' : 'text-emerald-600' }}">{{ $status === 'active' ? __('Deactivate') : __('Activate') }}</button>
                            </form>
                        @endif
                        @if (auth()->user()->allows('students', 'delete'))
                            <form method="POST" action="{{ t_url('students/'.$s->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-slate-400 py-10">{{ __('No data found.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 no-print">{{ $students->links() }}</div>
</div>
@endsection
