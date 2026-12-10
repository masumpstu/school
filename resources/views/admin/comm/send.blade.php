@extends('layouts.app')
@section('title', __('Send SMS / Email'))
@section('content')
<form method="POST" action="{{ t_url('sms/send') }}" class="grid grid-cols-1 xl:grid-cols-3 gap-4"
      x-data="{ channel: 'sms', audience: 'guardians', msg: '', subject: '',
                get credits(){ const u = /[^\x00-\x7F]/.test(this.msg); const l = this.msg.length; if(!l) return 0; return u ? (l<=70?1:Math.ceil(l/67)) : (l<=160?1:Math.ceil(l/153)); } }">
    @csrf
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Compose') }}</h3>
            <div class="inline-flex rounded-md border overflow-hidden text-sm">
                <label class="px-3 py-1.5 cursor-pointer" :class="channel==='sms' && 'bg-primary text-white'"><input type="radio" name="channel" value="sms" x-model="channel" class="sr-only">SMS</label>
                <label class="px-3 py-1.5 cursor-pointer" :class="channel==='email' && 'bg-primary text-white'"><input type="radio" name="channel" value="email" x-model="channel" class="sr-only">{{ __('Email') }}</label>
            </div></div>
        <div class="card-b space-y-3">
            <div><label class="label">{{ __('Campaign Title') }} *</label><input name="title" class="input" required value="{{ old('title') }}"></div>
            <div x-show="channel==='sms'"><label class="label">{{ __('SMS Template') }}</label><select class="input" @change="msg = $event.target.value"><option value="">—</option>@foreach ($smsTemplates as $t)<option value="{{ $t->body }}">{{ $t->name }}</option>@endforeach</select></div>
            <div x-show="channel==='email'" x-cloak class="grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('Email Template') }}</label><select class="input" @change="const o=$event.target.selectedOptions[0]; subject=o.dataset.subject||''; msg=o.value"><option value="">—</option>@foreach ($emailTemplates as $t)<option value="{{ $t->body }}" data-subject="{{ $t->subject }}">{{ $t->name }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Subject') }} *</label><input name="subject" x-model="subject" class="input"></div>
            </div>
            <div><label class="label">{{ __('Message') }} *</label><textarea name="message" x-model="msg" rows="6" class="input" required></textarea>
                <div class="flex justify-between text-xs text-slate-500 mt-1"><span>{{ __('Placeholders') }}: {name} {class} {roll} {due} {institute} {date}</span><span x-show="channel==='sms'"><span x-text="msg.length"></span> {{ __('chars') }} · <span x-text="credits"></span> SMS</span></div></div>
        </div>
    </div>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Recipients') }}</h3></div>
        <div class="card-b space-y-3">
            <div class="grid grid-cols-1 gap-1 text-sm">
                @foreach (['guardians' => __('Guardians of students'), 'students' => __('Students'), 'teachers' => __('Teachers'), 'employees' => __('All employees'), 'custom' => __('Custom numbers / emails')] as $k => $l)
                    <label class="inline-flex items-center gap-2"><input type="radio" name="audience" value="{{ $k }}" x-model="audience" class="text-primary"> {{ $l }}</label>
                @endforeach
            </div>
            <div><label class="label">{{ __('Branch') }}</label><select name="branch_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['branches'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            <div x-show="['guardians','students'].includes(audience)" class="space-y-3">
                <div><label class="label">{{ __('Class') }}</label><select name="school_class_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['classes'] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Section') }}</label><select name="section_id" class="input" data-depends="school_class_id"><option value="">{{ __('All') }}</option>@foreach ($opt['sections'] as $s)<option value="{{ $s->id }}" data-parent="{{ $s->school_class_id }}">{{ $s->name }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('Group') }}</label><select name="study_group_id" class="input"><option value="">{{ __('All') }}</option>@foreach ($opt['groups'] as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
            </div>
            <div x-show="audience==='custom'" x-cloak><label class="label">{{ __('Numbers / Emails') }}</label><textarea name="numbers" rows="4" class="input" placeholder="017XXXXXXXX, 018XXXXXXXX"></textarea></div>
            <div class="rounded bg-slate-50 p-2 text-sm">{{ __('SMS Balance') }}: <b>{{ tenant()->sms_balance }}</b></div>
            <button class="btn-primary w-full">{{ __('Send Now') }}</button>
        </div>
    </div>
</form>
<div class="card mt-4"><div class="card-h"><h3 class="font-semibold">{{ __('Recent Campaigns') }}</h3></div>
    <table class="table"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Title') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Total') }}</th><th>{{ __('Sent') }}</th><th>{{ __('Failed') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>@forelse ($campaigns as $c)<tr><td>{{ fmt_date($c->created_at, 'd M h:i A') }}</td><td><a class="text-primary" href="{{ t_url('sms/report?campaign_id='.$c->id) }}">{{ $c->title }}</a></td><td>{{ strtoupper($c->channel) }}</td><td>{{ $c->total }}</td><td class="text-emerald-600">{{ $c->sent }}</td><td class="text-red-600">{{ $c->failed }}</td><td><span class="badge-gray">{{ __(ucfirst($c->status)) }}</span></td></tr>@empty<tr><td colspan="7" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>@endforelse</tbody></table>
</div>
@endsection
