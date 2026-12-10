@php
    $user = auth()->user();
    $navGroups = \App\Support\Nav::groups($user);
    $current = url()->current();
    $brand = isset($institute) && $institute ? $institute : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title', __('Dashboard')) · {{ $brand?->short_name ?: $brand?->name ?: config('app.name') }}</title>
    @stack('head')
</head>
<body x-data="{ side: false }" class="min-h-screen" @if(request('export') === 'print') data-autoprint="1" @endif>
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <div x-show="side" x-cloak @click="side=false" class="fixed inset-0 z-30 bg-black/40 lg:hidden no-print"></div>
    <aside :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:sticky top-0 z-40 h-screen w-64 shrink-0 bg-sidebar text-sidebartext transition-transform flex flex-col no-print">
        <div class="flex items-center gap-2 px-4 h-16 border-b border-white/10">
            <img src="{{ $brand ? $brand->logoUrl() : asset('images/logo.svg') }}" class="h-9 w-9 rounded-lg bg-white object-contain p-0.5" alt="">
            <div class="min-w-0">
                <div class="font-semibold text-sm leading-tight truncate text-white">{{ $brand?->short_name ?: $brand?->name ?: config('app.name') }}</div>
                <div class="text-[11px] opacity-70 truncate">{{ __(ucfirst($user->role === 'superadmin' ? 'Super Admin' : $user->role)) }} {{ __('Panel') }}</div>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-1 text-sm">
            @foreach ($navGroups as $g)
                @php
                    $open = ($g['open'] ?? false) || collect($g['items'])->contains(fn ($i) => $i['href'] !== '' && str_starts_with($current.'/', rtrim(strtok($i['href'], '?'), '/').'/'));
                @endphp
                @if (count($g['items']) === 1 && empty($g['open']))
                    @php $i = $g['items'][0]; @endphp
                    <a href="{{ $i['href'] }}" @if(!empty($i['target'])) target="_blank" @endif class="nav-link {{ $current === strtok($i['href'], '?') ? 'active' : '' }}">
                        <x-icon :name="$g['icon']" class="w-4.5 h-4.5 w-[18px] h-[18px]"/> {{ __($i['label']) }}
                    </a>
                @else
                    <div x-data="{ o: {{ $open ? 'true' : 'false' }} }">
                        <button type="button" @click="o=!o" class="nav-link w-full justify-between">
                            <span class="flex items-center gap-2"><x-icon :name="$g['icon'] ?? 'document'" class="w-[18px] h-[18px]"/> {{ __($g['label']) }}</span>
                            <span class="transition" :class="o && 'rotate-180'"><x-icon name="chevron" class="w-3.5 h-3.5"/></span>
                        </button>
                        <div x-show="o" x-cloak class="ml-4 mt-0.5 border-l border-white/10 pl-2 space-y-0.5">
                            @foreach ($g['items'] as $i)
                                <a href="{{ $i['href'] }}" @if(!empty($i['target'])) target="_blank" @endif
                                   class="block px-2 py-1 rounded text-[13px] {{ $current === strtok($i['href'], '?') ? 'bg-primary text-white' : 'hover:bg-white/10 hover:text-white opacity-90' }}">{{ __($i['label']) }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>
    </aside>

    {{-- Main --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-b border-slate-200 flex items-center gap-3 px-4 no-print">
            <button class="lg:hidden p-2 -ml-2 rounded hover:bg-slate-100" @click="side=true"><x-icon name="menu"/></button>
            <h1 class="font-semibold text-slate-800 truncate">@yield('title', __('Dashboard'))</h1>
            <div class="ml-auto flex items-center gap-3">
                @if ($brand && $user->role === 'admin')
                    <a href="{{ t_url('sms/balance') }}" class="hidden sm:inline-flex badge-blue">{{ __('SMS') }}: {{ number_format($brand->sms_balance) }}</a>
                @endif
                @include('partials.lang')
                <div class="relative" x-data="{o:false}" @click.outside="o=false">
                    <button @click="o=!o" class="flex items-center gap-2">
                        <img src="{{ avatar_url($user->name) }}" class="w-8 h-8 rounded-full" alt="">
                        <span class="hidden md:block text-sm font-medium max-w-[140px] truncate">{{ $user->name }}</span>
                    </button>
                    <div x-show="o" x-cloak class="absolute right-0 mt-2 w-48 card py-1 text-sm">
                        @if ($brand)
                            <a href="{{ t_url('profile') }}" class="block px-4 py-2 hover:bg-slate-50">{{ __('My Profile') }}</a>
                            <a href="{{ t_url('') }}" target="_blank" class="block px-4 py-2 hover:bg-slate-50">{{ __('Website') }}</a>
                            <form method="POST" action="{{ t_url('logout') }}">@csrf<button class="w-full text-left px-4 py-2 hover:bg-slate-50 text-red-600">{{ __('Logout') }}</button></form>
                        @else
                            <form method="POST" action="{{ route('sa.logout') }}">@csrf<button class="w-full text-left px-4 py-2 hover:bg-slate-50 text-red-600">{{ __('Logout') }}</button></form>
                        @endif
                    </div>
                </div>
            </div>
        </header>
        @if ($brand && $brand->onTrial())
            <div class="bg-amber-50 border-b border-amber-200 text-amber-800 text-xs px-4 py-1.5 no-print">
                {{ __('Free trial ends on :date', ['date' => fmt_date($brand->trial_ends_at)]) }} · <a class="underline font-semibold" href="{{ t_url('subscription') }}">{{ __('Subscribe now') }}</a>
            </div>
        @endif
        <main class="flex-1 p-4 md:p-6">
            @include('partials.flash')
            @yield('content')
        </main>
        <footer class="px-6 py-3 text-xs text-slate-400 no-print">© {{ date('Y') }} {{ $brand?->name ?? config('app.name') }} · {{ __('Powered by') }} {{ config('app.name') }}</footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
