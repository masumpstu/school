@extends('layouts.app')
@section('title', __('Birthday Wish'))
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
    <form method="POST" action="{{ t_url('sms/birthday') }}" class="card">
        @csrf
        <div class="card-h"><h3 class="font-semibold">{{ __('Automatic birthday SMS') }}</h3></div>
        <div class="card-b space-y-3">
            <label class="flex items-center gap-2"><input type="hidden" name="students" value="0"><input type="checkbox" name="students" value="1" class="rounded" @checked(tsetting('birthday.students'))> {{ __('Send to students (guardian phone)') }}</label>
            <label class="flex items-center gap-2"><input type="hidden" name="staff" value="0"><input type="checkbox" name="staff" value="1" class="rounded" @checked(tsetting('birthday.staff'))> {{ __('Send to teachers & staff') }}</label>
            <div><label class="label">{{ __('Message') }}</label><textarea name="template" rows="3" class="input" required>{{ tsetting('birthday.template', 'Happy Birthday {name}! Best wishes from {institute}.') }}</textarea><p class="text-xs text-slate-400 mt-1">{{ __('Sent every day at 9:00 AM by the scheduler (cron).') }}</p></div>
            <div class="flex justify-between"><label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="send_now" value="1" class="rounded"> {{ __('Also send today\'s wishes now') }}</label><button class="btn-primary">{{ __('Save') }}</button></div>
        </div>
    </form>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">🎂 {{ __("Today's Birthdays") }}</h3></div>
        <div class="card-b space-y-2">
            @forelse ($students->concat($staff) as $p)
                <div class="flex items-center gap-3"><img src="{{ $p->photoUrl() }}" class="w-9 h-9 rounded-full object-cover" alt=""><div><div class="font-medium">{{ $p->name }}</div><div class="text-xs text-slate-500">{{ $p->sid ?? $p->emp_id }}</div></div></div>
            @empty
                <p class="text-slate-400 text-sm">{{ __('No birthday today.') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
