<?php

namespace App\Support;

use App\Models\RolePermission;

class Perm
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /** Modules every logged-in staff member can always use. */
    public const ALWAYS = ['dashboard', 'profile', 'my_application'];

    protected static array $cache = [];

    public static function allows($user, string $module, string $action = 'view'): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if (in_array($user->role, ['student', 'parent', 'superadmin'], true)) {
            return false;
        }
        if (in_array($module, static::ALWAYS, true)) {
            return true;
        }
        $perms = static::forRole($user->institute_id, $user->role);
        return in_array($action, $perms[$module] ?? [], true);
    }

    public static function forRole(?int $instituteId, string $role): array
    {
        $key = $instituteId.'|'.$role;
        if (! array_key_exists($key, static::$cache)) {
            $row = RolePermission::withoutGlobalScopes()->where('institute_id', $instituteId)->where('role', $role)->first();
            static::$cache[$key] = $row ? ($row->permissions ?? []) : static::defaults($role);
        }
        return static::$cache[$key];
    }

    public static function flush(): void
    {
        static::$cache = [];
    }

    public static function defaults(string $role): array
    {
        $all = self::ACTIONS;
        $view = ['view'];
        $map = [
            'accountant' => [
                'fee_types' => $all, 'fee_structures' => $all, 'fee_invoices' => $all, 'fee_collect' => $all, 'fee_payments' => $all,
                'due_list' => $all, 'due_reminder' => $all, 'accounts' => $all, 'voucher_heads' => $all, 'deposits' => $all,
                'expenses' => $all, 'transactions' => $view, 'salary_templates' => $all, 'salary_assign' => $all,
                'salary_payments' => $all, 'advance_salaries' => $all, 'students' => $view, 'products' => $view,
                'purchases' => $all, 'sales' => $all, 'sms_balance' => $view,
            ],
            'librarian' => [
                'book_categories' => $all, 'books' => $all, 'book_issues' => $all, 'students' => $view,
            ],
            'receptionist' => [
                'admission_enquiries' => $all, 'visitors' => $all, 'phone_calls' => $all, 'postals' => $all, 'complains' => $all,
                'front_office_setups' => $all, 'online_admissions' => $view, 'admission' => ['view', 'create'], 'students' => $view,
                'events' => $view, 'notices' => $view,
            ],
            'teacher' => [
                'routine_view' => $view, 'students' => $view, 'student_attendance' => ['view', 'create'], 'student_attendance_report' => $view,
                'homeworks' => $all, 'homework_report' => $view, 'mark_entry' => ['view', 'create'], 'result_report' => $view,
                'live_classes' => $all, 'live_report' => $view, 'study_materials' => $all, 'events' => $view, 'notices' => $view,
                'exam_schedules' => $view, 'class_routines' => $view,
            ],
        ];
        return $map[$role] ?? [];
    }
}
