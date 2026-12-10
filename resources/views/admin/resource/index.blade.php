@extends('layouts.app')
@section('title', __($def['title']))
@section('content')
<div class="card">
    <div class="card-h">
        <div class="flex items-center gap-2">
            <h2 class="font-semibold">{{ __($def['title']) }}</h2>
            <span class="badge-gray">{{ $rows->total() }}</span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @include('partials.export-bar')
            @if ($can['create'])
                <a href="{{ t_url('r/'.$def['key'].'/create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4"/> {{ __('Add New') }}</a>
            @endif
        </div>
    </div>
    <form method="GET" class="px-4 py-3 border-b border-slate-100 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-2 items-end no-print">
        <div class="col-span-2">
            <label class="label">{{ __('Search') }}</label>
            <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Type to search...') }}">
        </div>
        @foreach ($filters as $name => $f)
            <div>
                <label class="label">{{ __($f['label']) }}</label>
                <select name="f_{{ $name }}" class="input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($f['options'] as $val => $o)
                        <option value="{{ $val }}" @selected((string) request('f_'.$name) === (string) $val)>{{ $o['label'] }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        @if ($dateField)
            <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
            <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        @endif
        <div class="flex gap-2">
            <button class="btn-primary"><x-icon name="filter" class="w-4 h-4"/> {{ __('Filter') }}</button>
            <a href="{{ url()->current() }}" class="btn-light">{{ __('Reset') }}</a>
        </div>
        <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
    </form>

    <form method="POST" action="{{ t_url('r/'.$def['key'].'/bulk-delete') }}" data-confirm="{{ __('Delete selected items?') }}">
        @csrf
        <div class="overflow-x-auto">
            <table class="table" id="data-table">
                <thead>
                <tr>
                    @if ($can['delete'])<th class="w-8 no-export"><input type="checkbox" data-check-all=".row-check" class="rounded"></th>@endif
                    <th class="w-12">#</th>
                    @foreach ($columns as $name => $f)
                        @php $dir = request('sort') === $name && request('dir') === 'asc' ? 'desc' : 'asc'; @endphp
                        <th><a href="{{ url()->current().'?'.http_build_query(request()->except('page') + ['sort' => $name, 'dir' => $dir]) }}" class="hover:text-primary">{{ __($f['label']) }}</a></th>
                    @endforeach
                    <th class="text-right no-export">{{ __('Action') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $i => $row)
                    @php $editable = !isset($def['editable']) || ($def['editable'])($row); @endphp
                    <tr>
                        @if ($can['delete'])<td class="no-export">@if($editable)<input type="checkbox" name="ids[]" value="{{ $row->id }}" class="row-check rounded">@endif</td>@endif
                        <td class="text-slate-400">{{ $rows->firstItem() + $i }}</td>
                        @foreach ($columns as $name => $f)
                            <td>{!! \App\Support\Fields::html($f, $row->{$name}, $maps, $name) !!}</td>
                        @endforeach
                        <td class="text-right whitespace-nowrap no-export">
                            @foreach ($def['actions'] as $akey => $a)
                                @if (!isset($a['when']) || ($a['when'])($row))
                                    @if (isset($a['url']))
                                        <a href="{{ ($a['url'])($row) }}" class="btn-light btn-sm">{{ __($a['label']) }}</a>
                                    @elseif ($can['edit'])
                                        <button form="act-{{ $row->id }}-{{ $akey }}" class="btn-light btn-sm">{{ __($a['label']) }}</button>
                                    @endif
                                @endif
                            @endforeach
                            @if ($can['edit'] && $editable)
                                <a href="{{ t_url('r/'.$def['key'].'/'.$row->id.'/edit') }}" class="btn-light btn-sm" title="{{ __('Edit') }}"><x-icon name="edit" class="w-4 h-4"/></a>
                            @endif
                            @if ($can['delete'] && $editable)
                                <button form="del-{{ $row->id }}" class="btn-light btn-sm text-red-600" title="{{ __('Delete') }}"><x-icon name="trash" class="w-4 h-4"/></button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 3 }}" class="text-center text-slate-400 py-10">{{ __('No data found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($can['delete'] && $rows->count())
            <div class="px-4 py-2 no-print"><button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/> {{ __('Delete Selected') }}</button></div>
        @endif
    </form>
    @foreach ($rows as $row)
        <form id="del-{{ $row->id }}" method="POST" action="{{ t_url('r/'.$def['key'].'/'.$row->id) }}" data-confirm="{{ __('Are you sure you want to delete this?') }}" class="hidden">@csrf @method('DELETE')</form>
        @foreach ($def['actions'] as $akey => $a)
            @if (!isset($a['url']))
                <form id="act-{{ $row->id }}-{{ $akey }}" method="POST" action="{{ t_url('r/'.$def['key'].'/'.$row->id.'/action/'.$akey) }}" data-confirm="{{ __($a['label']) }}?" class="hidden">@csrf</form>
            @endif
        @endforeach
    @endforeach
    <div class="px-4 py-3 flex items-center justify-between gap-3 flex-wrap no-print">
        <form method="GET" class="flex items-center gap-2 text-sm text-slate-500">
            @foreach (request()->except(['per_page', 'page']) as $k => $v) @if(!is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
            {{ __('Show') }} @include('partials.per-page') {{ __('entries') }}
        </form>
        {{ $rows->links() }}
    </div>
</div>
@endsection
