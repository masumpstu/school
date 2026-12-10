@extends('layouts.app')
@section('title', __('Multi Student Import'))
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <form method="POST" enctype="multipart/form-data" action="{{ t_url('admission/import') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Upload Excel / CSV') }}</h3><a href="{{ t_url('admission/import/template') }}" class="btn-light btn-sm"><x-icon name="download" class="w-4 h-4"/> {{ __('Download Template') }}</a></div>
        <div class="card-b space-y-3">
            <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input">@foreach ($branches as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Session') }} *</label><select name="academic_session_id" class="input" required>@foreach ($sessions as $id => $n)<option value="{{ $id }}" @selected(current_session()?->id == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('File') }} (.xlsx / .csv) *</label><input type="file" name="file" accept=".xlsx,.csv" class="input py-1.5" required></div>
            <button class="btn-primary"><x-icon name="upload" class="w-4 h-4"/> {{ __('Import Students') }}</button>
        </div>
    </form>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Instructions') }}</h3></div>
        <div class="card-b text-sm space-y-2 text-slate-600">
            <p>{{ __('First row must contain these column names:') }}</p>
            <p class="font-mono text-xs bg-slate-50 p-2 rounded">{{ implode(', ', \App\Http\Controllers\Admin\AdmissionController::IMPORT_COLUMNS) }}</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>{{ __('class and section must match the names in Academic Setup (e.g. Six, A).') }}</li>
                <li>{{ __('gender: male / female; religion: islam / hinduism / buddhism / christianity / other') }}</li>
                <li>{{ __('dob format: YYYY-MM-DD') }}</li>
                <li>{{ __('Student ID and logins are created automatically.') }}</li>
            </ul>
            @if (session('import_errors'))
                <div class="mt-3 rounded bg-red-50 border border-red-200 p-2 text-red-700 text-xs max-h-60 overflow-auto">@foreach (session('import_errors') as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
        </div>
    </div>
</div>
@endsection
