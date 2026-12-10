@extends('layouts.app')
@section('title', __('Role Permission'))
@section('content')
<div class="card">
    <div class="card-h">
        <div class="flex gap-1 flex-wrap text-sm">
            @foreach (['teacher' => __('Teacher'), 'accountant' => __('Accountant'), 'librarian' => __('Librarian'), 'receptionist' => __('Receptionist')] as $k => $l)
                <a href="{{ t_url('settings/roles?role='.$k) }}" class="px-3 py-1.5 rounded-md {{ $role === $k ? 'bg-primary text-white' : 'hover:bg-slate-100' }}">{{ $l }}</a>
            @endforeach
        </div>
        <span class="text-xs text-slate-500">{{ __('Admin always has full access. Student & Parent panels are fixed.') }}</span>
    </div>
    <form method="POST" action="{{ t_url('settings/roles') }}">
        @csrf <input type="hidden" name="role" value="{{ $role }}">
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Module') }}</th>@foreach (\App\Support\Perm::ACTIONS as $a)<th class="text-center">{{ __(ucfirst($a)) }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($groups as $g)
                @php $items = array_filter($g['items'], fn ($i) => !in_array($i['key'], \App\Support\Perm::ALWAYS) && !in_array($i['key'], ['roles', 'website_preview'])); @endphp
                @continue(!$items)
                <tr class="bg-slate-50"><td colspan="5" class="font-semibold text-primary">{{ __($g['label']) }}
                    <button type="button" class="text-xs text-slate-500 ml-2 underline" onclick="this.closest('tr').nextElementSibling && (function(tr){let n=tr.nextElementSibling;while(n && !n.classList.contains('bg-slate-50')){n.querySelectorAll('input').forEach(i=>i.checked=true);n=n.nextElementSibling}})(this.closest('tr'))">{{ __('All') }}</button></td></tr>
                @foreach ($items as $i)
                    <tr><td class="pl-6">{{ __($i['label']) }}</td>
                        @foreach (\App\Support\Perm::ACTIONS as $a)
                            <td class="text-center"><input type="checkbox" name="perm[{{ $i['key'] }}][]" value="{{ $a }}" class="rounded text-primary" @checked(in_array($a, $perms[$i['key']] ?? []))></td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table></div>
        <div class="px-4 py-3 border-t text-right">@if(auth()->user()->isAdmin())<button class="btn-primary">{{ __('Save Permissions') }}</button>@endif</div>
    </form>
</div>
@endsection
