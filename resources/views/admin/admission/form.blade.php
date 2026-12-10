@extends('layouts.app')
@section('title', $student ? __('Edit Student') : __('Create Admission'))
@section('content')
@php
    $p = $prefill;
    $g = $student?->guardian;
    $v = fn ($k, $def = null) => old($k, $student?->{$k} ?? ($p?->{$k} ?? $def));
    $ev = fn ($k, $def = null) => old($k, $enrollment?->{$k} ?? ($p?->{$k} ?? $def));
    $gv = fn ($k) => old($k, $g?->{$k} ?? ($p?->{$k} ?? null));
    $csData = $classSubjects->map(fn ($c) => ['class' => $c->school_class_id, 'group' => $c->study_group_id, 'subject' => $c->subject_id, 'type' => $c->subject_type, 'name' => $c->subject?->name])->values();
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $student ? t_url('admission/'.$student->id) : t_url('admission/store') }}"
      x-data="{
        mode: '{{ old('parent_mode', $student ? 'new' : 'new') }}',
        cls: '{{ $ev('school_class_id') }}', grp: '{{ $ev('study_group_id') }}',
        cs: @js($csData),
        chosen: @js(array_map('strval', array_keys(array_filter($chosen, fn($t) => $t === 'optional')))),
        fourth: '{{ old('fourth_subject', array_search('fourth', $chosen) ?: '') }}',
        list(type) { return this.cs.filter(c => String(c.class) === String(this.cls) && (!c.group || String(c.group) === String(this.grp)) && c.type === type); },
        photo: null,
      }">
    @csrf
    @if ($student) @method('PUT') @endif
    @if ($p)<input type="hidden" name="online_id" value="{{ $p->id }}">@endif

    <div class="card mb-4">
        <div class="card-h"><h3 class="font-semibold">{{ __('Academic Information') }}</h3>@if($p)<span class="badge-yellow">{{ __('From online application') }} #{{ $p->application_no }}</span>@endif</div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div><label class="label">{{ __('Student ID (SID)') }} *</label><input name="sid" value="{{ old('sid', $sid) }}" class="input bg-slate-50" required></div>
            <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input">@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected($ev('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Session') }} *</label><select name="academic_session_id" class="input" required>@foreach ($sessions as $id => $n)<option value="{{ $id }}" @selected($ev('academic_session_id', current_session()?->id) == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Class') }} *</label><select name="school_class_id" x-model="cls" class="input" required><option value="">{{ __('Select') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" x-model="grp" class="input"><option value="">{{ __('None') }}</option>@foreach ($groups as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('Select') }}</option>@foreach ($sections as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}" @selected($ev('section_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Shift') }}</label><select name="shift_id" class="input"><option value="">{{ __('Select') }}</option>@foreach ($shifts as $id => $n)<option value="{{ $id }}" @selected($ev('shift_id') == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Roll') }}</label><input name="roll" value="{{ $ev('roll') }}" class="input"></div>
            <div><label class="label">{{ __('Admission Date') }}</label><input type="date" name="admission_date" value="{{ $v('admission_date', now()->toDateString()) }}" class="input"></div>
            <div><label class="label">{{ __('Fee Start Month') }}</label><input type="month" name="fee_start_month" value="{{ $ev('fee_start_month', now()->format('Y-m')) }}" class="input"></div>
            <div><label class="label">{{ __('Enrollment Status') }}</label><select name="enrollment_status" class="input">@foreach (enum_options('enrollment_status') as $k => $l)<option value="{{ $k }}" @selected($ev('enrollment_status', 'regular') === $k)>{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Monthly Fee') }} (Tk)</label><input type="number" step="0.01" name="monthly_fee" value="{{ $v('monthly_fee', 0) }}" class="input"><p class="text-xs text-slate-400 mt-1">{{ __('Leave 0 to use class fee setup') }}</p></div>
        </div>
        <div class="px-4 pb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-lg border border-dashed p-3">
                <div class="text-sm font-semibold mb-1">{{ __('Compulsory Subjects') }}</div>
                <div class="flex flex-wrap gap-1"><template x-for="c in list('compulsory')"><span class="badge-blue" x-text="c.name"></span></template><span x-show="!list('compulsory').length" class="text-xs text-slate-400">{{ __('Configure in Class-Subject Config') }}</span></div>
            </div>
            <div class="rounded-lg border border-dashed p-3 space-y-2">
                <div>
                    <div class="text-sm font-semibold mb-1">{{ __('Optional Subjects') }}</div>
                    <div class="flex flex-wrap gap-3"><template x-for="c in list('optional')"><label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" name="optional_subjects[]" :value="c.subject" :checked="chosen.includes(String(c.subject))" class="rounded"> <span x-text="c.name"></span></label></template><span x-show="!list('optional').length" class="text-xs text-slate-400">—</span></div>
                </div>
                <div>
                    <div class="text-sm font-semibold mb-1">{{ __('4th Subject') }}</div>
                    <select name="fourth_subject" x-model="fourth" class="input"><option value="">{{ __('None') }}</option><template x-for="c in list('fourth')"><option :value="c.subject" x-text="c.name" :selected="String(c.subject)===String(fourth)"></option></template></select>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-h"><h3 class="font-semibold">{{ __('Student Information') }}</h3></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <div class="md:col-span-2"><label class="label">{{ __('Student Name (English)') }} *</label><input name="name" value="{{ $v('name') }}" class="input" required></div>
            <div class="md:col-span-2"><label class="label">{{ __('Student Name (Bangla)') }}</label><input name="name_bn" value="{{ $v('name_bn') }}" class="input"></div>
            <div><label class="label">{{ __('Mobile') }}</label><input name="phone" value="{{ $v('phone') }}" class="input" placeholder="01XXXXXXXXX"></div>
            <div><label class="label">{{ __('Email') }}</label><input type="email" name="email" value="{{ $v('email') }}" class="input"></div>
            <div><label class="label">{{ __('Birth Registration No') }}</label><input name="birth_reg_no" value="{{ $v('birth_reg_no') }}" class="input"></div>
            <div><label class="label">{{ __('Date of Birth') }}</label><input type="date" name="dob" value="{{ $v('dob') }}" class="input"></div>
            <div><label class="label">{{ __('Gender') }}</label><select name="gender" class="input"><option value="">{{ __('Select') }}</option>@foreach (enum_options('gender') as $k => $l)<option value="{{ $k }}" @selected($v('gender') === $k)>{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Blood Group') }}</label><select name="blood_group" class="input"><option value="">{{ __('Select') }}</option>@foreach (enum_options('blood_group') as $k => $l)<option value="{{ $k }}" @selected($v('blood_group') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Religion') }}</label><select name="religion" class="input"><option value="">{{ __('Select') }}</option>@foreach (enum_options('religion') as $k => $l)<option value="{{ $k }}" @selected($v('religion') === $k)>{{ __($l) }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('Status') }}</label><select name="status" class="input"><option value="active" @selected($v('status', 'active') === 'active')>{{ __('Active') }}</option><option value="inactive" @selected($v('status') === 'inactive')>{{ __('Inactive') }}</option></select></div>
            <div class="md:col-span-2 flex items-center gap-3">
                <img :src="photo || '{{ $student ? $student->photoUrl() : ($p?->photo ? upload_url($p->photo) : avatar_url('?')) }}'" class="w-16 h-16 rounded-full object-cover border" alt="">
                <div class="flex-1"><label class="label">{{ __('Photo') }}</label><input type="file" name="photo" accept="image/*" class="input py-1.5" @change="photo = URL.createObjectURL($event.target.files[0])"></div>
            </div>
            <div class="md:col-span-2"><label class="label">{{ __('Present Address') }}</label><textarea name="present_address" rows="2" class="input">{{ $v('present_address', $p?->address) }}</textarea></div>
            <div class="md:col-span-2"><label class="label">{{ __('Permanent Address') }}</label><textarea name="permanent_address" rows="2" class="input">{{ $v('permanent_address') }}</textarea></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-h">
            <h3 class="font-semibold">{{ __('Parents') }}</h3>
            <div class="inline-flex rounded-md border overflow-hidden text-sm">
                <button type="button" @click="mode='existing'" :class="mode==='existing' ? 'bg-primary text-white' : 'bg-white'" class="px-3 py-1.5">{{ __('Existing Parent') }}</button>
                <button type="button" @click="mode='new'" :class="mode==='new' ? 'bg-primary text-white' : 'bg-white'" class="px-3 py-1.5">{{ $student ? __('Edit Parent') : __('New Parent') }}</button>
            </div>
            <input type="hidden" name="parent_mode" :value="mode">
        </div>
        <div class="card-b" x-show="mode==='existing'" x-cloak>
            <p class="text-sm text-slate-500 mb-2">{{ __('Search an existing parent by name or phone (useful for siblings).') }}</p>
            <div class="max-w-lg">@include('admin.resource.field', ['name' => 'guardian_id', 'f' => ['type' => 'rel:guardians:father_name', 'label' => 'Parent', 'rules' => 'nullable', 'ajax' => true], 'value' => old('guardian_id', $student?->guardian_id), 'options' => []])</div>
        </div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 gap-4" x-show="mode==='new'">
            <div><label class="label">{{ __('Father Name') }}</label><input name="father_name" value="{{ $gv('father_name') }}" class="input"></div>
            <div><label class="label">{{ __('Father Phone') }}</label><input name="father_phone" value="{{ $gv('father_phone') }}" class="input" placeholder="01XXXXXXXXX"></div>
            <div><label class="label">{{ __('Father Occupation') }}</label><input name="father_occupation" value="{{ $gv('father_occupation') }}" class="input"></div>
            <div><label class="label">{{ __('Mother Name') }}</label><input name="mother_name" value="{{ $gv('mother_name') }}" class="input"></div>
            <div><label class="label">{{ __('Mother Phone') }}</label><input name="mother_phone" value="{{ $gv('mother_phone') }}" class="input" placeholder="01XXXXXXXXX"></div>
            <div><label class="label">{{ __('Mother Occupation') }}</label><input name="mother_occupation" value="{{ $gv('mother_occupation') }}" class="input"></div>
            <div><label class="label">{{ __('Guardian Name') }} <span class="text-xs text-slate-400">({{ __('if different') }})</span></label><input name="guardian_name" value="{{ $gv('guardian_name') }}" class="input"></div>
            <div><label class="label">{{ __('Guardian Phone') }}</label><input name="guardian_phone" value="{{ $gv('guardian_phone') }}" class="input"></div>
            <div><label class="label">{{ __('Relation') }}</label><input name="guardian_relation" value="{{ $gv('guardian_relation') }}" class="input"></div>
            <p class="md:col-span-3 text-xs text-slate-500">{{ __('A parent login is created automatically with the phone number (password = phone number).') }}</p>
        </div>
    </div>

    @unless ($student)
        <div class="card mb-4 card-b flex flex-wrap items-end gap-4">
            <div><label class="label">{{ __('Admission Fee (optional invoice)') }}</label><input type="number" step="0.01" name="admission_fee" value="{{ old('admission_fee') }}" class="input w-48" placeholder="0"></div>
            <p class="text-xs text-slate-500">{{ __('If given, an unpaid admission fee invoice will be created for this student.') }}</p>
        </div>
    @endunless

    <div class="flex justify-end gap-2">
        <a href="{{ t_url('students') }}" class="btn-light">{{ __('Cancel') }}</a>
        <button class="btn-primary px-6">{{ $student ? __('Update') : __('Complete Admission') }}</button>
    </div>
</form>
@endsection
