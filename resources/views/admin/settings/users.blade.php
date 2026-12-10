@extends('layouts.app')
@section('title', __('Users & Password Reset'))
@section('content')
@if (auth()->user()->isAdmin())
<details class="card mb-4"><summary class="card-h cursor-pointer font-semibold">{{ __('Create office user (admin / accountant / librarian / receptionist)') }}</summary>
    <form method="POST" action="{{ t_url('settings/users') }}" class="card-b grid grid-cols-1 md:grid-cols-6 gap-3 items-end">@csrf
        <div><label class="label">{{ __('Name') }}</label><input name="name" class="input" required></div>
        <div><label class="label">{{ __('Login ID') }}</label><input name="login_id" class="input" required></div>
        <div><label class="label">{{ __('Mobile') }}</label><input name="phone" class="input"></div>
        <div><label class="label">{{ __('Password') }}</label><input name="password" type="text" class="input" required></div>
        <div><label class="label">{{ __('Role') }}</label><select name="role" class="input"><option value="admin">{{ __('Admin') }}</option><option value="accountant">{{ __('Accountant') }}</option><option value="librarian">{{ __('Librarian') }}</option><option value="receptionist">{{ __('Receptionist') }}</option></select></div>
        <button class="btn-primary">{{ __('Create') }}</button>
    </form>
    <p class="px-4 pb-3 text-xs text-slate-500">{{ __('Tip: teachers & staff get logins automatically from the Employee list; parents and students from Admission.') }}</p>
</details>
@endif
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('All Logins') }}</h3>@include('partials.export-bar', ['noExcel' => true])</div>
    <form class="px-4 py-3 border-b flex flex-wrap gap-2 items-end no-print">
        <div><label class="label">{{ __('Role') }}</label><select name="role" class="input"><option value="">{{ __('All') }}</option>@foreach (\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ __(ucfirst($r)) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Search') }}</label><input name="q" value="{{ request('q') }}" class="input"></div>
        <button class="btn-primary">{{ __('Filter') }}</button>
    </form>
    <div class="overflow-x-auto"><table class="table" id="data-table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Login ID') }}</th><th>{{ __('Mobile') }}</th><th>{{ __('Last Login') }}</th><th>{{ __('Status') }}</th><th class="no-export">{{ __('Reset Password') }}</th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr><td>{{ $u->name }}</td><td><span class="badge-blue">{{ __(ucfirst($u->role)) }}</span></td><td class="font-mono text-xs">{{ $u->login_id }}</td><td>{{ $u->phone }}</td><td class="text-xs">{{ $u->last_login_at?->diffForHumans() ?? __('Never') }}</td>
                <td><form method="POST" action="{{ t_url('settings/users/'.$u->id.'/toggle') }}">@csrf<button class="{{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? __('Active') : __('Inactive') }}</button></form></td>
                <td class="no-export"><form method="POST" action="{{ t_url('settings/users/'.$u->id.'/password') }}" class="flex gap-1">@csrf<input name="password" class="input py-1 w-32" placeholder="{{ __('New password') }}" required minlength="6"><button class="btn-light btn-sm">{{ __('Reset') }}</button></form></td></tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="px-4 py-3">{{ $users->links() }}</div>
</div>
@endsection
