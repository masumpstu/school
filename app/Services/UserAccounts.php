<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;

/**
 * Creates / updates login accounts for employees, parents and students.
 * Default password = mobile number (or login ID when no mobile). Admin can reset it later.
 */
class UserAccounts
{
    public static function syncEmployee($emp): void
    {
        if ($emp->role === 'staff') {
            if ($emp->user_id) {
                User::whereKey($emp->user_id)->update(['is_active' => false]);
            }
            return;
        }
        $user = static::upsert($emp->user_id, [
            'name' => $emp->name,
            'login_id' => $emp->emp_id,
            'phone' => $emp->phone,
            'email' => $emp->email,
            'role' => $emp->role,
            'is_active' => $emp->login_active && $emp->status === 'active',
        ], $emp->phone ?: $emp->emp_id);
        if ($emp->user_id !== $user->id) {
            $emp->forceFill(['user_id' => $user->id])->saveQuietly();
        }
    }

    public static function syncGuardian($g): void
    {
        $phone = $g instanceof Guardian ? $g->primaryPhone() : ($g->guardian_phone ?: ($g->father_phone ?: $g->mother_phone));
        if (! $phone) {
            return;
        }
        $name = $g->guardian_name ?: ($g->father_name ?: ($g->mother_name ?: 'Parent'));
        $user = static::upsert($g->user_id, [
            'name' => $name, 'login_id' => $phone, 'phone' => $phone, 'email' => $g->email,
            'role' => 'parent', 'is_active' => (bool) $g->login_active,
        ], $phone);
        if ($g->user_id !== $user->id) {
            $g->forceFill(['user_id' => $user->id])->saveQuietly();
        }
    }

    public static function syncStudent(Student $s): void
    {
        $user = static::upsert($s->user_id, [
            'name' => $s->name, 'login_id' => $s->sid, 'phone' => $s->phone, 'email' => $s->email,
            'role' => 'student', 'is_active' => $s->status === 'active',
        ], $s->phone ?: $s->sid);
        if ($s->user_id !== $user->id) {
            $s->forceFill(['user_id' => $user->id])->saveQuietly();
        }
    }

    public static function remove(?int $userId): void
    {
        if ($userId) {
            User::where('institute_id', tid())->whereKey($userId)->delete();
        }
    }

    protected static function upsert(?int $userId, array $data, string $defaultPassword): User
    {
        $iid = tid();
        $user = $userId ? User::where('institute_id', $iid)->find($userId) : null;
        $data['login_id'] = static::uniqueLogin($data['login_id'], $user?->id);
        if ($user) {
            $user->update($data);
            return $user;
        }
        return User::create($data + ['institute_id' => $iid, 'password' => $defaultPassword]);
    }

    protected static function uniqueLogin(string $login, ?int $ignore): string
    {
        $base = $login;
        $i = 1;
        while (User::where('institute_id', tid())->where('login_id', $login)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $login = $base.'-'.(++$i);
        }
        return $login;
    }
}
