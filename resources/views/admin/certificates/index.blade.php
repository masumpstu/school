@extends('layouts.app')
@section('title', __('Generate Certificate'))
@section('content')
<form method="POST" action="{{ t_url('certificates') }}" target="_blank" class="card" x-data="{tpl: '{{ $templates->first()?->id }}', types: @js($templates->pluck('type', 'id'))}">
    @csrf
    <div class="card-h"><h3 class="font-semibold">{{ __('Choose a design') }}</h3><a href="{{ t_url('r/certificate_templates') }}" class="btn-light btn-sm">{{ __('Manage Templates') }}</a></div>
    <div class="card-b grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach ($templates as $t)
            <label class="cursor-pointer">
                <input type="radio" name="certificate_template_id" value="{{ $t->id }}" x-model="tpl" class="peer sr-only">
                <div class="rounded-lg border-2 peer-checked:border-primary p-2 hover:bg-slate-50">
                    <div class="h-20 rounded relative overflow-hidden" style="background: #fffdf7; border: 3px double {{ $t->primary_color }}">
                        <div class="absolute inset-x-0 top-2 text-center text-[10px] font-bold" style="color: {{ $t->primary_color }}">{{ $t->title }}</div>
                        <div class="absolute bottom-1 left-1/2 -translate-x-1/2 w-6 h-6 rounded-full" style="background: {{ $t->accent_color }}"></div>
                    </div>
                    <div class="text-xs font-semibold mt-1 truncate">{{ $t->name }}</div>
                    <div class="text-[10px] text-slate-500">{{ __(ucfirst($t->type)) }} · {{ __(enum_options('cert_design')[$t->design] ?? $t->design) }}</div>
                </div>
            </label>
        @endforeach
    </div>
    <div class="card-b border-t space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div><label class="label">{{ __('Issue Date') }}</label><input type="date" name="date" value="{{ now()->toDateString() }}" class="input"></div>
        </div>
        <div x-show="types[tpl] !== 'employee'" class="space-y-3">
            <div class="text-sm font-semibold">{{ __('Students') }}: {{ __('pick individually or choose a whole class') }}</div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @for ($i = 0; $i < 3; $i++)
                    @include('admin.resource.field', ['name' => 'student_ids['.$i.']', 'f' => ['type' => 'rel:students', 'label' => 'Student', 'rules' => 'nullable', 'ajax' => true], 'value' => null, 'options' => []])
                @endfor
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div><label class="label">{{ __('Or whole Class') }}</label><select name="school_class_id" class="input"><option value="">—</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('All') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}">{{ $s->name }}</option>@endforeach</select></div>
            </div>
        </div>
        <div x-show="types[tpl] === 'employee'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @for ($i = 0; $i < 3; $i++)
                @include('admin.resource.field', ['name' => 'employee_ids['.$i.']', 'f' => ['type' => 'rel:employees', 'label' => 'Employee', 'rules' => 'nullable', 'ajax' => true], 'value' => null, 'options' => []])
            @endfor
        </div>
        <div class="text-right"><button class="btn-primary"><x-icon name="printer" class="w-4 h-4"/> {{ __('Generate & Print') }}</button></div>
    </div>
</form>
<div class="card mt-4">
    <div class="card-h"><h3 class="font-semibold">{{ __('Recently issued') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Serial') }}</th><th>{{ __('Type') }}</th><th>{{ __('Date') }}</th><th>{{ __('Verify') }}</th></tr></thead>
        <tbody>@forelse ($issued as $c)<tr><td class="font-mono text-xs">{{ $c->serial }}</td><td>{{ __(ucfirst($c->holder_type)) }}</td><td>{{ fmt_date($c->issued_at) }}</td><td><a href="{{ route('verify', $c->code) }}" target="_blank" class="text-primary text-xs">{{ route('verify', $c->code) }}</a></td></tr>@empty<tr><td colspan="4" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
</div>
@endsection
