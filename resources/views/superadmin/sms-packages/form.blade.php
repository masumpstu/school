@extends('layouts.app')
@section('title', __('SMS Package'))
@section('content')
<form method="POST" action="{{ $row ? route('sa.sms-packages.update', $row) : route('sa.sms-packages.store') }}" class="card max-w-xl">@csrf @if($row) @method('PUT') @endif
<div class="card-b grid grid-cols-2 gap-4">
    <div class="col-span-2"><label class="label">{{ __('Name') }}</label><input name="name" value="{{ old('name', $row?->name) }}" class="input" required></div>
    <div><label class="label">{{ __('Credits (SMS)') }}</label><input type="number" name="credits" value="{{ old('credits', $row?->credits) }}" class="input" required></div>
    <div><label class="label">{{ __('Price') }}</label><input type="number" step="0.01" name="price" value="{{ old('price', $row?->price) }}" class="input" required></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="rounded" @checked(old('is_active', $row?->is_active ?? true))> {{ __('Active') }}</label>
</div><div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div></form>
@endsection
