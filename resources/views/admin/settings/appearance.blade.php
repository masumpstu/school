@extends('layouts.app')
@section('title', __('Font & Color'))
@section('content')
<form method="POST" action="{{ t_url('settings/appearance') }}" class="grid grid-cols-1 xl:grid-cols-3 gap-4"
      x-data="{ v: @js($v), presets: @js($presets),
                apply(){ const r = document.documentElement.style; const rgb = h => { h=h.replace('#',''); return [0,2,4].map(i=>parseInt(h.substr(i,2),16)).join(' ') };
                  r.setProperty('--c-primary', rgb(this.v.primary)); r.setProperty('--c-secondary', rgb(this.v.secondary)); r.setProperty('--c-sidebar', rgb(this.v.sidebar));
                  r.setProperty('--c-sidebar-text', rgb(this.v.sidebar_text)); r.setProperty('--c-page', rgb(this.v.page)); r.setProperty('--font-body', `'${this.v.font}'`);
                  r.setProperty('--font-size', this.v.font_size + 'px'); r.setProperty('--radius', {none:'0',sm:'0.3rem',md:'0.6rem',lg:'0.9rem',xl:'1.25rem'}[this.v.radius]); } }"
      x-init="$watch('v', () => apply(), {deep: true})">
    @csrf
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Colors') }}</h3><span class="text-xs text-slate-500">{{ __('Changes preview instantly. Applies to all panels and the public website.') }}</span></div>
        <div class="card-b space-y-4">
            <div>
                <label class="label">{{ __('Ready-made themes') }}</label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($presets as $name => $p)
                        <button type="button" @click="Object.assign(v, presets['{{ $name }}'])" class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm hover:shadow">
                            <span class="flex"><span class="w-4 h-4 rounded-full" style="background:{{ $p['primary'] }}"></span><span class="w-4 h-4 rounded-full -ml-1" style="background:{{ $p['secondary'] }}"></span><span class="w-4 h-4 rounded-full -ml-1 border" style="background:{{ $p['sidebar'] }}"></span></span>{{ $name }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                @foreach (['primary' => __('Primary'), 'secondary' => __('Secondary'), 'sidebar' => __('Sidebar'), 'sidebar_text' => __('Sidebar Text'), 'page' => __('Page Background')] as $k => $l)
                    <div><label class="label">{{ $l }}</label><input type="color" name="{{ $k }}" x-model="v.{{ $k }}" class="input h-11 p-1"></div>
                @endforeach
            </div>
        </div>
        <div class="card-h border-t"><h3 class="font-semibold">{{ __('Font') }}</h3></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3 grid grid-cols-2 md:grid-cols-4 gap-2">
                @foreach ($fonts as $f => $label)
                    <label class="cursor-pointer"><input type="radio" name="font" value="{{ $f }}" x-model="v.font" class="peer sr-only">
                        <div class="rounded-lg border-2 peer-checked:border-primary p-3 hover:bg-slate-50" style="font-family: '{{ $f }}'"><div class="text-lg">আমার সোনার বাংলা</div><div class="text-xs text-slate-500">{{ $label }} · Aa 123</div></div></label>
                @endforeach
            </div>
            <div><label class="label">{{ __('Font Size') }}</label><select name="font_size" x-model="v.font_size" class="input">@foreach ([13, 14, 15, 16, 17, 18] as $s)<option value="{{ $s }}">{{ $s }}px</option>@endforeach</select></div>
            <div><label class="label">{{ __('Corner Roundness') }}</label><select name="radius" x-model="v.radius" class="input">@foreach (['none' => __('Square'), 'sm' => __('Small'), 'md' => __('Medium'), 'lg' => __('Large'), 'xl' => __('Extra Large')] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        </div>
        <div class="px-4 py-3 border-t flex justify-end gap-2"><a href="{{ t_url('settings/appearance') }}" class="btn-light">{{ __('Reset') }}</a><button class="btn-primary">{{ __('Save') }}</button></div>
    </div>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Preview') }}</h3></div>
        <div class="card-b space-y-3">
            <div class="flex gap-2"><button type="button" class="btn-primary">{{ __('Primary') }}</button><button type="button" class="btn-secondary">{{ __('Secondary') }}</button><button type="button" class="btn-light">{{ __('Light') }}</button></div>
            <div class="rounded-lg bg-sidebar text-sidebartext p-3 text-sm space-y-1"><div class="nav-link active">{{ __('Dashboard') }}</div><div class="nav-link">{{ __('Student List') }}</div><div class="nav-link">{{ __('Fees Collect') }}</div></div>
            <div class="stat"><div class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center"><x-icon name="users"/></div><div><div class="text-xs text-slate-500">{{ __('Active Students') }}</div><div class="text-xl font-bold">৭৫</div></div></div>
            <p>বাংলা লেখা এভাবে দেখাবে। English text looks like this.</p>
        </div>
    </div>
</form>
@endsection
