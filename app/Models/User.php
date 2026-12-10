<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = ['admin', 'accountant', 'librarian', 'receptionist', 'teacher', 'parent', 'student'];
    public const STAFF_ROLES = ['admin', 'accountant', 'librarian', 'receptionist', 'teacher'];

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin' && $this->institute_id === null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function guardian()
    {
        return $this->hasOne(Guardian::class);
    }

    public function allows(string $module, string $action = 'view'): bool
    {
        return \App\Support\Perm::allows($this, $module, $action);
    }
}
