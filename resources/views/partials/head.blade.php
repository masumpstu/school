<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ isset($institute) && $institute?->logo ? upload_url($institute->logo) : asset('favicon.svg') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>{!! \App\Support\Theme::css(isset($institute) && $institute ? $institute->setting('theme', []) : null) !!}</style>
