{{-- One CR80 ID card (54mm x 86mm). Vars: $p (student|employee), $template, $type, $maps --}}
@php
    $inst = tenant();
    $t = $template;
    $isStudent = $type === 'student';
    $c1 = $t->primary_color; $c2 = $t->accent_color;
    $lines = $isStudent ? [
        __('ID') => $p->sid, __('Class') => ($maps['classes'][$p->school_class_id] ?? '').(isset($maps['sections'][$p->section_id]) ? ' - '.$maps['sections'][$p->section_id] : ''),
        __('Roll') => $p->roll, __('Blood') => $p->blood_group, __('Guardian') => $p->guardian?->primaryPhone(),
    ] : [
        __('ID') => $p->emp_id, __('Designation') => $p->designation?->name, __('Blood') => $p->blood_group, __('Mobile') => $p->phone,
    ];
    $qr = ($isStudent ? 'Student' : 'Employee').": {$p->name}\nID: ".($isStudent ? $p->sid : $p->emp_id)."\n".$inst->name."\n".$inst->phone;
    $photo = $p->photoUrl();
    $design = $t->design;
@endphp
<div class="idc relative overflow-hidden bg-white text-slate-800" style="width:54mm;height:86mm;border-radius:3mm;box-shadow:0 0 0 .3mm #cbd5e1;font-size:7.5pt;@if($t->background)background:url('{{ upload_url($t->background) }}') center/cover;@endif">
    @if ($design === 'classic')
        <div style="background:{{ $c1 }};height:20mm" class="text-white text-center px-2 pt-2"><img src="{{ $inst->logoUrl() }}" class="h-6 mx-auto bg-white rounded p-0.5" alt=""><div class="font-bold leading-tight mt-0.5" style="font-size:8pt">{{ $inst->name }}</div></div>
        <div style="height:1.5mm;background:{{ $c2 }}"></div>
    @elseif ($design === 'modern')
        <div style="background:linear-gradient(135deg,{{ $c1 }},{{ $c2 }});height:30mm;border-bottom-left-radius:50% 20%;border-bottom-right-radius:50% 20%" class="text-white text-center px-2 pt-2"><div class="font-bold leading-tight" style="font-size:8pt">{{ $inst->name }}</div><div style="font-size:6pt" class="opacity-90">{{ $isStudent ? __('STUDENT ID CARD') : __('EMPLOYEE ID CARD') }}</div></div>
    @elseif ($design === 'minimal')
        <div class="flex items-center gap-1 px-2 pt-2"><img src="{{ $inst->logoUrl() }}" class="h-6" alt=""><div class="font-bold leading-tight" style="font-size:7.5pt;color:{{ $c1 }}">{{ $inst->name }}</div></div>
        <div class="mx-2 mt-1" style="height:.6mm;background:{{ $c2 }}"></div>
    @elseif ($design === 'bold')
        <div style="background:{{ $c1 }};height:86mm;width:9mm" class="absolute left-0 top-0 flex items-center justify-center"><div class="text-white font-bold tracking-widest" style="writing-mode:vertical-rl;transform:rotate(180deg);font-size:8pt">{{ $isStudent ? __('STUDENT') : __('STAFF') }}</div></div>
        <div class="pl-[10mm] pr-2 pt-2 text-center"><img src="{{ $inst->logoUrl() }}" class="h-6 mx-auto" alt=""><div class="font-bold leading-tight" style="font-size:7.5pt;color:{{ $c1 }}">{{ $inst->name }}</div></div>
    @else {{-- wave --}}
        <svg viewBox="0 0 200 80" preserveAspectRatio="none" class="absolute top-0 left-0 w-full" style="height:26mm"><path d="M0 0H200V55C150 80 120 40 80 60S20 70 0 55Z" fill="{{ $c1 }}"/><path d="M0 62C30 75 60 55 100 66S170 80 200 60V68C170 85 130 70 100 74S30 82 0 70Z" fill="{{ $c2 }}"/></svg>
        <div class="relative text-white text-center px-2 pt-2"><div class="font-bold leading-tight" style="font-size:8pt">{{ $inst->name }}</div></div>
    @endif

    <div class="relative text-center {{ $design === 'bold' ? 'pl-[9mm]' : '' }}" style="margin-top:{{ in_array($design, ['modern', 'wave']) ? '-12mm' : '2mm' }}">
        <img src="{{ $photo }}" class="mx-auto object-cover bg-white" style="width:20mm;height:23mm;border:.7mm solid {{ $c2 }};border-radius:{{ $design === 'modern' ? '50%' : '2mm' }}" alt="">
        <div class="font-bold mt-1 px-1 leading-tight" style="font-size:9pt;color:{{ $c1 }}">{{ $p->name }}</div>
        @if (!$isStudent && $p->designation)<div style="font-size:6.5pt" class="text-slate-500">{{ $p->designation->name }}</div>@endif
        <table class="mx-auto mt-1 text-left" style="font-size:6.5pt">
            @foreach ($lines as $k => $v) @if($v)<tr><td class="pr-1 text-slate-500">{{ $k }}</td><td>: {{ $v }}</td></tr>@endif @endforeach
        </table>
    </div>
    <div class="absolute bottom-0 left-0 right-0 flex items-end justify-between px-2 pb-1.5 {{ $design === 'bold' ? 'pl-[10mm]' : '' }}">
        @if ($t->show_qr)<div data-qr="{{ $qr }}" data-size="80" style="width:12mm;height:12mm"></div>@else<div></div>@endif
        <div class="text-center" style="font-size:6pt">@if($t->signature_image)<img src="{{ upload_url($t->signature_image) }}" class="h-5 mx-auto" alt="">@else<div class="h-5"></div>@endif<div class="border-t border-slate-400 px-1">{{ $t->signature_title ?: __('Principal') }}</div></div>
    </div>
    @if (in_array($design, ['classic', 'minimal']))<div class="absolute bottom-0 left-0 right-0" style="height:1.2mm;background:{{ $c1 }}"></div>@endif
</div>
