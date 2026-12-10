@extends('site.layout')
@section('title', __('Online Admission'))
@section('content')
<form method="POST" action="{{ t_url('admission') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6">
    @csrf
    <input type="text" name="website_url" class="hidden" tabindex="-1" autocomplete="off">
    <div class="rounded-xl border p-5"><h2 class="font-semibold text-lg mb-3">{{ __('Admission Information') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="label">{{ __('Class') }} *</label><select name="school_class_id" class="input" required><option value="">{{ __('Select') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(old('school_class_id') == $c->id)>{{ app()->getLocale() === 'bn' && $c->name_bn ? $c->name_bn : $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" class="input"><option value="">{{ __('None') }}</option>@foreach ($groups as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Previous School') }}</label><input name="previous_school" value="{{ old('previous_school') }}" class="input"></div>
        </div></div>
    <div class="rounded-xl border p-5"><h2 class="font-semibold text-lg mb-3">{{ __('Student Information') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="label">{{ __('Student Name (English)') }} *</label><input name="name" value="{{ old('name') }}" class="input" required></div>
            <div><label class="label">{{ __('Student Name (Bangla)') }}</label><input name="name_bn" value="{{ old('name_bn') }}" class="input"></div>
            <div><label class="label">{{ __('Mobile') }} *</label><input name="phone" value="{{ old('phone') }}" class="input" required placeholder="01XXXXXXXXX"></div>
            <div><label class="label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email') }}" class="input"></div>
            <div><label class="label">{{ __('Date of Birth') }}</label><input type="date" name="dob" value="{{ old('dob') }}" class="input"></div>
            <div><label class="label">{{ __('Gender') }} *</label><select name="gender" class="input" required>@foreach (enum_options('gender') as $k => $l)<option value="{{ $k }}" @selected(old('gender') === $k)>{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Blood Group') }}</label><select name="blood_group" class="input"><option value="">—</option>@foreach (enum_options('blood_group') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Religion') }}</label><select name="religion" class="input"><option value="">—</option>@foreach (enum_options('religion') as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Birth Registration No') }}</label><input name="birth_reg_no" value="{{ old('birth_reg_no') }}" class="input"></div>
            <div><label class="label">{{ __('Photo') }} (max 1MB)</label><input type="file" name="photo" accept="image/*" class="input py-1.5"></div>
        </div></div>
    <div class="rounded-xl border p-5"><h2 class="font-semibold text-lg mb-3">{{ __('Parents') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="label">{{ __('Father Name') }} *</label><input name="father_name" value="{{ old('father_name') }}" class="input" required></div>
            <div><label class="label">{{ __('Father Phone') }}</label><input name="father_phone" value="{{ old('father_phone') }}" class="input"></div>
            <div><label class="label">{{ __('Mother Name') }} *</label><input name="mother_name" value="{{ old('mother_name') }}" class="input" required></div>
            <div><label class="label">{{ __('Mother Phone') }}</label><input name="mother_phone" value="{{ old('mother_phone') }}" class="input"></div>
            <div class="md:col-span-2"><label class="label">{{ __('Address') }} *</label><textarea name="address" rows="2" class="input" required>{{ old('address') }}</textarea></div>
        </div></div>
    <button class="btn-primary px-8 py-3 text-base">{{ __('Submit Application') }}</button>
</form>
@endsection
