@extends('layouts.app')
@section('title', __('ID Card Print'))
@section('content')
<form method="GET" target="_blank" class="card" x-data="{type: '{{ $type }}'}">
    <input type="hidden" name="go" value="1">
    <div class="card-h"><h3 class="font-semibold">{{ __('Print ID Cards (batch)') }}</h3>
        <div class="inline-flex rounded-md border overflow-hidden text-sm">
            <label class="px-3 py-1.5 cursor-pointer" :class="type==='student' && 'bg-primary text-white'"><input type="radio" name="type" value="student" x-model="type" class="sr-only">{{ __('Student') }}</label>
            <label class="px-3 py-1.5 cursor-pointer" :class="type==='employee' && 'bg-primary text-white'"><input type="radio" name="type" value="employee" x-model="type" class="sr-only">{{ __('Employee') }}</label>
        </div>
    </div>
    <div class="card-b space-y-4">
        <div>
            <label class="label">{{ __('Template / Design') }}</label>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
                @foreach ($templates as $t)
                    <label class="cursor-pointer" x-show="type==='{{ $t->type }}'">
                        <input type="radio" name="template" value="{{ $t->id }}" class="peer sr-only" @checked($template?->id === $t->id)>
                        <div class="rounded-lg border-2 peer-checked:border-primary p-2 text-center hover:bg-slate-50">
                            <div class="h-16 rounded mb-1" style="background: linear-gradient(135deg, {{ $t->primary_color }}, {{ $t->accent_color }})"></div>
                            <div class="text-xs font-semibold">{{ $t->name }}</div><div class="text-[10px] text-slate-500">{{ __(enum_options('card_design')[$t->design] ?? $t->design) }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
            <p class="text-xs text-slate-400 mt-1">{{ __('Create more designs in Card Templates.') }}</p>
        </div>
        <div x-show="type==='student'">@include('admin.partials.student-filters', ['only' => ['branch_id', 'academic_session_id', 'school_class_id', 'section_id', 'study_group_id'], 'button' => __('Print Cards'), 'noForm' => true])</div>
        <div x-show="type==='employee'" class="flex gap-2 items-end"><div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input" :disabled="type!=='employee'"><option value="">{{ __('All') }}</option>@foreach ($branches as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div><button class="btn-primary">{{ __('Print Cards') }}</button></div>
    </div>
</form>
@endsection
