@extends('layouts.app')
@section('title', __('Data Import'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <form method="POST" enctype="multipart/form-data" action="{{ t_url('settings/import') }}" class="card" x-data="{type:'teachers'}">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Import from Excel / CSV') }}</h3></div>
        <div class="card-b space-y-3">
            <div><label class="label">{{ __('What do you want to import?') }}</label>
                <div class="grid grid-cols-2 gap-2">@foreach ($types as $k => $t)<label class="flex items-center gap-2 rounded-lg border p-2 text-sm"><input type="radio" name="type" value="{{ $k }}" x-model="type"> {{ __($t['label']) }}</label>@endforeach</div></div>
            <div x-show="type==='students'" class="rounded bg-blue-50 p-3 text-sm">{{ __('Students are imported from Admission → Multi Student Import (with class, section and parents).') }} <a class="text-primary underline" href="{{ t_url('admission/import') }}">{{ __('Open') }}</a></div>
            <div x-show="type!=='students'" class="space-y-3">
                <a :href="'{{ t_url('settings/import/template') }}/' + type" class="btn-light btn-sm"><x-icon name="download" class="w-4 h-4"/> {{ __('Download Template') }}</a>
                <div><label class="label">{{ __('File') }} *</label><input type="file" name="file" accept=".xlsx,.csv" class="input py-1.5"></div>
                <button class="btn-primary"><x-icon name="upload" class="w-4 h-4"/> {{ __('Import') }}</button>
            </div>
        </div>
    </form>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Columns') }}</h3></div>
        <div class="card-b text-sm space-y-2">
            @foreach ($types as $k => $t) @continue(!$t['columns'])<div><b>{{ __($t['label']) }}:</b> <span class="font-mono text-xs">{{ implode(', ', $t['columns']) }}</span></div>@endforeach
            <p class="text-xs text-slate-500">{{ __('Teacher logins are created automatically (Login ID = Employee ID, password = mobile number).') }}</p>
            @if (session('import_errors'))<div class="rounded bg-red-50 border border-red-200 p-2 text-red-700 text-xs max-h-60 overflow-auto">@foreach (session('import_errors') as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        </div>
    </div>
</div>
@endsection
