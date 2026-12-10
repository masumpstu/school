@extends('site.layout')
@php $bn = app()->getLocale() === 'bn'; @endphp
@section('title', $bn && $page->title_bn ? $page->title_bn : $page->title)
@section('content')
<article class="max-w-4xl">
    @if ($page->image)<img src="{{ upload_url($page->image) }}" class="w-full rounded-xl mb-6 max-h-96 object-cover" alt="">@endif
    <div class="prose max-w-none leading-relaxed space-y-3">{!! \App\Support\Html::clean($bn && $page->body_bn ? $page->body_bn : $page->body) !!}</div>
</article>
@endsection
