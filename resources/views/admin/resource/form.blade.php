@extends('layouts.app')
@section('title', ($row ? __('Edit') : __('Add')).' '.__($def['title']))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $row ? t_url('r/'.$def['key'].'/'.$row->id) : t_url('r/'.$def['key']) }}" class="card">
    @csrf
    @if ($row) @method('PUT') <input type="hidden" name="id" value="{{ $row->id }}"> @endif
    <div class="card-h">
        <h2 class="font-semibold">{{ $row ? __('Edit') : __('Add') }} {{ __($def['title']) }}</h2>
        <a href="{{ t_url('r/'.$def['key']) }}" class="btn-light btn-sm">{{ __('Back to list') }}</a>
    </div>
    <div class="card-b grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($def['fields'] as $name => $f)
            @continue(in_array($row ? 'noedit' : 'nocreate', $f['flags'] ?? []))
            @include('admin.resource.field', ['value' => old($name, $row?->{$name} ?? ($f['default'] ?? ($name === 'status' && !$row ? (array_key_first($options[$name] ?? []) ?? '') : (in_array($name, ['is_active', 'is_published', 'login_active', 'show_in_menu', 'show_qr', 'show_on_website']) && !$row ? 1 : null))))])
        @endforeach
    </div>
    <div class="px-4 py-3 border-t border-slate-100 flex gap-2 justify-end">
        <a href="{{ t_url('r/'.$def['key']) }}" class="btn-light">{{ __('Cancel') }}</a>
        @unless ($row)<button name="_after" value="new" class="btn-light">{{ __('Save & Add Another') }}</button>@endunless
        <button class="btn-primary">{{ __('Save') }}</button>
    </div>
</form>
@endsection
