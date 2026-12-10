@extends('layouts.app')
@section('title', __('Website Settings'))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ t_url('website/settings') }}" x-data="{tab:'general'}">
    @csrf
    <div class="card">
        <div class="card-h">
            <div class="flex gap-1 flex-wrap text-sm">
                @foreach (['general' => __('General'), 'theme' => __('Theme & Appearance'), 'home' => __('Homepage Sections'), 'footer' => __('Footer')] as $k => $l)
                    <button type="button" @click="tab='{{ $k }}'" :class="tab==='{{ $k }}'?'bg-primary text-white':'hover:bg-slate-100'" class="px-3 py-1.5 rounded-md">{{ $l }}</button>
                @endforeach
            </div>
            <a href="{{ t_url('') }}" target="_blank" class="btn-light btn-sm"><x-icon name="eye" class="w-4 h-4"/> {{ __('Preview Website') }}</a>
        </div>
        <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4" x-show="tab==='general'">
            <div><label class="label">{{ __('Tagline') }}</label><input name="tagline" value="{{ $w['tagline'] ?? '' }}" class="input"></div>
            <div><label class="label">{{ __('Established') }}</label><input name="established" value="{{ $w['established'] ?? '' }}" class="input" placeholder="1995"></div>
            <div class="md:col-span-2"><label class="label">{{ __('About Institute') }}</label><textarea name="about" rows="4" class="input">{{ $w['about'] ?? '' }}</textarea></div>
            <div><label class="label">{{ __('About Image') }}</label><input type="file" name="about_image" accept="image/*" class="input py-1.5">@if(!empty($w['about_image']))<img src="{{ upload_url($w['about_image']) }}" class="h-16 mt-1 rounded" alt="">@endif</div>
            <div><label class="label">{{ __('Principal Name') }}</label><input name="principal_name" value="{{ $w['principal_name'] ?? '' }}" class="input"></div>
            <div class="md:col-span-2"><label class="label">{{ __('Principal Message') }}</label><textarea name="principal_message" rows="3" class="input">{{ $w['principal_message'] ?? '' }}</textarea></div>
            <div><label class="label">{{ __('Principal Photo') }}</label><input type="file" name="principal_photo" accept="image/*" class="input py-1.5">@if(!empty($w['principal_photo']))<img src="{{ upload_url($w['principal_photo']) }}" class="h-16 mt-1 rounded" alt="">@endif</div>
            <div class="space-y-2 pt-6">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_online_admission" value="1" class="rounded" @checked($w['show_online_admission'] ?? true)> {{ __('Show Online Admission form') }}</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_results" value="1" class="rounded" @checked($w['show_results'] ?? true)> {{ __('Show published results') }}</label>
            </div>
        </div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 gap-4" x-show="tab==='theme'" x-cloak>
            <div><label class="label">{{ __('Website Primary Color') }}</label><input type="color" name="primary" value="{{ $w['primary'] ?? \App\Support\Theme::values()['primary'] }}" class="input h-10 p-1"><p class="text-xs text-slate-400 mt-1">{{ __('Fonts and panel colors are in Setting → Font & Color.') }}</p></div>
            <div><label class="label">{{ __('Header Style') }}</label><select name="header_style" class="input">@foreach (['light' => __('Light'), 'dark' => __('Dark'), 'primary' => __('Primary Color')] as $k => $l)<option value="{{ $k }}" @selected(($w['header_style'] ?? 'light') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Logo') }}</label><div class="flex items-center gap-2"><img src="{{ tenant()->logoUrl() }}" class="h-10" alt=""><a href="{{ t_url('settings/institute') }}" class="text-primary text-sm">{{ __('Change in Institute Setting') }}</a></div></div>
        </div>
        <div class="card-b space-y-4" x-show="tab==='home'" x-cloak>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><label class="label">{{ __('Slide Duration (seconds)') }}</label><input type="number" name="slide_duration" min="2" max="30" value="{{ $w['slide_duration'] ?? 5 }}" class="input"></div>
                <div><label class="label">{{ __('Hotline') }}</label><input name="hotline" value="{{ $w['hotline'] ?? '' }}" class="input"></div>
                <div><label class="label">{{ __('Featured Video (YouTube URL)') }}</label><input name="video_url" value="{{ $w['video_url'] ?? '' }}" class="input" placeholder="https://www.youtube.com/watch?v=..."></div>
                <div class="md:col-span-3"><label class="label">{{ __('Google Map embed (iframe code or URL)') }}</label><input name="map_embed" value="{{ $w['map_embed'] ?? '' }}" class="input" placeholder="https://www.google.com/maps/embed?pb=..."></div>
            </div>
            <div>
                <label class="label">{{ __('Sections & Order') }}</label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach ($all as $i => $k) @continue(!isset($sections[$k]))
                        <div class="flex items-center gap-3 rounded-lg border p-2">
                            <input type="number" name="order[{{ $k }}]" value="{{ ($pos = array_search($k, $order)) !== false ? $pos + 1 : $i + 20 }}" class="input w-16 py-1 text-center">
                            <label class="flex items-center gap-2 text-sm flex-1"><input type="checkbox" name="enabled[]" value="{{ $k }}" class="rounded" @checked(in_array($k, $order))> {{ __($sections[$k]) }}</label>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-400 mt-1">{{ __('Smaller number shows first. Manage slider, cards, pages and gallery from their own menus.') }}</p>
            </div>
        </div>
        <div class="card-b grid grid-cols-1 md:grid-cols-2 gap-4" x-show="tab==='footer'" x-cloak>
            <div class="md:col-span-2"><label class="label">{{ __('Footer Text') }}</label><textarea name="footer_text" rows="2" class="input">{{ $w['footer_text'] ?? '' }}</textarea></div>
            <div><label class="label">Facebook</label><input name="facebook" value="{{ $w['facebook'] ?? '' }}" class="input"></div>
            <div><label class="label">YouTube</label><input name="youtube" value="{{ $w['youtube'] ?? '' }}" class="input"></div>
        </div>
        <div class="px-4 py-3 border-t text-right"><button class="btn-primary">{{ __('Save') }}</button></div>
    </div>
</form>
@endsection
