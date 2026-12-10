@extends('layouts.guest')
@section('title', '503')
@section('content')
<div class="min-h-screen flex items-center justify-center p-6"><div class="card card-b max-w-md text-center">
    <div class="text-6xl font-bold text-primary">503</div>
    <p class="text-slate-600 mt-3">{{ $exception?->getMessage() ?: __([403 => 'You do not have permission to view this page.', 404 => 'Page not found.', 419 => 'Session expired. Please refresh and try again.', 500 => 'Something went wrong. Please try again later.', 503 => 'We are under maintenance. Please come back soon.'][503]) }}</p>
    <div class="mt-5 flex gap-2 justify-center"><a href="javascript:history.back()" class="btn-light">{{ __('Back') }}</a><a href="{{ url('/') }}" class="btn-primary">{{ __('Home') }}</a></div>
</div></div>
@endsection
