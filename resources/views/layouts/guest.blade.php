<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    <title>@yield('title') · {{ isset($institute) && $institute ? $institute->name : config('app.name') }}</title>
</head>
<body class="min-h-screen bg-gradient-to-br from-primary/10 via-white to-secondary/10">
    <div class="absolute top-4 right-4">@include('partials.lang')</div>
    @yield('content')
</body>
</html>
