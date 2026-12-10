@extends('site.layout')
@section('title', __('Home'))
@section('container', '')
@section('hero')
@php $dur = max(2, (int) ($w['slide_duration'] ?? 5)) * 1000; @endphp
@if (in_array('slider', $w['sections'] ?? ['slider']) && $sliders->count())
<div class="relative h-[260px] md:h-[460px] overflow-hidden bg-slate-900" x-data="{ i: 0, n: {{ $sliders->count() }} }" x-init="setInterval(() => i = (i + 1) % n, {{ $dur }})">
    @foreach ($sliders as $k => $s)
        <div class="absolute inset-0 transition-opacity duration-1000" :class="i === {{ $k }} ? 'opacity-100' : 'opacity-0'">
            <img src="{{ upload_url($s->image) }}" class="w-full h-full object-cover" alt="">
            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
            <div class="absolute bottom-0 left-0 right-0 max-w-7xl mx-auto px-4 pb-10 text-white">
                @if($s->title)<h2 class="text-2xl md:text-4xl font-bold">{{ $s->title }}</h2>@endif
                @if($s->subtitle)<p class="mt-2 text-base md:text-lg opacity-90">{{ $s->subtitle }}</p>@endif
                @if($s->link)<a href="{{ $s->link }}" class="btn-secondary mt-4">{{ __('Learn more') }}</a>@endif
            </div>
        </div>
    @endforeach
    <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-2">@foreach ($sliders as $k => $s)<button @click="i={{ $k }}" class="w-2.5 h-2.5 rounded-full" :class="i==={{ $k }} ? 'bg-white' : 'bg-white/50'"></button>@endforeach</div>
</div>
@else
<div class="bg-gradient-to-br from-primary to-primary/70 text-white"><div class="max-w-7xl mx-auto px-4 py-16 md:py-24"><h1 class="text-3xl md:text-5xl font-bold">{{ tenant()->name }}</h1><p class="mt-3 text-lg opacity-90">{{ $w['tagline'] ?? '' }}</p>
    <div class="mt-6 flex gap-3 flex-wrap"><a href="{{ t_url('admission') }}" class="btn-secondary">{{ __('Online Admission') }}</a><a href="{{ t_url('results') }}" class="btn bg-white text-primary">{{ __('Results') }}</a></div></div></div>
