@extends('layouts.guest')
@section('title', '429')
@section('content')
<div class="min-h-screen flex items-center justify-center p-6"><div class="card card-b max-w-md text-center">
    <div class="text-6xl font-bold text-primary">429</div>
    <p class="text-slate-600 mt-3">{{ __('Too many attempts. Please wait a minute and try again.') }}</p>
    <div class="mt-5"><a href="javascript:history.back()" class="btn-light">{{ __('Back') }}</a></div>
</div></div>
@endsection
