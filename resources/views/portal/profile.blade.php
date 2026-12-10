@extends('layouts.app')
@section('title', __('My Profile'))
@section('content')
@include('portal._child')
@php $e = $child->enrollment; $g = $child->guardian; @endphp
<div class="card card-b">
    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2 text-sm">
        @foreach ([__('Name (Bangla)') => $child->name_bn, __('Class') => $e?->schoolClass?->name, __('Section') => $e?->section?->name, __('Roll') => $e?->roll, __('Group') => $e?->studyGroup?->name,
            __('Session') => $e?->academicSession?->name, __('Date of Birth') => fmt_date($child->dob), __('Gender') => __(ucfirst((string) $child->gender)), __('Blood Group') => $child->blood_group,
            __('Religion') => __(ucfirst((string) $child->religion)), __('Mobile') => $child->phone, __('Father Name') => $g?->father_name, __('Mother Name') => $g?->mother_name,
            __('Guardian Phone') => $g?->primaryPhone(), __('Present Address') => $child->present_address] as $k => $v)
            <div class="flex border-b border-dashed py-1"><dt class="w-40 text-slate-500 shrink-0">{{ $k }}</dt><dd class="font-medium">{{ $v ?: '—' }}</dd></div>
        @endforeach
    </dl>
</div>
@endsection