@endif
@endsection
@section('content')
@php $bn = app()->getLocale() === 'bn'; $sections = $w['sections'] ?? ['slider', 'cards', 'about', 'notices', 'stats', 'teachers', 'events', 'video', 'gallery', 'map']; @endphp
@foreach ($sections as $sec)
    @switch($sec)
        @case('cards')
            @if ($cards->count())
            <section class="max-w-7xl mx-auto px-4 -mt-8 relative z-10 grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach ($cards as $c)
                    <a href="{{ $c->link ? (str_starts_with($c->link, 'http') ? $c->link : t_url($c->link)) : '#' }}" class="rounded-xl bg-white shadow-lg p-5 hover:-translate-y-1 transition border-t-4" style="border-color: {{ $c->color }}">
                        <div class="text-3xl">{{ $c->icon }}</div><div class="font-bold mt-2">{{ $bn && $c->title_bn ? $c->title_bn : $c->title }}</div><p class="text-sm text-slate-500 mt-1">{{ \Illuminate\Support\Str::limit($c->body, 80) }}</p>
                    </a>
                @endforeach
            </section>
            @endif
            @break
        @case('about')
            <section class="max-w-7xl mx-auto px-4 py-12 grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2">
                    <h2 class="text-2xl font-bold text-primary mb-3">{{ __('About Us') }}</h2>
                    @if (!empty($w['about_image']))<img src="{{ upload_url($w['about_image']) }}" class="rounded-xl w-full max-h-72 object-cover mb-4" alt="">@endif
                    <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $w['about'] ?? '' }}</p>
                    @if (!empty($w['established']))<p class="mt-3 text-sm text-slate-500">{{ __('Established') }}: {{ $w['established'] }}</p>@endif
                </div>
                <div class="rounded-xl bg-slate-50 p-5 text-center border">
                    <img src="{{ !empty($w['principal_photo']) ? upload_url($w['principal_photo']) : avatar_url($w['principal_name'] ?? 'P') }}" class="w-28 h-28 rounded-full object-cover mx-auto border-4 border-white shadow" alt="">
                    <div class="font-bold mt-3">{{ $w['principal_name'] ?? __('Principal') }}</div><div class="text-xs text-slate-500">{{ __('Principal') }}</div>
                    <p class="text-sm text-slate-600 mt-3 italic">“{{ \Illuminate\Support\Str::limit($w['principal_message'] ?? '', 300) }}”</p>
                </div>
            </section>
            @break
        @case('notices')
            <section class="bg-slate-50 py-12"><div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-primary">{{ __('Notice Board') }}</h2><a href="{{ t_url('notices') }}" class="text-sm text-primary">{{ __('View all') }} →</a></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @forelse ($notices as $n)
                        <a href="{{ t_url('notices/'.$n->id) }}" class="flex gap-4 bg-white rounded-lg p-4 border hover:shadow"><div class="w-14 text-center rounded-lg bg-primary text-white py-1 shrink-0"><div class="text-xl font-bold leading-none">{{ \Carbon\Carbon::parse($n->date)->format('d') }}</div><div class="text-[11px]">{{ \Carbon\Carbon::parse($n->date)->translatedFormat('M Y') }}</div></div><div><div class="font-semibold">{{ $n->title }}</div><p class="text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($n->body, 90) }}</p></div></a>
                    @empty<p class="text-slate-400">{{ __('No notice.') }}</p>@endforelse
                </div>
            </div></section>
            @break
        @case('stats')
            <section class="bg-primary text-white py-10"><div class="max-w-7xl mx-auto px-4 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                @foreach ([__('Students') => $stats['students'], __('Teachers') => $stats['teachers'], __('Staff') => $stats['staff'], __('Classes') => $stats['classes']] as $l => $v)
                    <div><div class="text-4xl font-bold">{{ bn_digits($v) }}+</div><div class="opacity-80">{{ $l }}</div></div>
                @endforeach
            </div></section>
            @break
        @case('teachers')
            @if ($teachers->count())
            <section class="max-w-7xl mx-auto px-4 py-12">
                <div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-primary">{{ __('Our Teachers') }}</h2><a href="{{ t_url('teachers') }}" class="text-sm text-primary">{{ __('View all') }} →</a></div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach ($teachers as $t)<div class="rounded-xl border p-4 text-center hover:shadow"><img src="{{ $t->photoUrl() }}" class="w-24 h-24 rounded-full object-cover mx-auto" alt=""><div class="font-semibold mt-2">{{ $t->displayName() }}</div><div class="text-xs text-slate-500">{{ $t->designation?->name }}</div></div>@endforeach
                </div>
            </section>
            @endif
            @break
        @case('departments')
            @if ($academicPages->count())
            <section class="max-w-7xl mx-auto px-4 py-12"><h2 class="text-2xl font-bold text-primary mb-4">{{ __('Academic') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">@foreach ($academicPages as $p)<a href="{{ t_url('page/'.$p->slug) }}" class="rounded-xl border p-5 hover:shadow"><div class="font-semibold text-lg">{{ $bn && $p->title_bn ? $p->title_bn : $p->title }}</div><p class="text-sm text-slate-500 mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($bn && $p->body_bn ? $p->body_bn : $p->body), 120) }}</p></a>@endforeach</div>
            </section>
            @endif
            @break
        @case('events')
            @if ($events->count())
            <section class="bg-slate-50 py-12"><div class="max-w-7xl mx-auto px-4"><div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-primary">{{ __('Events') }}</h2><a href="{{ t_url('events') }}" class="text-sm text-primary">{{ __('View all') }} →</a></div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">@foreach ($events as $e)<div class="bg-white rounded-xl overflow-hidden border">@if($e->image)<img src="{{ upload_url($e->image) }}" class="h-36 w-full object-cover" alt="">@else<div class="h-36 bg-gradient-to-br from-primary/80 to-secondary/80"></div>@endif<div class="p-4"><div class="text-xs text-primary font-semibold">{{ fmt_date($e->start_date) }}</div><div class="font-semibold">{{ $e->title }}</div></div></div>@endforeach</div>
            </div></section>
            @endif
            @break
        @case('video')
            @php preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{6,})/', $w['video_url'] ?? '', $vm); @endphp
            @if (!empty($vm[1]))
            <section class="max-w-5xl mx-auto px-4 py-12"><h2 class="text-2xl font-bold text-primary mb-4 text-center">{{ __('Featured Video') }}</h2>
                <div class="aspect-video rounded-xl overflow-hidden shadow-lg"><iframe class="w-full h-full" src="https://www.youtube.com/embed/{{ $vm[1] }}" allowfullscreen loading="lazy"></iframe></div></section>
            @endif
            @break
        @case('gallery')
            @if ($gallery->count())
            <section class="max-w-7xl mx-auto px-4 py-12"><div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-primary">{{ __('Gallery') }}</h2><a href="{{ t_url('gallery') }}" class="text-sm text-primary">{{ __('View all') }} →</a></div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">@foreach ($gallery as $g)<img src="{{ upload_url($g->image) }}" title="{{ $g->title }}" class="rounded-lg h-40 w-full object-cover hover:opacity-90" alt="">@endforeach</div></section>
            @endif
            @break
        @case('map')
            <section class="max-w-7xl mx-auto px-4 py-12 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div><h2 class="text-2xl font-bold text-primary mb-3">{{ __('Contact') }}</h2><p>{{ tenant()->address }}</p><p class="mt-1">{{ __('Hotline') }}: <b>{{ $w['hotline'] ?? tenant()->phone }}</b></p><p>{{ __('Email') }}: {{ tenant()->email }}</p></div>
                @if (!empty($w['map_embed']))<iframe src="{{ $w['map_embed'] }}" class="w-full h-64 rounded-xl border" loading="lazy"></iframe>@endif
            </section>
            @break
    @endswitch
@endforeach
@endsection
