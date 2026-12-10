@php $inst = tenant(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title')</title>
    <style>@media print { .page-break { page-break-after: always; } } body{background:#fff}</style>
    @stack('head')
</head>
<body class="bg-white text-slate-900" @if(request('autoprint', $autoprint ?? false)) data-autoprint="1" @endif>
    <div class="no-print sticky top-0 z-10 bg-slate-900 text-white px-4 py-2 flex items-center gap-3 text-sm">
        <button onclick="window.print()" class="btn-primary btn-sm">{{ __('Print / Save as PDF') }}</button>
        <button onclick="history.back()" class="btn-light btn-sm">{{ __('Back') }}</button>
        <span class="opacity-70 hidden sm:inline">{{ __('Tip: choose "Save as PDF" as the printer to download a PDF.') }}</span>
    </div>
    @hasSection('noheader')
    @else
        @if ($inst)
            <div class="max-w-5xl mx-auto px-6 pt-6 text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="{{ $inst->logoUrl() }}" class="h-14 w-14 object-contain" alt="">
                    <div>
                        <div class="text-xl font-bold">{{ $inst->name }}</div>
                        <div class="text-xs text-slate-600">{{ $inst->address }} @if($inst->phone) · {{ __('Phone') }}: {{ $inst->phone }} @endif @if($inst->eiin) · EIIN: {{ $inst->eiin }} @endif</div>
                    </div>
                </div>
                <div class="mt-3 inline-block border-b-2 border-slate-800 font-semibold px-4">@yield('title')</div>
            </div>
        @endif
    @endif
    <div class="@yield('wrap', 'max-w-5xl mx-auto p-6')">
        @yield('content')
    </div>
</body>
</html>
