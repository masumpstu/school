{{-- Reusable filter bar. Vars: $opt (StudentQuery::filterOptions), $only (array of filters to show), $extra (slot html) --}}
@php $only = $only ?? ['branch_id', 'academic_session_id', 'school_class_id', 'section_id', 'study_group_id', 'q']; @endphp
@if (empty($noForm))<form method="GET" class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-2 items-end no-print">@else<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-2 items-end no-print">@endif
    @if (in_array('branch_id', $only))
        <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['branches'] as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    @endif
    @if (in_array('academic_session_id', $only))
        <div><label class="label">{{ __('Session') }}</label><select name="academic_session_id" class="input"><option value="">{{ __('Current') }}</option>@foreach ($opt['sessions'] as $id => $n)<option value="{{ $id }}" @selected(request('academic_session_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    @endif
    @if (in_array('school_class_id', $only))
        <div><label class="label">{{ __('Class') }} @if(!empty($classRequired))<span class="text-red-500">*</span>@endif</label><select name="school_class_id" class="input" @required(!empty($classRequired))><option value="">{{ __('All') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}" @selected(request('school_class_id') == $c->id)>{{ app()->getLocale() === 'bn' && $c->name_bn ? $c->name_bn : $c->name }}</option>@endforeach</select></div>
    @endif
    @if (in_array('section_id', $only))
        <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('All') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}" @selected(request('section_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    @endif
    @if (in_array('study_group_id', $only))
        <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['groups'] as $id => $n)<option value="{{ $id }}" @selected(request('study_group_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    @endif
    @if (in_array('shift_id', $only))
        <div><label class="label">{{ __('Shift') }}</label><select name="shift_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['shifts'] as $id => $n)<option value="{{ $id }}" @selected(request('shift_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    @endif
    {!! $extra ?? '' !!}
    @if (in_array('q', $only))
        <div class="col-span-2 md:col-span-1"><label class="label">{{ __('Search') }}</label><input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Name / ID / Roll') }}"></div>
    @endif
    <div class="flex gap-2"><button class="btn-primary">{{ $button ?? __('Search') }}</button>@if (empty($noForm))<a href="{{ url()->current() }}" class="btn-light">{{ __('Reset') }}</a>@endif</div>
@if (empty($noForm))</form>@else</div>@endif
