@extends('layouts.app')
@section('title', __('Institute Setting'))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ t_url('settings/institute') }}" class="space-y-4">
    @csrf
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Institute Information') }}</h3></div>
        <div class="card-b grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2"><label class="label">{{ __('Institute Name') }} *</label><input name="name" value="{{ old('name', $i->name) }}" class="input" required></div>
            <div><label class="label">{{ __('Short Name') }}</label><input name="short_name" value="{{ old('short_name', $i->short_name) }}" class="input"></div>
            <div><label class="label">EIIN</label><input name="eiin" value="{{ old('eiin', $i->eiin) }}" class="input"></div>
            <div><label class="label">{{ __('Registration Number') }}</label><input name="reg_no" value="{{ old('reg_no', $i->reg_no) }}" class="input"></div>
            <div><label class="label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email', $i->email) }}" class="input"></div>
            <div><label class="label">{{ __('Phone') }}</label><input name="phone" value="{{ old('phone', $i->phone) }}" class="input"></div>
            <div><label class="label">{{ __('Alternate Phone') }}</label><input name="alt_phone" value="{{ old('alt_phone', $i->alt_phone) }}" class="input"></div>
            <div><label class="label">{{ __('Website') }}</label><input name="website" value="{{ old('website', $i->website) }}" class="input"></div>
            <div class="md:col-span-2"><label class="label">{{ __('Address') }}</label><input name="address" value="{{ old('address', $i->address) }}" class="input"></div>
            <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('Post Office') }}</label><input name="post_office" value="{{ old('post_office', $i->post_office) }}" class="input"></div><div><label class="label">{{ __('Postal Code') }}</label><input name="postal_code" value="{{ old('postal_code', $i->postal_code) }}" class="input"></div></div>
            <div class="flex items-center gap-3"><img src="{{ $i->logoUrl() }}" class="h-14 w-14 object-contain border rounded" alt=""><div class="flex-1"><label class="label">{{ __('Logo') }}</label><input type="file" name="logo" accept="image/*" class="input py-1.5"></div></div>
            <div class="md:col-span-2"><label class="label">{{ __('Receipt Footer') }}</label><input name="receipt_footer" value="{{ old('receipt_footer', $i->receipt_footer) }}" class="input" placeholder="{{ __('e.g. Fees once paid are not refundable.') }}"></div>
            <div class="md:col-span-3 text-xs text-slate-500">{{ __('Public website') }}: <a class="text-primary" target="_blank" href="{{ t_url('') }}">{{ t_url('') }}</a> · {{ __('Login page') }}: <a class="text-primary" target="_blank" href="{{ t_url('login') }}">{{ t_url('login') }}</a></div>
        </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card">
            <div class="card-h"><h3 class="font-semibold">{{ __('Attendance & Library') }}</h3></div>
            <div class="card-b grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('Student late after') }}</label><input type="time" name="student_late_after" value="{{ $i->setting('attendance.student_late_after', '09:15') }}" class="input"></div>
                <div><label class="label">{{ __('Library fine per day') }}</label><input type="number" step="0.01" name="fine_per_day" value="{{ $i->setting('library.fine_per_day', 5) }}" class="input"></div>
                <label class="col-span-2 flex items-center gap-2 text-sm"><input type="checkbox" name="absent_sms" value="1" class="rounded" @checked($i->setting('attendance.absent_sms'))> {{ __('Auto SMS to guardian when a student is absent') }}</label>
                <div class="col-span-2"><label class="label">{{ __('Absent SMS text') }}</label><textarea name="absent_template" rows="2" class="input">{{ $i->setting('attendance.absent_template') }}</textarea></div>
            </div>
        </div>
        <div class="card">
            <div class="card-h"><h3 class="font-semibold">{{ __('Email (SMTP)') }}</h3></div>
            <div class="card-b grid grid-cols-2 gap-3">
                @php $s = $i->setting('smtp', []); @endphp
                <div><label class="label">{{ __('SMTP Host') }}</label><input name="smtp_host" value="{{ $s['host'] ?? '' }}" class="input" placeholder="mail.yourdomain.com"></div>
                <div><label class="label">{{ __('Port') }}</label><input name="smtp_port" value="{{ $s['port'] ?? 587 }}" class="input"></div>
                <div><label class="label">{{ __('Username') }}</label><input name="smtp_username" value="{{ $s['username'] ?? '' }}" class="input"></div>
                <div><label class="label">{{ __('Password') }}</label><input type="password" name="smtp_password" class="input" placeholder="{{ !empty($s['password']) ? '••••••' : '' }}"></div>
                <div><label class="label">{{ __('Encryption') }}</label><select name="smtp_encryption" class="input">@foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => __('None')] as $k => $l)<option value="{{ $k }}" @selected(($s['encryption'] ?? 'tls') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="label">{{ __('From Email') }}</label><input name="smtp_from" value="{{ $s['from'] ?? '' }}" class="input"></div>
            </div>
        </div>
    </div>
    <div class="text-right"><button class="btn-primary px-8">{{ __('Save') }}</button></div>
</form>
@endsection
