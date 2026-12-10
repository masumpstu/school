@extends('layouts.app')
@section('title', $student->name)
@section('content')
@php $e = $student->enrollments->firstWhere('is_primary', true) ?? $student->enrollments->first(); $g = $student->guardian; @endphp
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="card card-b text-center">
        <img src="{{ $student->photoUrl() }}" class="w-28 h-28 rounded-full object-cover mx-auto border-4 border-primary/20" alt="">
        <h2 class="mt-3 text-lg font-bold">{{ $student->name }}</h2>
        <div class="text-slate-500">{{ $student->name_bn }}</div>
        <div class="mt-2 flex justify-center gap-2 flex-wrap">
            <span class="badge-blue">{{ __('ID') }}: {{ $student->sid }}</span>
            <span class="{{ $student->status === 'active' ? 'badge-green' : 'badge-red' }}">{{ __(ucfirst($student->status)) }}</span>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
            <div class="rounded-lg bg-emerald-50 p-2"><div class="font-bold text-emerald-700">{{ ($att['P'] ?? 0) + ($att['L'] ?? 0) }}</div><div class="text-[11px]">{{ __('Present') }}</div></div>
            <div class="rounded-lg bg-red-50 p-2"><div class="font-bold text-red-700">{{ $att['A'] ?? 0 }}</div><div class="text-[11px]">{{ __('Absent') }}</div></div>
            <div class="rounded-lg bg-amber-50 p-2"><div class="font-bold text-amber-700">{{ money($invoices->sum('due'), false) }}</div><div class="text-[11px]">{{ __('Due') }}</div></div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2 justify-center no-print">
            @if (auth()->user()->allows('students', 'edit'))<a href="{{ t_url('admission/'.$student->id.'/edit') }}" class="btn-primary btn-sm">{{ __('Edit') }}</a>@endif
            @if (auth()->user()->allows('fee_collect'))<a href="{{ t_url('fees/collect?student_id='.$student->id) }}" class="btn-success btn-sm">{{ __('Collect Fee') }}</a>@endif
            <a href="{{ t_url('cards/id?type=student&ids[]='.$student->id) }}" class="btn-light btn-sm">{{ __('ID Card') }}</a>
            <button onclick="window.print()" class="btn-light btn-sm">{{ __('Print') }}</button>
        </div>
    </div>
    <div class="card lg:col-span-2" x-data="{tab:'info'}">
        <div class="card-h no-print">
            <div class="flex gap-1 flex-wrap text-sm">
                @foreach (['info' => __('Information'), 'academic' => __('Academic'), 'fees' => __('Fees'), 'results' => __('Results')] as $k => $l)
                    <button @click="tab='{{ $k }}'" :class="tab==='{{ $k }}' ? 'bg-primary text-white' : 'hover:bg-slate-100'" class="px-3 py-1.5 rounded-md">{{ $l }}</button>
                @endforeach
            </div>
        </div>
        <div class="card-b" x-show="tab==='info'">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                @foreach ([
                    __('Class') => $e?->schoolClass?->name, __('Section') => $e?->section?->name, __('Roll') => $e?->roll, __('Group') => $e?->studyGroup?->name,
                    __('Session') => $e?->academicSession?->name, __('Branch') => $e?->branch?->name, __('Mobile') => $student->phone, __('Email') => $student->email,
                    __('Date of Birth') => fmt_date($student->dob), __('Gender') => __(ucfirst((string) $student->gender)), __('Blood Group') => $student->blood_group,
                    __('Religion') => __(ucfirst((string) $student->religion)), __('Birth Registration No') => $student->birth_reg_no, __('Admission Date') => fmt_date($student->admission_date),
                    __('Monthly Fee') => money($student->monthly_fee), __('Father Name') => $g?->father_name, __('Father Phone') => $g?->father_phone,
                    __('Mother Name') => $g?->mother_name, __('Mother Phone') => $g?->mother_phone, __('Present Address') => $student->present_address, __('Permanent Address') => $student->permanent_address,
                ] as $k => $v)
                    <div class="flex border-b border-dashed border-slate-200 py-1"><dt class="w-40 text-slate-500 shrink-0">{{ $k }}</dt><dd class="font-medium">{{ $v ?: '—' }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div class="card-b" x-show="tab==='academic'" x-cloak>
            <table class="table"><thead><tr><th>{{ __('Session') }}</th><th>{{ __('Class') }}</th><th>{{ __('Section') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Type') }}</th><th>{{ __('Subjects') }}</th></tr></thead>
                <tbody>@foreach ($student->enrollments as $en)<tr><td>{{ $en->academicSession?->name }}</td><td>{{ $en->schoolClass?->name }}</td><td>{{ $en->section?->name }}</td><td>{{ $en->roll }}</td><td>{{ $en->is_primary ? __('Main') : __('Additional') }}</td>
                    <td class="text-xs">@foreach ($en->subjects as $sub)<span class="badge-gray mr-1">{{ $subjects[$sub->subject_id] ?? '' }} @if($sub->subject_type !== 'compulsory')({{ __($sub->subject_type === 'fourth' ? '4th' : 'Optional') }})@endif</span>@endforeach</td></tr>@endforeach</tbody></table>
        </div>
        <div class="card-b" x-show="tab==='fees'" x-cloak>
            <h4 class="font-semibold mb-2">{{ __('Invoices') }}</h4>
            <table class="table"><thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Month') }}</th><th>{{ __('Total') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Due') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse ($invoices as $inv)<tr><td>{{ $inv->invoice_no }}</td><td>{{ $inv->title ?: month_label($inv->month) }}</td><td>{{ money($inv->total) }}</td><td>{{ money($inv->paid) }}</td><td class="text-red-600">{{ money($inv->due) }}</td><td>{!! \App\Support\Fields::html(['type' => 'select:invoice_status'], $inv->status, [], 'status') !!}</td></tr>@empty<tr><td colspan="6" class="text-slate-400 text-center">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
            <h4 class="font-semibold mt-4 mb-2">{{ __('Payments') }}</h4>
            <table class="table"><thead><tr><th>{{ __('Receipt No') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                <tbody>@forelse ($payments as $p)<tr><td><a class="text-primary" href="{{ t_url('fees/receipt/'.$p->id) }}">{{ $p->receipt_no }}</a></td><td>{{ fmt_date($p->paid_at) }}</td><td>{{ __(ucfirst($p->method)) }}</td><td class="text-right">{{ money($p->amount) }}</td></tr>@empty<tr><td colspan="4" class="text-slate-400 text-center">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
        </div>
        <div class="card-b" x-show="tab==='results'" x-cloak>
            <table class="table"><thead><tr><th>{{ __('Exam') }}</th><th>{{ __('Total') }}</th><th>{{ __('GPA') }}</th><th>{{ __('Grade') }}</th><th>{{ __('Position') }}</th><th></th></tr></thead>
                <tbody>@forelse ($results as $r)<tr><td>{{ $r->exam?->name }}</td><td>{{ $r->total_marks }}</td><td>{{ number_format($r->gpa, 2) }}</td><td>{{ $r->grade }}</td><td>{{ $r->class_position }}</td><td><a class="text-primary" href="{{ t_url('result/marksheet/'.$r->exam_id.'/'.$student->id) }}">{{ __('Marksheet') }}</a></td></tr>@empty<tr><td colspan="6" class="text-slate-400 text-center">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
        </div>
    </div>
</div>
@endsection
