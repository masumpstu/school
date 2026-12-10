@extends('layouts.app')
@section('title', __('Plan'))
@section('content')
<form method="POST" action="{{ $row ? route('sa.plans.update', $row) : route('sa.plans.store') }}" class="card max-w-2xl">@csrf @if($row) @method('PUT') @endif
<div class="card-b grid grid-cols-2 gap-4">
    <div><label class="label">{{ __('Name') }}</label><input name="name" value="{{ old('name', $row?->name) }}" class="input" required></div>
    <div><label class="label">{{ __('Price') }}</label><input type="number" step="0.01" name="price" value="{{ old('price', $row?->price ?? 0) }}" class="input" required></div>
    <div><label class="label">{{ __('Duration (days)') }}</label><input type="number" name="duration_days" value="{{ old('duration_days', $row?->duration_days ?? 30) }}" class="input" required></div>
    <div><label class="label">{{ __('Max Students (0 = unlimited)') }}</label><input type="number" name="max_students" value="{{ old('max_students', $row?->max_students ?? 0) }}" class="input" required></div>
    <div><label class="label">{{ __('Max Branches (0 = unlimited)') }}</label><input type="number" name="max_branches" value="{{ old('max_branches', $row?->max_branches ?? 1) }}" class="input" required></div>
    <div><label class="label">{{ __('Bonus SMS') }}</label><input type="number" name="sms_bonus" value="{{ old('sms_bonus', $row?->sms_bonus ?? 0) }}" class="input"></div>
    <div class="col-span-2"><label class="label">{{ __('Features (one per line)') }}</label><textarea name="features" rows="4" class="input">{{ old('features', $row?->features) }}</textarea></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="rounded" @checked(old('is_active', $row?->is_active ?? true))> {{ __('Active') }}</label>
</div><div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div></form>
@endsection
