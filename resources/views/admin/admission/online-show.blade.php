@extends('layouts.app')
@section('title', __('Application').' #'.$app->application_no)
@section('content')
<div class="card max-w-3xl">
    <div class="card-h"><h2 class="font-semibold">{{ $app->name }}</h2>{!! \App\Support\Fields::html(['type' => 'select:approval'], $app->status, [], 'status') !!}</div>
    <div class="card-b flex gap-6 flex-wrap">
        @if ($app->photo)<img src="{{ upload_url($app->photo) }}" class="w-28 h-32 object-cover rounded border" alt="">@endif
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-sm flex-1">
            @foreach ([__('Name (Bangla)') => $app->name_bn, __('Class') => $app->schoolClass?->name, __('Group') => $app->studyGroup?->name, __('Session') => $app->academicSession?->name,
                __('Phone') => $app->phone, __('Email') => $app->email, __('Date of Birth') => fmt_date($app->dob), __('Gender') => __(ucfirst((string) $app->gender)),
                __('Blood Group') => $app->blood_group, __('Religion') => __(ucfirst((string) $app->religion)), __('Birth Registration No') => $app->birth_reg_no,
                __('Father Name') => $app->father_name, __('Father Phone') => $app->father_phone, __('Mother Name') => $app->mother_name, __('Mother Phone') => $app->mother_phone,
                __('Previous School') => $app->previous_school, __('Address') => $app->address] as $k => $v)
                <div class="flex border-b border-dashed py-1"><dt class="w-36 text-slate-500 shrink-0">{{ $k }}</dt><dd>{{ $v ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </div>
    @if ($app->status === 'pending')
        <div class="px-4 py-3 border-t flex gap-2 justify-end">
            <form method="POST" action="{{ t_url('admission/online/'.$app->id.'/reject') }}" data-confirm="{{ __('Reject this application?') }}">@csrf<button class="btn-danger">{{ __('Reject') }}</button></form>
            <form method="POST" action="{{ t_url('admission/online/'.$app->id.'/approve') }}">@csrf<button class="btn-success">{{ __('Approve & Admit') }}</button></form>
        </div>
    @endif
</div>
@endsection
