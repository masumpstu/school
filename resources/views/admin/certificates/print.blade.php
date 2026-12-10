@extends('layouts.print')
@section('title', $t->title)
@section('noheader', true)
@section('wrap', 'p-0')
@push('head')
<style>
    @page { size: A4 landscape; margin: 0; }
    .cert { width: 297mm; height: 210mm; position: relative; overflow: hidden; page-break-after: always; -webkit-print-color-adjust: exact; print-color-adjust: exact; background: #fffdf8; margin: 0 auto 10px; }
    .cert .inner { position: absolute; inset: 14mm; display: flex; flex-direction: column; align-items: center; text-align: center; }
    @media screen { .cert { box-shadow: 0 2px 12px rgba(0,0,0,.15); } }
</style>
@endpush
@section('content')
@php $inst = tenant(); $c1 = $t->primary_color; $c2 = $t->accent_color; $d = $t->design; @endphp
@foreach ($certs as $c)
<div class="cert">
    {{-- ===== Decorative frame per design ===== --}}
    @if ($d === 'royal')
        <div style="position:absolute;inset:6mm;border:3mm solid {{ $c1 }}"></div>
        <div style="position:absolute;inset:10mm;border:.8mm solid {{ $c2 }}"></div>
        @foreach (['top:4mm;left:4mm', 'top:4mm;right:4mm', 'bottom:4mm;left:4mm', 'bottom:4mm;right:4mm'] as $pos)<div style="position:absolute;{{ $pos }};width:16mm;height:16mm;background:{{ $c2 }};transform:rotate(45deg)"></div>@endforeach
    @elseif ($d === 'modern')
        <div style="position:absolute;left:0;top:0;bottom:0;width:22mm;background:linear-gradient(180deg,{{ $c1 }},{{ $c2 }})"></div>
        <div style="position:absolute;right:-30mm;top:-30mm;width:110mm;height:110mm;border-radius:50%;background:{{ $c1 }};opacity:.08"></div>
        <div style="position:absolute;right:20mm;bottom:-40mm;width:90mm;height:90mm;border-radius:50%;background:{{ $c2 }};opacity:.12"></div>
    @elseif ($d === 'elegant')
        <div style="position:absolute;inset:8mm;border:1mm solid {{ $c2 }}"></div>
        <div style="position:absolute;inset:11mm;border:.3mm solid {{ $c2 }}"></div>
        <div style="position:absolute;inset:0;background:radial-gradient(circle at 50% 50%, transparent 60%, {{ $c2 }}22 100%)"></div>
    @elseif ($d === 'minimal')
        <div style="position:absolute;left:14mm;right:14mm;top:12mm;height:1.5mm;background:{{ $c1 }}"></div>
        <div style="position:absolute;left:14mm;right:14mm;bottom:12mm;height:1.5mm;background:{{ $c2 }}"></div>
    @else {{-- geometric --}}
        <svg style="position:absolute;inset:0" width="100%" height="100%" viewBox="0 0 297 210" preserveAspectRatio="none">
            <polygon points="0,0 70,0 0,60" fill="{{ $c1 }}"/><polygon points="0,0 40,0 0,100" fill="{{ $c2 }}" opacity=".7"/>
            <polygon points="297,210 227,210 297,150" fill="{{ $c1 }}"/><polygon points="297,210 257,210 297,110" fill="{{ $c2 }}" opacity=".7"/>
            <rect x="10" y="10" width="277" height="190" fill="none" stroke="{{ $c1 }}" stroke-width=".6"/>
        </svg>
    @endif

    <div class="inner" style="{{ $d === 'modern' ? 'left:34mm' : '' }}">
        <div style="display:flex;align-items:center;gap:4mm;margin-top:4mm">
            <img src="{{ $inst->logoUrl() }}" style="height:20mm;width:20mm;object-fit:contain" alt="">
            <div>
                <div style="font-size:20pt;font-weight:700;color:{{ $c1 }}">{{ $inst->name }}</div>
                <div style="font-size:9pt;color:#475569">{{ $inst->address }} @if($inst->eiin) · EIIN: {{ $inst->eiin }} @endif</div>
            </div>
        </div>
        <div style="margin-top:7mm;font-size:{{ $d === 'elegant' ? '30pt' : '26pt' }};font-weight:700;letter-spacing:1px;color:{{ $d === 'minimal' ? '#0f172a' : $c1 }};{{ $d === 'elegant' ? 'font-family:Tiro Bangla, Georgia, serif;font-style:italic' : '' }}">{{ $t->title }}</div>
        <div style="width:60mm;height:1mm;background:{{ $c2 }};margin:2mm auto 0"></div>
        <div style="font-size:9pt;color:#64748b;margin-top:2mm">{{ __('Serial') }}: {{ $c['issued']->serial }}</div>
        <div style="margin-top:9mm;font-size:14pt;line-height:1.9;max-width:215mm;color:#1e293b">{!! $c['body'] !!}</div>
        <div style="margin-top:auto;width:100%;display:flex;justify-content:space-between;align-items:flex-end;padding:0 10mm 2mm">
            <div style="text-align:center;width:55mm"><div style="height:12mm"></div><div style="border-top:.4mm solid #334155;padding-top:1mm;font-size:10pt">{{ $t->left_signature ?: __('Class Teacher') }}</div></div>
            @if ($t->show_qr)
                <div style="text-align:center"><div data-qr="{{ route('verify', $c['issued']->code) }}" data-size="120" style="width:22mm;height:22mm;margin:auto"></div><div style="font-size:7pt;color:#64748b;margin-top:1mm">{{ __('Scan to verify') }}</div></div>
            @else
                <div style="font-size:10pt">{{ __('Date') }}: {{ fmt_date($c['issued']->issued_at, 'd F Y') }}</div>
            @endif
            <div style="text-align:center;width:55mm">@if($t->signature_image)<img src="{{ upload_url($t->signature_image) }}" style="height:12mm;margin:auto" alt="">@else<div style="height:12mm"></div>@endif<div style="border-top:.4mm solid #334155;padding-top:1mm;font-size:10pt">{{ $t->right_signature ?: __('Principal') }}</div></div>
        </div>
    </div>
</div>
@endforeach
@endsection
