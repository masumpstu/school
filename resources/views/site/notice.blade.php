@extends('site.layout')
@section('title', $notice->title)
@section('content')
<div class="max-w-3xl"><div class="text-sm text-slate-500 mb-3">{{ fmt_date($notice->date, 'd F Y') }}</div><div class="whitespace-pre-line leading-relaxed">{{ $notice->body }}</div>
    @if ($notice->attachment)<a href="{{ upload_url($notice->attachment) }}" target="_blank" class="btn-primary mt-4"><x-icon name="download" class="w-4 h-4"/> {{ __('Download Attachment') }}</a>@endif</div>
@endsection
