<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Per-institute selective backup / restore (JSON inside a ZIP, no mysqldump needed). */
class Backup
{
    public const GROUPS = [
        'students' => ['label' => 'Students & Parents', 'tables' => ['guardians', 'students', 'enrollments', 'enrollment_subjects', 'online_admissions']],
        'employees' => ['label' => 'Teachers & Employees', 'tables' => ['departments', 'designations', 'duty_shifts', 'salary_templates', 'employees']],
        'logins' => ['label' => 'User Logins', 'tables' => ['users']],
        'academic' => ['label' => 'Academic Setup', 'tables' => ['branches', 'academic_sessions', 'shifts', 'school_classes', 'sections', 'study_groups', 'subjects', 'class_subjects', 'class_routines']],
        'attendance' => ['label' => 'Attendance & Devices', 'tables' => ['student_attendances', 'employee_attendances', 'devices', 'device_logs']],
        'fees' => ['label' => 'Fees', 'tables' => ['fee_types', 'fee_structures', 'fee_invoices', 'fee_invoice_items', 'fee_payments', 'fee_payment_items']],
        'accounting' => ['label' => 'Office Accounting', 'tables' => ['accounts', 'voucher_heads', 'transactions']],
        'exams' => ['label' => 'Exams & Results', 'tables' => ['exam_terms', 'exam_halls', 'mark_components', 'mark_distributions', 'grades', 'exams', 'exam_schedules', 'marks', 'exam_results']],
        'hr' => ['label' => 'HR & Payroll', 'tables' => ['salary_payments', 'advance_salaries', 'leave_categories', 'leave_applications']],
        'library' => ['label' => 'Library', 'tables' => ['book_categories', 'books', 'book_issues']],
        'transport' => ['label' => 'Transport', 'tables' => ['vehicles', 'transport_routes', 'stoppages', 'transport_assigns']],
        'hostel' => ['label' => 'Hostel', 'tables' => ['hostels', 'room_types', 'hostel_rooms', 'hostel_allocations']],
        'front_office' => ['label' => 'Front Office', 'tables' => ['front_office_setups', 'admission_enquiries', 'visitors', 'phone_calls', 'postals', 'complains']],
        'inventory' => ['label' => 'Inventory', 'tables' => ['inventory_categories', 'brands', 'units', 'suppliers', 'stores', 'customers', 'products', 'purchases', 'purchase_items', 'sales', 'sale_items', 'issues', 'issue_items']],
        'communication' => ['label' => 'SMS & Email', 'tables' => ['sms_templates', 'email_templates', 'campaigns', 'message_logs']],
        'website' => ['label' => 'Website, Events & Notices', 'tables' => ['web_sliders', 'web_pages', 'web_galleries', 'web_cards', 'event_types', 'events', 'notices']],
        'others' => ['label' => 'Homework, Live Class, Materials, Cards', 'tables' => ['homeworks', 'homework_evaluations', 'live_classes', 'study_materials', 'card_templates', 'certificate_templates', 'issued_certificates']],
        'settings' => ['label' => 'Settings & Permissions', 'tables' => ['role_permissions']],
    ];

    public static function dir(): string
    {
        $d = storage_path('app/backups/'.tid());
        if (! is_dir($d)) {
            mkdir($d, 0775, true);
        }
        return $d;
    }

    public static function create(array $groups): array
    {
        $groups = array_values(array_intersect($groups, array_keys(self::GROUPS)));
        $tables = [];
        foreach ($groups as $g) {
            foreach (self::GROUPS[$g]['tables'] as $t) {
                $tables[$t] = DB::table($t)->where('institute_id', tid())->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            }
        }
        $payload = [
            'meta' => ['app' => 'edusoft', 'version' => 1, 'institute_id' => tid(), 'slug' => tenant()->slug, 'created_at' => now()->toDateTimeString(), 'groups' => $groups],
            'institute' => in_array('settings', $groups, true) ? collect(tenant()->getAttributes())->except(['id', 'slug', 'plan_id', 'trial_ends_at', 'subscription_ends_at', 'status', 'sms_balance'])->all() : null,
            'tables' => $tables,
        ];
        $name = 'backup-'.now()->format('Ymd-His').'.zip';
        $path = static::dir().'/'.$name;
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('backup.json', json_encode($payload, JSON_UNESCAPED_UNICODE));
        $zip->close();
        return ['file' => $name, 'size' => filesize($path), 'groups' => $groups];
    }

    public static function read(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException(__('Invalid backup file.'));
        }
        $json = $zip->getFromName('backup.json');
        $zip->close();
        $data = json_decode((string) $json, true);
        if (! is_array($data) || ($data['meta']['app'] ?? null) !== 'edusoft') {
            throw new \RuntimeException(__('Invalid backup file.'));
        }
        return $data;
    }

    /** mode: replace = delete current data of chosen groups and restore; merge = only add rows that do not exist. */
    public static function restore(array $data, array $groups, string $mode): int
    {
        $sameInstitute = (int) ($data['meta']['institute_id'] ?? 0) === tid();
        if ($mode === 'replace' && ! $sameInstitute) {
            throw new \RuntimeException(__('Replace mode is only allowed with a backup of this same institute. Use merge mode.'));
        }
        $count = 0;
        DB::transaction(function () use ($data, $groups, $mode, $sameInstitute, &$count) {
            foreach ($groups as $g) {
                if (! isset(self::GROUPS[$g])) {
                    continue;
                }
                $tables = self::GROUPS[$g]['tables'];
                if ($mode === 'replace') {
                    foreach (array_reverse($tables) as $t) {
                        $q = DB::table($t)->where('institute_id', tid());
                        if ($t === 'users') {
                            $q->where('id', '!=', auth()->id());
                        }
                        $q->delete();
                    }
                }
                foreach ($tables as $t) {
                    $rows = $data['tables'][$t] ?? [];
                    if (! $rows) {
                        continue;
                    }
                    $cols = Schema::getColumnListing($t);
                    foreach (array_chunk($rows, 200) as $chunk) {
                        $insert = [];
                        $existing = DB::table($t)->whereIn('id', array_column($chunk, 'id'))->pluck('id')->all();
                        foreach ($chunk as $r) {
                            if (in_array($r['id'], $existing, true) || ($t === 'users' && (int) $r['id'] === auth()->id())) {
                                continue;
                            }
                            if (! $sameInstitute) {
                                unset($r['id']);
                            }
                            $r['institute_id'] = tid();
                            $insert[] = array_intersect_key($r, array_flip($cols));
                        }
                        if ($insert) {
                            DB::table($t)->insert($insert);
                            $count += count($insert);
                        }
                    }
                }
            }
            if (in_array('settings', $groups, true) && ! empty($data['institute'])) {
                $allowed = ['name', 'short_name', 'eiin', 'reg_no', 'email', 'phone', 'alt_phone', 'website', 'address', 'post_office', 'postal_code', 'logo', 'receipt_footer', 'settings'];
                tenant()->forceFill(array_intersect_key($data['institute'], array_flip($allowed)))->save();
            }
        });
        return $count;
    }
}
