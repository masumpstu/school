@extends('layouts.app')
@section('title', __('Backup & Restore'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <form method="POST" action="{{ t_url('settings/backup') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Create Backup') }}</h3><button type="button" class="text-sm text-primary" onclick="document.querySelectorAll('.bk').forEach(c=>c.checked=true)">{{ __('Select all') }}</button></div>
        <div class="card-b">
            <p class="text-sm text-slate-500 mb-3">{{ __('Choose what to back up (e.g. only Students, or only Teachers).') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach ($groups as $k => $g)
                    <label class="flex items-center gap-2 rounded-lg border p-2 text-sm hover:bg-slate-50"><input type="checkbox" name="groups[]" value="{{ $k }}" class="bk rounded" @checked(in_array($k, ['students', 'employees', 'logins']))> {{ __($g['label']) }}</label>
                @endforeach
            </div>
            <div class="mt-3"><label class="label">{{ __('Note') }}</label><input name="note" class="input" placeholder="{{ __('optional') }}"></div>
            <div class="text-right mt-3"><button class="btn-primary"><x-icon name="download" class="w-4 h-4"/> {{ __('Create Backup') }}</button></div>
        </div>
    </form>
    <form method="POST" action="{{ t_url('settings/restore') }}" enctype="multipart/form-data" class="card" data-confirm="{{ __('Restore data now? This cannot be undone.') }}">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Restore') }}</h3></div>
        <div class="card-b space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('From saved backup') }}</label><select name="backup_id" class="input"><option value="">—</option>@foreach ($backups as $b)<option value="{{ $b->id }}">{{ $b->file }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Or upload backup (.zip)') }}</label><input type="file" name="file" accept=".zip" class="input py-1.5"></div>
            </div>
            <div><label class="label">{{ __('What to restore') }}</label>
                <div class="grid grid-cols-2 gap-1 text-sm">@foreach ($groups as $k => $g)<label class="flex items-center gap-2"><input type="checkbox" name="groups[]" value="{{ $k }}" class="rounded"> {{ __($g['label']) }}</label>@endforeach</div></div>
            <div><label class="label">{{ __('Mode') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="merge" checked> {{ __('Merge: add missing records, keep current data') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="radio" name="mode" value="replace"> {{ __('Replace: delete current data of selected parts, then restore') }}</label></div>
            <label class="flex items-center gap-2 text-sm text-red-600"><input type="checkbox" name="confirm" value="1" class="rounded" required> {{ __('I understand. Take a fresh backup first if unsure.') }}</label>
            @if (auth()->user()->isAdmin())<div class="text-right"><button class="btn-danger"><x-icon name="upload" class="w-4 h-4"/> {{ __('Restore') }}</button></div>@else<p class="text-xs text-slate-500">{{ __('Only admin can restore.') }}</p>@endif
        </div>
    </form>
</div>
<div class="card mt-4">
    <div class="card-h"><h3 class="font-semibold">{{ __('Saved Backups') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('File') }}</th><th>{{ __('Contains') }}</th><th>{{ __('Size') }}</th><th></th></tr></thead>
        <tbody>@forelse ($backups as $b)<tr><td>{{ $b->created_at?->format('d-m-Y h:i A') }}</td><td class="font-mono text-xs">{{ $b->file }}<div class="font-sans text-slate-400">{{ $b->note }}</div></td>
            <td class="text-xs">@foreach ($b->groups ?? [] as $g)<span class="badge-gray mr-1">{{ __($groups[$g]['label'] ?? $g) }}</span>@endforeach</td><td>{{ number_format($b->size / 1024, 1) }} KB</td>
            <td class="text-right whitespace-nowrap"><a href="{{ t_url('settings/backup/'.$b->id.'/download') }}" class="btn-light btn-sm"><x-icon name="download" class="w-4 h-4"/></a><form method="POST" action="{{ t_url('settings/backup/'.$b->id) }}" class="inline" data-confirm="{{ __('Are you sure you want to delete this?') }}">@csrf @method('DELETE')<button class="btn-light btn-sm text-red-600"><x-icon name="trash" class="w-4 h-4"/></button></form></td></tr>
        @empty<tr><td colspan="5" class="text-center text-slate-400 py-6">{{ __('No backup yet.') }}</td></tr>@endforelse</tbody></table>
</div>
@endsection
