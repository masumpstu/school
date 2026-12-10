@extends('layouts.guest')
@section('title', __('Suspended'))
@section('content')
<div class="min-h-screen flex items-center justify-center p-6"><div class="card card-b max-w-md text-center"><img src="{{ $institute->logoUrl() }}" class="h-16 mx-auto" alt=""><h1 class="text-xl font-bold mt-3">{{ $institute->name }}</h1><p class="text-slate-500 mt-2">{{ __('This institute account is temporarily suspended. Please contact support.') }}</p></div></div>
@endsection
