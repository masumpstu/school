{{-- Renders one form field. Vars: $name, $f, $value, $options --}}
@php
    $kind = \App\Support\Fields::kind($f);
    $required = str_contains($f['rules'] ?? '', 'required') && !str_contains($f['rules'] ?? '', 'required_');
    $wide = in_array('wide', $f['flags'] ?? []) || in_array($kind, ['textarea', 'richtext']);
    $id = 'f_'.$name;
@endphp
<div class="{{ $wide ? 'md:col-span-2 lg:col-span-3' : '' }}">
    @if ($kind !== 'bool')
        <label for="{{ $id }}" class="label">{{ __($f['label']) }} @if($required)<span class="text-red-500">*</span>@endif</label>
    @endif
    @switch($kind)
        @case('textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="input" @required($required)>{{ $value }}</textarea>
            @break
        @case('richtext')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="8" class="input font-mono text-xs" placeholder="{{ __('HTML allowed') }}">{{ $value }}</textarea>
            @break
        @case('select')
        @case('fo')
            <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required)>
                <option value="">{{ __('Select') }}</option>
                @foreach ($options[$name] ?? [] as $val => $o)
                    <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $o['label'] }}</option>
                @endforeach
            </select>
            @break
        @case('rel')
            @if (!empty($f['ajax']))
                @php
                    $table = \App\Support\Fields::relTable($f);
                    $initLabel = $value ? (\App\Support\Fields::relationMaps([$name => $f], [[$name => $value]])[$name][$value] ?? '') : '';
                @endphp
                <div class="relative" x-data="remoteSelect('{{ t_url('lookup/'.$table) }}', '{{ $name }}', '{{ $value }}', @js($initLabel))" @click.outside="open=false">
                    <input type="hidden" name="{{ $name }}" :value="value">
                    <button type="button" @click="open=!open; if(open && !items.length) search()" class="input text-left flex items-center justify-between">
                        <span x-text="label || '{{ __('Search & select') }}'" :class="!label && 'text-slate-400'"></span>
                        <x-icon name="search" class="w-4 h-4 text-slate-400"/>
                    </button>
                    <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full card p-2 max-h-72 overflow-auto">
                        <input type="text" x-model="q" @input.debounce.300ms="search()" class="input mb-2" placeholder="{{ __('Name, ID or phone') }}">
                        <div x-show="loading" class="text-xs text-slate-400 px-2">{{ __('Loading...') }}</div>
                        <template x-for="it in items" :key="it.id">
                            <button type="button" @click="pick(it)" class="block w-full text-left px-2 py-1.5 rounded hover:bg-primary/10">
                                <div class="text-sm" x-text="it.text"></div><div class="text-xs text-slate-500" x-text="it.sub"></div>
                            </button>
                        </template>
                        <button type="button" x-show="value" @click="clear()" class="text-xs text-red-600 px-2 mt-1">{{ __('Clear') }}</button>
                    </div>
                </div>
            @else
                <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) @if(!empty($f['depends'])) data-depends="{{ $f['depends'] }}" @endif>
                    <option value="">{{ __('Select') }}</option>
                    @foreach ($options[$name] ?? [] as $val => $o)
                        <option value="{{ $val }}" @if(!empty($o['parent'])) data-parent="{{ $o['parent'] }}" @endif @selected((string) $value === (string) $val)>{{ $o['label'] }}</option>
                    @endforeach
                </select>
            @endif
            @break
        @case('bool')
            <label class="inline-flex items-center gap-2 mt-6 cursor-pointer">
                <input type="hidden" name="{{ $name }}" value="0">
                <input type="checkbox" name="{{ $name }}" value="1" class="rounded text-primary" @checked($value)>
                <span class="text-sm font-semibold text-slate-600">{{ __($f['label']) }}</span>
            </label>
            @break
        @case('image')
        @case('file')
            <input id="{{ $id }}" type="file" name="{{ $name }}" class="input py-1.5" @if($kind === 'image') accept="image/*" @endif>
            @if ($value)
                <div class="mt-1 flex items-center gap-2 text-xs">
                    @if ($kind === 'image')<img src="{{ upload_url($value) }}" class="h-12 rounded border" alt="">@else<a class="text-primary underline" target="_blank" href="{{ upload_url($value) }}">{{ __('Current file') }}</a>@endif
                    <label class="inline-flex items-center gap-1"><input type="checkbox" name="remove_{{ $name }}" value="1" class="rounded"> {{ __('Remove') }}</label>
                </div>
            @endif
            @break
        @default
            @php
                $type = ['number' => 'number', 'decimal' => 'number', 'date' => 'date', 'time' => 'time', 'datetime' => 'datetime-local', 'email' => 'email', 'tel' => 'tel', 'url' => 'url', 'color' => 'color', 'password' => 'password', 'month' => 'month'][$kind] ?? 'text';
                if ($kind === 'datetime' && $value) { $value = \Carbon\Carbon::parse($value)->format('Y-m-d\TH:i'); }
                if ($kind === 'time' && $value) { $value = substr($value, 0, 5); }
                if ($kind === 'date' && $value) { $value = substr((string) $value, 0, 10); }
            @endphp
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $kind === 'password' ? '' : $value }}" class="input {{ $kind === 'color' ? 'h-10 p-1' : '' }}" @if($kind === 'decimal') step="0.01" @endif @required($required)>
    @endswitch
    @if (!empty($f['help']))<p class="text-xs text-slate-400 mt-1">{{ __($f['help']) }}</p>@endif
    @error($name)<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
