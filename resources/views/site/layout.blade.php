@php
    $inst = tenant();
    $w = $w ?? tsetting('website', []);
    $wp = $w['primary'] ?? null;
    $header = $w['header_style'] ?? 'light';
    $bn = app()->getLocale() === 'bn';
    $catLabels = ['institution' => __('Institution'), 'academic' => __('Academic'), 'department' => __('Department'), 'admission' => __('Admission'), 'other' => __('More')];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    @if ($wp)<style>:root{--c-primary: {{ \App\Support\Theme::rgb($wp) }};}</style>@endif
    <title>@yield('title', $inst->name) · {{ $inst->name }}</title>
    <meta name="description" content="{{ $w['tagline'] ?? $inst->name }}">
</head>
<body class="bg-white" x-data="{ m: false }">
    <div class="bg-primary text-white text-xs">
        <div class="max-w-7xl mx-auto px-4 py-1.5 flex items-center justify-between gap-3">
            <div class="flex gap-4 truncate">@if($inst->phone)<span>☎ {{ $w['hotline'] ?? $inst->phone }}</span>@endif @if($inst->email)<span class="hidden sm:inline">✉ {{ $inst->email }}</span>@endif @if($inst->eiin)<span class="hidden md:inline">EIIN: {{ $inst->eiin }}</span>@endif</div>
            <div class="flex items-center gap-3">@include('partials.lang', ['class' => '!border-white/40'])<a href="{{ t_url('login') }}" class="font-semibold bg-white/15 hover:bg-white/25 rounded px-2.5 py-1">{{ __('Login') }}</a></div>
        </div>
    </div>
    <header class="{{ ['light' => 'bg-white text-slate-800', 'dark' => 'bg-slate-900 text-white', 'primary' => 'bg-primary/95 text-white'][$header] }} shadow-sm sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3">
            <a href="{{ t_url('') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ $inst->logoUrl() }}" class="h-12 w-12 object-contain" alt="">
                <div class="min-w-0"><div class="font-bold text-lg leading-tight truncate">{{ $inst->name }}</div><div class="text-xs opacity-70 truncate">{{ $w['tagline'] ?? '' }}</div></div>
            </a>
            <button class="ml-auto lg:hidden p-2" @click="m=!m"><x-icon name="menu"/></button>
            <nav class="ml-auto hidden lg:flex items-center gap-1 text-sm font-medium">
                <a href="{{ t_url('') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Home') }}</a>
                @foreach ($menuPages ?? [] as $cat => $pages)
                    <div class="relative" x-data="{o:false}" @mouseenter="o=true" @mouseleave="o=false">
                        <button class="px-3 py-2 rounded hover:bg-black/5">{{ $catLabels[$cat] ?? ucfirst($cat) }} ▾</button>
                        <div x-show="o" x-cloak class="absolute left-0 top-full w-56 bg-white text-slate-700 shadow-lg rounded-lg py-1 border">
                            @foreach ($pages as $p)<a href="{{ t_url('page/'.$p->slug) }}" class="block px-4 py-2 hover:bg-primary/10">{{ $bn && $p->title_bn ? $p->title_bn : $p->title }}</a>@endforeach
                        </div>
                    </div>
                @endforeach
                <a href="{{ t_url('teachers') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Teachers') }}</a>
                <a href="{{ t_url('notices') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Notices') }}</a>
                <a href="{{ t_url('events') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Events') }}</a>
                @if ($w['show_results'] ?? true)<a href="{{ t_url('results') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Results') }}</a>@endif
                <a href="{{ t_url('gallery') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Gallery') }}</a>
                <a href="{{ t_url('contact') }}" class="px-3 py-2 rounded hover:bg-black/5">{{ __('Contact') }}</a>
                @if ($w['show_online_admission'] ?? true)<a href="{{ t_url('admission') }}" class="ml-2 btn-secondary">{{ __('Online Admission') }}</a>@endif
            </nav>
        </div>
        <nav x-show="m" x-cloak class="lg:hidden border-t px-4 py-2 grid gap-1 text-sm bg-white text-slate-700">
            <a href="{{ t_url('') }}" class="py-1.5">{{ __('Home') }}</a>
            @foreach ($menuPages ?? [] as $cat => $pages) @foreach ($pages as $p)<a href="{{ t_url('page/'.$p->slug) }}" class="py-1.5">{{ $bn && $p->title_bn ? $p->title_bn : $p->title }}</a>@endforeach @endforeach
            <a href="{{ t_url('teachers') }}" class="py-1.5">{{ __('Teachers') }}</a><a href="{{ t_url('notices') }}" class="py-1.5">{{ __('Notices') }}</a><a href="{{ t_url('events') }}" class="py-1.5">{{ __('Events') }}</a>
            <a href="{{ t_url('results') }}" class="py-1.5">{{ __('Results') }}</a><a href="{{ t_url('gallery') }}" class="py-1.5">{{ __('Gallery') }}</a><a href="{{ t_url('contact') }}" class="py-1.5">{{ __('Contact') }}</a>
            <a href="{{ t_url('admission') }}" class="py-1.5 font-semibold text-primary">{{ __('Online Admission') }}</a>
        </nav>
    </header>

    <main>
        @hasSection('hero')@yield('hero')@else
            <div class="bg-gradient-to-r from-primary to-primary/70 text-white"><div class="max-w-7xl mx-auto px-4 py-10"><h1 class="text-2xl md:text-3xl font-bold">@yield('title')</h1></div></div>
        @endif
        <div class="@yield('container', 'max-w-7xl mx-auto px-4 py-8')">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>

    <footer class="bg-slate-900 text-slate-300 mt-10">
        <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div><div class="flex items-center gap-2"><img src="{{ $inst->logoUrl() }}" class="h-10 w-10 bg-white rounded p-0.5" alt=""><b class="text-white">{{ $inst->name }}</b></div><p class="mt-3 opacity-80">{{ $w['footer_text'] ?? $w['tagline'] ?? '' }}</p>
                <div class="flex gap-3 mt-3">@if(!empty($w['facebook']))<a href="{{ $w['facebook'] }}" target="_blank" class="hover:text-white">Facebook</a>@endif @if(!empty($w['youtube']))<a href="{{ $w['youtube'] }}" target="_blank" class="hover:text-white">YouTube</a>@endif</div></div>
            <div><div class="text-white font-semibold mb-2">{{ __('Quick Links') }}</div><div class="grid grid-cols-2 gap-1">
                <a href="{{ t_url('notices') }}" class="hover:text-white">{{ __('Notices') }}</a><a href="{{ t_url('results') }}" class="hover:text-white">{{ __('Results') }}</a>
                <a href="{{ t_url('admission') }}" class="hover:text-white">{{ __('Online Admission') }}</a><a href="{{ t_url('teachers') }}" class="hover:text-white">{{ __('Teachers') }}</a>
                <a href="{{ t_url('gallery') }}" class="hover:text-white">{{ __('Gallery') }}</a><a href="{{ t_url('login') }}" class="hover:text-white">{{ __('Login') }}</a></div></div>
            <div><div class="text-white font-semibold mb-2">{{ __('Contact') }}</div><p>{{ $inst->address }}</p><p>{{ __('Phone') }}: {{ $inst->phone }} {{ $inst->alt_phone ? ', '.$inst->alt_phone : '' }}</p><p>{{ __('Email') }}: {{ $inst->email }}</p></div>
        </div>
        <div class="border-t border-white/10 text-center text-xs py-4 opacity-70">© {{ date('Y') }} {{ $inst->name }} · {{ __('Powered by') }} {{ config('app.name') }}</div>
    </footer>
    @stack('scripts')
</body>
</html>
