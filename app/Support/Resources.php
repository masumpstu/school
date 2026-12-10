<?php

namespace App\Support;

use App\Models\Record;
use App\Services\Accounting;
use App\Services\UserAccounts;
use Illuminate\Support\Str;

/**
 * Registry for the generic CRUD engine (ResourceController).
 * Each resource = one permission module key.
 *
 * Field: f(type, label, rules, flags, extra)
 *   type: text|textarea|richtext|number|decimal|date|time|datetime|email|tel|url|color|bool|image|file|password
 *         select:<enum key> | rel:<table>[:labelColumn]
 *   flags: list (show in table), search, filter, wide (full-width), nocreate, noedit
 *   extra: depends => parent field (for dependent dropdowns), ajax => true (searchable remote select), default => value
 */
class Resources
{
    protected static ?array $defs = null;

    public static function f(string $type, string $label, string $rules = 'nullable', array $flags = [], array $extra = []): array
    {
        return array_merge(['type' => $type, 'label' => $label, 'rules' => $rules, 'flags' => $flags], $extra);
    }

    public static function get(string $key): ?array
    {
        $all = static::all();
        if (! isset($all[$key])) {
            return null;
        }
        $d = $all[$key];
        $d['key'] = $key;
        $d['table'] ??= $key;
        $d['fixed'] ??= [];
        $d['order'] ??= ['id', 'desc'];
        $d['create'] ??= true;
        $d['edit'] ??= true;
        $d['delete'] ??= true;
        $d['actions'] ??= [];
        $d['perm'] ??= $key;
        return $d;
    }

    public static function all(): array
    {
        if (static::$defs !== null) {
            return static::$defs;
        }
        $f = fn (...$a) => static::f(...$a);
        $branch = fn () => $f('rel:branches', 'Branch', 'nullable', ['list', 'filter']);
        $class = fn ($flags = ['list', 'filter'], $rules = 'required') => $f('rel:school_classes', 'Class', $rules, $flags);
        $section = fn ($rules = 'nullable') => $f('rel:sections', 'Section', $rules, ['list', 'filter'], ['depends' => 'school_class_id']);
        $student = fn ($rules = 'required') => $f('rel:students', 'Student', $rules, ['list'], ['ajax' => true]);
        $employee = fn ($label = 'Employee', $rules = 'required', $flags = ['list', 'filter']) => $f('rel:employees', $label, $rules, $flags, ['ajax' => true]);
        $name = fn ($label = 'Name') => $f('text', $label, 'required|max:255', ['list', 'search']);

        return static::$defs = [
            // ------------------------------------------------ Academic
            'academic_sessions' => ['title' => 'Academic Session', 'order' => ['id', 'desc'], 'fields' => [
                'name' => $name('Session Name'),
                'start_date' => $f('date', 'Start Date', 'nullable|date', ['list']),
                'end_date' => $f('date', 'End Date', 'nullable|date|after_or_equal:start_date', ['list']),
                'is_current' => $f('bool', 'Current Session', 'boolean', ['list']),
            ], 'saved' => function ($row) {
                if ($row->is_current) {
                    Record::for('academic_sessions')->where('id', '!=', $row->id)->update(['is_current' => false]);
                }
            }],
            'shifts' => ['title' => 'Shift', 'fields' => [
                'name' => $name(),
                'start_time' => $f('time', 'Start Time', 'nullable', ['list']),
                'end_time' => $f('time', 'End Time', 'nullable', ['list']),
            ]],
            'school_classes' => ['title' => 'Class', 'order' => ['sort_order', 'asc'], 'fields' => [
                'name' => $name('Class Name'),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list', 'search']),
                'numeric_name' => $f('number', 'Numeric Value', 'nullable|integer', ['list']),
                'sort_order' => $f('number', 'Sort Order', 'nullable|integer', ['list']),
            ]],
            'sections' => ['title' => 'Section', 'fields' => [
                'school_class_id' => $class(),
                'name' => $name('Section Name'),
                'capacity' => $f('number', 'Capacity', 'nullable|integer|min:0', ['list']),
            ]],
            'subjects' => ['title' => 'Subject', 'order' => ['id', 'asc'], 'fields' => [
                'name' => $name('Subject Name'),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list', 'search']),
                'code' => $f('text', 'Subject Code', 'nullable|max:30', ['list', 'search']),
                'type' => $f('select:subject_kind', 'Type', 'required', ['list', 'filter']),
            ]],
            'study_groups' => ['title' => 'Group', 'fields' => [
                'name' => $name('Group Name'),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list']),
            ]],
            'class_subjects' => ['title' => 'Class-Subject Config', 'order' => ['school_class_id', 'asc'], 'fields' => [
                'school_class_id' => $class(),
                'study_group_id' => $f('rel:study_groups', 'Group', 'nullable', ['list', 'filter']),
                'subject_id' => $f('rel:subjects', 'Subject', 'required', ['list', 'filter']),
                'subject_type' => $f('select:subject_type', 'Subject Type', 'required', ['list', 'filter']),
                'employee_id' => $employee('Subject Teacher', 'nullable', ['list']),
                'sort_order' => $f('number', 'Sort Order', 'nullable|integer'),
            ]],
            'class_routines' => ['title' => 'Class Schedule', 'order' => ['start_time', 'asc'], 'fields' => [
                'branch_id' => $branch(),
                'academic_session_id' => $f('rel:academic_sessions', 'Session', 'nullable', ['filter']),
                'school_class_id' => $class(),
                'section_id' => $section(),
                'shift_id' => $f('rel:shifts', 'Shift', 'nullable', ['filter']),
                'day' => $f('select:day', 'Day', 'required', ['list', 'filter']),
                'subject_id' => $f('rel:subjects', 'Subject', 'required', ['list', 'filter']),
                'employee_id' => $employee('Teacher', 'nullable'),
                'start_time' => $f('time', 'Start Time', 'required', ['list']),
                'end_time' => $f('time', 'End Time', 'required', ['list']),
                'room' => $f('text', 'Room', 'nullable|max:50', ['list']),
            ]],

            // ------------------------------------------------ Parents & Employees
            'guardians' => ['title' => 'Parents', 'fields' => [
                'father_name' => $f('text', 'Father Name', 'nullable|max:255', ['list', 'search']),
                'father_phone' => $f('tel', 'Father Phone', 'nullable|max:20', ['list', 'search']),
                'father_occupation' => $f('text', 'Father Occupation', 'nullable|max:255'),
                'mother_name' => $f('text', 'Mother Name', 'nullable|max:255', ['list', 'search']),
                'mother_phone' => $f('tel', 'Mother Phone', 'nullable|max:20', ['search']),
                'mother_occupation' => $f('text', 'Mother Occupation', 'nullable|max:255'),
                'guardian_name' => $f('text', 'Guardian Name', 'nullable|max:255', ['search']),
                'guardian_phone' => $f('tel', 'Guardian Phone', 'nullable|max:20', ['list', 'search']),
                'guardian_relation' => $f('text', 'Relation', 'nullable|max:50'),
                'email' => $f('email', 'Email', 'nullable|email|max:255'),
                'nid' => $f('text', 'NID', 'nullable|max:30'),
                'address' => $f('textarea', 'Address', 'nullable|max:1000', ['wide']),
                'login_active' => $f('bool', 'Login Active', 'boolean', ['list']),
            ], 'saved' => fn ($row) => UserAccounts::syncGuardian($row),
               'deleting' => function ($row) {
                   if (Record::for('students')->where('guardian_id', $row->id)->exists()) {
                       throw new \RuntimeException(__('This parent has students. Remove them first.'));
                   }
               }, 'deleted' => fn ($row) => UserAccounts::remove($row->user_id)],
            'employees' => ['title' => 'Employee', 'fields' => [
                'photo' => $f('image', 'Photo', 'nullable|image|max:2048', ['list']),
                'emp_id' => $f('text', 'Employee ID', 'nullable|max:30', ['list', 'search'], ['help' => 'Leave empty to auto-generate']),
                'name' => $name(),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['search']),
                'branch_id' => $branch(),
                'role' => $f('select:emp_role', 'Panel Role', 'required', ['list', 'filter']),
                'department_id' => $f('rel:departments', 'Department', 'nullable', ['filter']),
                'designation_id' => $f('rel:designations', 'Designation', 'nullable', ['list', 'filter']),
                'duty_shift_id' => $f('rel:duty_shifts', 'Duty Shift', 'nullable'),
                'phone' => $f('tel', 'Mobile', 'required|max:20', ['list', 'search']),
                'email' => $f('email', 'Email', 'nullable|email|max:255'),
                'gender' => $f('select:gender', 'Gender', 'nullable', ['filter']),
                'dob' => $f('date', 'Date of Birth', 'nullable|date'),
                'blood_group' => $f('select:blood_group', 'Blood Group', 'nullable'),
                'religion' => $f('select:religion', 'Religion', 'nullable'),
                'nid' => $f('text', 'NID', 'nullable|max:30'),
                'qualification' => $f('text', 'Qualification', 'nullable|max:255'),
                'joining_date' => $f('date', 'Joining Date', 'nullable|date'),
                'device_pin' => $f('text', 'Biometric PIN', 'nullable|max:20'),
                'address' => $f('textarea', 'Address', 'nullable|max:1000', ['wide']),
                'status' => $f('select:status', 'Status', 'required', ['list', 'filter']),
                'show_on_website' => $f('bool', 'Show on Website', 'boolean'),
            ], 'saving' => function (array $data, $row) {
                if (empty($data['emp_id']) && ! $row?->emp_id) {
                    $data['emp_id'] = next_number('employees', 'emp_id', 'E', 4);
                }
                $data['is_teacher'] = ($data['role'] ?? '') === 'teacher';
                return $data;
            }, 'saved' => fn ($row) => UserAccounts::syncEmployee($row),
               'deleted' => fn ($row) => UserAccounts::remove($row->user_id)],
            'departments' => ['title' => 'Department', 'fields' => ['name' => $name()]],
            'designations' => ['title' => 'Designation', 'fields' => [
                'name' => $name(),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list']),
                'is_teacher' => $f('bool', 'Teaching Post', 'boolean', ['list']),
            ]],
            'duty_shifts' => ['title' => 'Duty Shift', 'fields' => [
                'name' => $name(),
                'start_time' => $f('time', 'Start Time', 'required', ['list']),
                'end_time' => $f('time', 'End Time', 'required', ['list']),
                'late_after' => $f('number', 'Late After (minutes)', 'nullable|integer|min:0', ['list']),
            ]],

            // ------------------------------------------------ Attendance device
            'devices' => ['title' => 'Biometric Devices', 'fields' => [
                'name' => $name('Device Name'),
                'branch_id' => $branch(),
                'serial' => $f('text', 'Serial Number', 'required|max:60', ['list', 'search']),
                'connection_method' => $f('select:connection_method', 'Connection Method', 'required', ['list']),
                'ip' => $f('text', 'IP Address', 'nullable|ip', ['list']),
                'port' => $f('number', 'TCP Port', 'nullable|integer|min:1|max:65535', ['list']),
                'comm_key' => $f('text', 'Comm Key', 'nullable|max:20'),
                'timezone' => $f('text', 'Timezone', 'required|timezone', [], ['default' => 'Asia/Dhaka']),
                'is_active' => $f('bool', 'Active', 'boolean', ['list']),
                'last_connected_at' => $f('datetime', 'Last Connection', 'nullable', ['list', 'nocreate', 'noedit']),
                'last_synced_at' => $f('datetime', 'Last Sync', 'nullable', ['list', 'nocreate', 'noedit']),
            ], 'actions' => [
                'sync_students' => ['label' => 'Sync Students', 'run' => fn ($row) => \App\Services\Zkteco::queueUsers($row, 'students')],
                'sync_employees' => ['label' => 'Sync Employees', 'run' => fn ($row) => \App\Services\Zkteco::queueUsers($row, 'employees')],
            ]],

            // ------------------------------------------------ Fees
            'fee_types' => ['title' => 'Fee Types', 'fields' => [
                'name' => $name('Fee Name'),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list']),
                'frequency' => $f('select:frequency', 'Frequency', 'required', ['list', 'filter']),
                'default_amount' => $f('decimal', 'Default Amount', 'nullable|numeric|min:0', ['list']),
            ]],
            'fee_structures' => ['title' => 'Class Fee Setup', 'fields' => [
                'academic_session_id' => $f('rel:academic_sessions', 'Session', 'nullable', ['list', 'filter']),
                'school_class_id' => $class(),
                'study_group_id' => $f('rel:study_groups', 'Group', 'nullable', ['list', 'filter']),
                'fee_type_id' => $f('rel:fee_types', 'Fee Type', 'required', ['list', 'filter']),
                'amount' => $f('decimal', 'Amount', 'required|numeric|min:0', ['list']),
            ]],

            // ------------------------------------------------ Accounting
            'accounts' => ['title' => 'Account', 'fields' => [
                'name' => $name('Account Name'),
                'type' => $f('select:account_type', 'Type', 'required', ['list', 'filter']),
                'bank_name' => $f('text', 'Bank Name', 'nullable|max:255', ['list']),
                'account_no' => $f('text', 'Account No', 'nullable|max:50', ['list']),
                'opening_balance' => $f('decimal', 'Opening Balance', 'nullable|numeric', ['list']),
                'balance' => $f('decimal', 'Current Balance', 'nullable', ['list', 'nocreate', 'noedit']),
                'is_active' => $f('bool', 'Active', 'boolean', ['list']),
            ], 'saved' => fn ($row) => Accounting::recalc($row->id),
               'deleting' => function ($row) {
                   if (Record::for('transactions')->where('account_id', $row->id)->exists()) {
                       throw new \RuntimeException(__('This account has transactions and cannot be deleted.'));
                   }
               }],
            'voucher_heads' => ['title' => 'Voucher Head', 'fields' => [
                'name' => $name('Head Name'),
                'type' => $f('select:voucher_type', 'Type', 'required', ['list', 'filter']),
            ]],
            'deposits' => static::txn('deposit', 'Deposit', 'income'),
            'expenses' => static::txn('expense', 'Expense', 'expense'),

            // ------------------------------------------------ Homework
            'homeworks' => ['title' => 'Homework', 'fields' => [
                'branch_id' => $branch(),
                'academic_session_id' => $f('rel:academic_sessions', 'Session', 'nullable'),
                'school_class_id' => $class(),
                'section_id' => $section(),
                'subject_id' => $f('rel:subjects', 'Subject', 'nullable', ['list', 'filter']),
                'employee_id' => $employee('Teacher', 'nullable', ['list']),
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'description' => $f('textarea', 'Description', 'nullable', ['wide']),
                'attachment' => $f('file', 'Attachment', 'nullable|file|max:10240', ['list']),
                'assign_date' => $f('date', 'Assign Date', 'required|date', ['list', 'filter']),
                'submission_date' => $f('date', 'Submission Date', 'nullable|date|after_or_equal:assign_date', ['list']),
            ], 'saving' => fn ($data, $row) => static::teacherOwned($data),
               'scope' => fn ($q, $user) => static::teacherScope($q, $user),
               'actions' => ['evaluate' => ['label' => 'Evaluate', 'url' => fn ($row) => t_url('homework/'.$row->id.'/evaluate')]]],

            // ------------------------------------------------ Exam
            'exam_terms' => ['title' => 'Exam Term', 'order' => ['sort_order', 'asc'], 'fields' => [
                'name' => $name('Term Name'),
                'name_bn' => $f('text', 'Name (Bangla)', 'nullable|max:255', ['list']),
                'sort_order' => $f('number', 'Sort Order', 'nullable|integer', ['list']),
            ]],
            'exam_halls' => ['title' => 'Exam Hall', 'fields' => [
                'name' => $name('Hall Name'),
                'capacity' => $f('number', 'Capacity', 'nullable|integer|min:0', ['list']),
                'note' => $f('text', 'Note', 'nullable|max:255', ['list']),
            ]],
            'mark_components' => ['title' => 'Mark Components', 'fields' => [
                'name' => $name('Component Name'),
                'short_code' => $f('text', 'Short Code', 'required|max:10', ['list'], ['help' => 'e.g. CQ, MCQ, PR, CA']),
            ]],
            'mark_distributions' => ['title' => 'Mark Distribution', 'order' => ['school_class_id', 'asc'], 'fields' => [
                'school_class_id' => $class(),
                'subject_id' => $f('rel:subjects', 'Subject', 'required', ['list', 'filter']),
                'mark_component_id' => $f('rel:mark_components', 'Component', 'required', ['list', 'filter']),
                'full_marks' => $f('decimal', 'Full Marks', 'required|numeric|min:0', ['list']),
                'pass_marks' => $f('decimal', 'Pass Marks', 'required|numeric|min:0|lte:full_marks', ['list']),
            ]],
            'exams' => ['title' => 'Exam Setup', 'fields' => [
                'branch_id' => $branch(),
                'academic_session_id' => $f('rel:academic_sessions', 'Session', 'required', ['list', 'filter']),
                'exam_term_id' => $f('rel:exam_terms', 'Exam Term', 'required', ['list', 'filter']),
                'school_class_id' => $class(),
                'name' => $f('text', 'Exam Name', 'nullable|max:255', ['list', 'search'], ['help' => 'Leave empty to auto-name']),
                'start_date' => $f('date', 'Start Date', 'nullable|date', ['list']),
                'end_date' => $f('date', 'End Date', 'nullable|date|after_or_equal:start_date', ['list']),
                'is_published' => $f('bool', 'Result Published', 'boolean', ['list']),
                'note' => $f('textarea', 'Note', 'nullable', ['wide']),
            ], 'saving' => function ($data) {
                if (empty($data['name'])) {
                    $data['name'] = trim(Record::for('exam_terms')->whereKey($data['exam_term_id'])->value('name').' - '.Record::for('school_classes')->whereKey($data['school_class_id'])->value('name'));
                }
                return $data;
            }],
            'exam_schedules' => ['title' => 'Exam Schedule', 'order' => ['date', 'asc'], 'fields' => [
                'exam_id' => $f('rel:exams', 'Exam', 'required', ['list', 'filter']),
                'subject_id' => $f('rel:subjects', 'Subject', 'required', ['list', 'filter']),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'start_time' => $f('time', 'Start Time', 'nullable', ['list']),
                'end_time' => $f('time', 'End Time', 'nullable', ['list']),
                'exam_hall_id' => $f('rel:exam_halls', 'Hall', 'nullable', ['list']),
            ]],
            'grades' => ['title' => 'Grades Range', 'order' => ['point', 'desc'], 'fields' => [
                'name' => $name('Grade'),
                'min_mark' => $f('decimal', 'Min Mark (%)', 'required|numeric|min:0|max:100', ['list']),
                'max_mark' => $f('decimal', 'Max Mark (%)', 'required|numeric|min:0|max:100|gte:min_mark', ['list']),
                'point' => $f('decimal', 'Grade Point', 'required|numeric|min:0|max:5', ['list']),
                'remark' => $f('text', 'Remark', 'nullable|max:100', ['list']),
            ]],

            // ------------------------------------------------ Cards & certificates
            'card_templates' => ['title' => 'Card Templates', 'fields' => [
                'name' => $name('Template Name'),
                'type' => $f('select:card_type', 'Card Type', 'required', ['list', 'filter']),
                'design' => $f('select:card_design', 'Design', 'required', ['list']),
                'orientation' => $f('select:orientation', 'Orientation', 'required', ['list']),
                'primary_color' => $f('color', 'Primary Color', 'required|max:9', ['list']),
                'accent_color' => $f('color', 'Accent Color', 'required|max:9'),
                'show_qr' => $f('bool', 'Show QR Code', 'boolean', ['list']),
                'signature_title' => $f('text', 'Signature Title', 'nullable|max:100'),
                'signature_image' => $f('image', 'Signature Image', 'nullable|image|max:1024'),
                'background' => $f('image', 'Background Image', 'nullable|image|max:2048'),
                'is_default' => $f('bool', 'Default', 'boolean', ['list']),
            ], 'actions' => ['preview' => ['label' => 'Preview', 'url' => fn ($row) => t_url('cards/id?template='.$row->id.'&preview=1')]]],
            'certificate_templates' => ['title' => 'Certificate Templates', 'fields' => [
                'name' => $name('Template Name'),
                'type' => $f('select:cert_type', 'For', 'required', ['list', 'filter']),
                'design' => $f('select:cert_design', 'Design', 'required', ['list']),
                'title' => $f('text', 'Certificate Title', 'required|max:255', ['list']),
                'body' => $f('textarea', 'Body Text', 'required', ['wide'], ['help' => 'Placeholders: {name} {name_bn} {father_name} {mother_name} {class} {section} {roll} {sid} {session} {dob} {gpa} {designation} {emp_id} {joining_date} {institute} {date}']),
                'primary_color' => $f('color', 'Primary Color', 'required|max:9'),
                'accent_color' => $f('color', 'Accent Color', 'required|max:9'),
                'show_qr' => $f('bool', 'Show QR (verification)', 'boolean', ['list']),
                'left_signature' => $f('text', 'Left Signature Title', 'nullable|max:100'),
                'right_signature' => $f('text', 'Right Signature Title', 'nullable|max:100'),
                'signature_image' => $f('image', 'Signature Image', 'nullable|image|max:1024'),
            ]],

            // ------------------------------------------------ HR
            'advance_salaries' => ['title' => 'Advance Salary', 'fields' => [
                'employee_id' => $employee(),
                'amount' => $f('decimal', 'Amount', 'required|numeric|min:1', ['list']),
                'deduct_month' => $f('month', 'Deduct From Month', 'nullable', ['list']),
                'reason' => $f('textarea', 'Reason', 'nullable', ['wide']),
                'status' => $f('select:approval', 'Status', 'nullable', ['list', 'filter', 'nocreate', 'noedit']),
            ], 'actions' => static::approvalActions('advance_salaries')],
            'leave_categories' => ['title' => 'Leave Category', 'fields' => [
                'name' => $name('Category'),
                'days_per_year' => $f('number', 'Days Per Year', 'nullable|integer|min:0', ['list']),
            ]],
            'leave_applications' => ['title' => 'Leave Applications', 'fields' => [
                'employee_id' => $employee(),
                'leave_category_id' => $f('rel:leave_categories', 'Leave Category', 'required', ['list', 'filter']),
                'from_date' => $f('date', 'From', 'required|date', ['list']),
                'to_date' => $f('date', 'To', 'required|date|after_or_equal:from_date', ['list']),
                'reason' => $f('textarea', 'Reason', 'nullable', ['wide']),
                'attachment' => $f('file', 'Attachment', 'nullable|file|max:5120'),
                'days' => $f('number', 'Days', 'nullable', ['list', 'nocreate', 'noedit']),
                'status' => $f('select:approval', 'Status', 'nullable', ['list', 'filter', 'nocreate', 'noedit']),
            ], 'saving' => function ($data) {
                $data['days'] = \Carbon\Carbon::parse($data['from_date'])->diffInDays(\Carbon\Carbon::parse($data['to_date'])) + 1;
                return $data;
            }, 'actions' => static::approvalActions('leave_applications')],

            // ------------------------------------------------ Live class
            'live_classes' => ['title' => 'Live Classes', 'order' => ['start_at', 'desc'], 'fields' => [
                'branch_id' => $branch(),
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'school_class_id' => $class(),
                'section_id' => $section(),
                'subject_id' => $f('rel:subjects', 'Subject', 'nullable', ['list', 'filter']),
                'employee_id' => $employee('Teacher', 'nullable', ['list']),
                'platform' => $f('select:platform', 'Platform', 'required', ['list', 'filter']),
                'link' => $f('url', 'Meeting Link', 'required|url|max:500', ['list']),
                'meeting_id' => $f('text', 'Meeting ID', 'nullable|max:100'),
                'passcode' => $f('text', 'Passcode', 'nullable|max:100'),
                'start_at' => $f('datetime', 'Start Time', 'required|date', ['list']),
                'duration' => $f('number', 'Duration (min)', 'required|integer|min:1', ['list']),
                'status' => $f('select:live_status', 'Status', 'required', ['list', 'filter']),
                'note' => $f('textarea', 'Note', 'nullable', ['wide']),
            ], 'saving' => fn ($data, $row) => static::teacherOwned($data),
               'scope' => fn ($q, $user) => static::teacherScope($q, $user)],

            // ------------------------------------------------ Events
            'event_types' => ['title' => 'Event Type', 'fields' => [
                'name' => $name('Type Name'),
                'color' => $f('color', 'Color', 'required|max:9', ['list']),
            ]],
            'events' => ['title' => 'Events', 'order' => ['start_date', 'desc'], 'fields' => [
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'event_type_id' => $f('rel:event_types', 'Event Type', 'nullable', ['list', 'filter']),
                'branch_id' => $branch(),
                'start_date' => $f('date', 'Start Date', 'required|date', ['list']),
                'end_date' => $f('date', 'End Date', 'nullable|date|after_or_equal:start_date', ['list']),
                'image' => $f('image', 'Image', 'nullable|image|max:2048'),
                'description' => $f('textarea', 'Description', 'nullable', ['wide']),
                'is_published' => $f('bool', 'Published', 'boolean', ['list', 'filter']),
            ]],
            'notices' => ['title' => 'Notice Board', 'order' => ['date', 'desc'], 'fields' => [
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'audience' => $f('select:audience', 'Audience', 'required', ['list', 'filter']),
                'body' => $f('textarea', 'Notice', 'nullable', ['wide']),
                'attachment' => $f('file', 'Attachment', 'nullable|file|max:10240', ['list']),
                'is_published' => $f('bool', 'Published', 'boolean', ['list']),
            ]],

            // ------------------------------------------------ Library
            'book_categories' => ['title' => 'Book Category', 'fields' => ['name' => $name('Category')]],
            'books' => ['title' => 'Books', 'fields' => [
                'title' => $f('text', 'Book Title', 'required|max:255', ['list', 'search']),
                'book_category_id' => $f('rel:book_categories', 'Category', 'nullable', ['list', 'filter']),
                'author' => $f('text', 'Author', 'nullable|max:255', ['list', 'search']),
                'isbn' => $f('text', 'ISBN', 'nullable|max:30', ['search']),
                'publisher' => $f('text', 'Publisher', 'nullable|max:255'),
                'edition' => $f('text', 'Edition', 'nullable|max:50'),
                'rack_no' => $f('text', 'Rack No', 'nullable|max:30', ['list']),
                'quantity' => $f('number', 'Quantity', 'required|integer|min:0', ['list']),
                'available' => $f('number', 'Available', 'nullable', ['list', 'nocreate', 'noedit']),
                'price' => $f('decimal', 'Price', 'nullable|numeric|min:0'),
            ], 'saving' => function ($data, $row) {
                $issued = $row ? Record::for('book_issues')->where('book_id', $row->id)->where('status', 'issued')->count() : 0;
                $data['available'] = max(0, (int) $data['quantity'] - $issued);
                return $data;
            }],
            'book_issues' => ['title' => 'Book Issue/Return', 'fields' => [
                'book_id' => $f('rel:books:title', 'Book', 'required', ['list', 'filter']),
                'member_type' => $f('select:member_type', 'Member Type', 'required', ['list', 'filter']),
                'student_id' => $student('nullable|required_if:member_type,student'),
                'employee_id' => $employee('Employee', 'nullable|required_if:member_type,employee', ['list']),
                'issue_date' => $f('date', 'Issue Date', 'required|date', ['list']),
                'due_date' => $f('date', 'Due Date', 'required|date|after_or_equal:issue_date', ['list']),
                'return_date' => $f('date', 'Return Date', 'nullable', ['list', 'nocreate', 'noedit']),
                'fine' => $f('decimal', 'Fine', 'nullable|numeric|min:0', ['list', 'nocreate']),
                'status' => $f('select:issue_status', 'Status', 'nullable', ['list', 'filter', 'nocreate']),
            ], 'saving' => function ($data, $row) {
                if (! $row) {
                    $book = Record::for('books')->findOrFail($data['book_id']);
                    if ($book->available < 1) {
                        throw new \RuntimeException(__('This book is not available right now.'));
                    }
                    $data['status'] = 'issued';
                }
                return $data;
            }, 'saved' => fn ($row) => static::refreshBook($row->book_id),
               'deleted' => fn ($row) => static::refreshBook($row->book_id),
               'actions' => ['return' => ['label' => 'Return', 'when' => fn ($r) => $r->status === 'issued', 'run' => function ($row) {
                   $late = max(0, \Carbon\Carbon::parse($row->due_date)->diffInDays(now()->startOfDay(), false));
                   $row->update(['return_date' => now()->toDateString(), 'status' => 'returned', 'fine' => $late * (float) tsetting('library.fine_per_day', 5)]);
                   static::refreshBook($row->book_id);
               }]]],

            // ------------------------------------------------ Transport
            'vehicles' => ['title' => 'Vehicle', 'fields' => [
                'vehicle_no' => $f('text', 'Vehicle No', 'required|max:50', ['list', 'search']),
                'model' => $f('text', 'Model', 'nullable|max:100', ['list']),
                'capacity' => $f('number', 'Capacity', 'nullable|integer|min:0', ['list']),
                'driver_name' => $f('text', 'Driver Name', 'nullable|max:255', ['list', 'search']),
                'driver_phone' => $f('tel', 'Driver Phone', 'nullable|max:20', ['list']),
                'driver_license' => $f('text', 'Driving License', 'nullable|max:50'),
                'helper_name' => $f('text', 'Helper Name', 'nullable|max:255', ['list']),
                'helper_phone' => $f('tel', 'Helper Phone', 'nullable|max:20'),
                'note' => $f('text', 'Note', 'nullable|max:255'),
            ]],
            'transport_routes' => ['title' => 'Route', 'fields' => [
                'name' => $name('Route Name'),
                'start_point' => $f('text', 'Start Point', 'nullable|max:255', ['list']),
                'end_point' => $f('text', 'End Point', 'nullable|max:255', ['list']),
                'fare' => $f('decimal', 'Monthly Fare', 'nullable|numeric|min:0', ['list']),
            ]],
            'stoppages' => ['title' => 'Stoppage', 'fields' => [
                'transport_route_id' => $f('rel:transport_routes', 'Route', 'required', ['list', 'filter']),
                'name' => $name('Stoppage'),
                'pickup_time' => $f('time', 'Pickup Time', 'nullable', ['list']),
                'fare' => $f('decimal', 'Fare', 'nullable|numeric|min:0', ['list']),
            ]],
            'transport_assigns' => ['title' => 'Assign Vehicle', 'fields' => [
                'student_id' => $student(),
                'transport_route_id' => $f('rel:transport_routes', 'Route', 'required', ['list', 'filter']),
                'stoppage_id' => $f('rel:stoppages', 'Stoppage', 'nullable', ['list'], ['depends' => 'transport_route_id']),
                'vehicle_id' => $f('rel:vehicles:vehicle_no', 'Vehicle', 'nullable', ['list', 'filter']),
                'fare' => $f('decimal', 'Monthly Fare', 'nullable|numeric|min:0', ['list']),
                'start_date' => $f('date', 'Start Date', 'nullable|date'),
            ]],

            // ------------------------------------------------ Hostel
            'hostels' => ['title' => 'Hostel', 'fields' => [
                'name' => $name('Hostel Name'),
                'type' => $f('select:hostel_type', 'Type', 'required', ['list', 'filter']),
                'address' => $f('text', 'Address', 'nullable|max:255', ['list']),
                'warden_name' => $f('text', 'Warden', 'nullable|max:255', ['list']),
                'warden_phone' => $f('tel', 'Warden Phone', 'nullable|max:20', ['list']),
            ]],
            'room_types' => ['title' => 'Room Type', 'fields' => [
                'name' => $name('Room Type'),
                'description' => $f('text', 'Description', 'nullable|max:255', ['list']),
            ]],
            'hostel_rooms' => ['title' => 'Room', 'fields' => [
                'hostel_id' => $f('rel:hostels', 'Hostel', 'required', ['list', 'filter']),
                'room_type_id' => $f('rel:room_types', 'Room Type', 'nullable', ['list', 'filter']),
                'room_no' => $f('text', 'Room No', 'required|max:30', ['list', 'search']),
                'beds' => $f('number', 'Number of Beds', 'required|integer|min:1', ['list']),
                'cost_per_bed' => $f('decimal', 'Cost Per Bed', 'nullable|numeric|min:0', ['list']),
            ]],
            'hostel_allocations' => ['title' => 'Seat Allocation', 'fields' => [
                'student_id' => $student(),
                'hostel_room_id' => $f('rel:hostel_rooms:room_no', 'Room', 'required', ['list', 'filter']),
                'bed_no' => $f('text', 'Bed No', 'nullable|max:10', ['list']),
                'from_date' => $f('date', 'From', 'nullable|date', ['list']),
                'to_date' => $f('date', 'To', 'nullable|date'),
                'monthly_fee' => $f('decimal', 'Monthly Fee', 'nullable|numeric|min:0', ['list']),
            ], 'saving' => function ($data, $row) {
                $room = Record::for('hostel_rooms')->findOrFail($data['hostel_room_id']);
                $used = Record::for('hostel_allocations')->where('hostel_room_id', $room->id)->when($row, fn ($q) => $q->where('id', '!=', $row->id))->count();
                if ($used >= $room->beds) {
                    throw new \RuntimeException(__('No free bed in this room.'));
                }
                return $data;
            }],

            // ------------------------------------------------ Front office
            'admission_enquiries' => ['title' => 'Admission Enquiry', 'order' => ['date', 'desc'], 'fields' => [
                'name' => $name(),
                'phone' => $f('tel', 'Phone', 'required|max:20', ['list', 'search']),
                'email' => $f('email', 'Email', 'nullable|email'),
                'school_class_id' => $class(['list', 'filter'], 'nullable'),
                'source' => $f('fo:source', 'Source', 'nullable', ['list']),
                'reference' => $f('fo:reference', 'Reference', 'nullable'),
                'date' => $f('date', 'Enquiry Date', 'required|date', ['list']),
                'next_follow_up' => $f('date', 'Next Follow Up', 'nullable|date', ['list']),
                'status' => $f('select:enquiry_status', 'Status', 'required', ['list', 'filter']),
                'address' => $f('text', 'Address', 'nullable|max:255'),
                'note' => $f('textarea', 'Note', 'nullable', ['wide']),
            ]],
            'visitors' => ['title' => 'Visitor Book', 'order' => ['date', 'desc'], 'fields' => [
                'name' => $name('Visitor Name'),
                'phone' => $f('tel', 'Phone', 'nullable|max:20', ['list', 'search']),
                'purpose' => $f('fo:purpose', 'Purpose', 'nullable', ['list']),
                'person_to_meet' => $f('text', 'Meeting With', 'nullable|max:255', ['list']),
                'persons' => $f('number', 'Persons', 'nullable|integer|min:1'),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'in_time' => $f('time', 'In Time', 'nullable', ['list']),
                'out_time' => $f('time', 'Out Time', 'nullable', ['list']),
                'id_card' => $f('text', 'ID Card', 'nullable|max:50'),
                'note' => $f('text', 'Note', 'nullable|max:255'),
            ]],
            'phone_calls' => ['title' => 'Phone Call Log', 'order' => ['date', 'desc'], 'fields' => [
                'name' => $name(),
                'phone' => $f('tel', 'Phone', 'required|max:20', ['list', 'search']),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'call_type' => $f('select:call_type', 'Call Type', 'required', ['list', 'filter']),
                'duration' => $f('text', 'Duration', 'nullable|max:20', ['list']),
                'next_follow_up' => $f('date', 'Next Follow Up', 'nullable|date', ['list']),
                'note' => $f('textarea', 'Note', 'nullable', ['wide']),
            ]],
            'postals' => ['title' => 'Postal Dispatch/Receive', 'order' => ['date', 'desc'], 'fields' => [
                'type' => $f('select:postal_type', 'Type', 'required', ['list', 'filter']),
                'title' => $f('text', 'To / From Title', 'required|max:255', ['list', 'search']),
                'reference_no' => $f('text', 'Reference No', 'nullable|max:100', ['list', 'search']),
                'address' => $f('text', 'Address', 'nullable|max:255'),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'attachment' => $f('file', 'Attachment', 'nullable|file|max:5120', ['list']),
                'note' => $f('text', 'Note', 'nullable|max:255'),
            ]],
            'complains' => ['title' => 'Complain', 'order' => ['date', 'desc'], 'fields' => [
                'complain_by' => $f('text', 'Complain By', 'required|max:255', ['list', 'search']),
                'phone' => $f('tel', 'Phone', 'nullable|max:20', ['list']),
                'complain_type' => $f('fo:complain_type', 'Complain Type', 'nullable', ['list']),
                'source' => $f('fo:source', 'Source', 'nullable'),
                'date' => $f('date', 'Date', 'required|date', ['list']),
                'description' => $f('textarea', 'Description', 'nullable', ['wide']),
                'action_taken' => $f('textarea', 'Action Taken', 'nullable', ['wide']),
                'assigned_to' => $f('text', 'Assigned To', 'nullable|max:255'),
                'status' => $f('select:complain_status', 'Status', 'required', ['list', 'filter']),
            ]],
            'front_office_setups' => ['title' => 'Front Office Setup', 'fields' => [
                'type' => $f('select:fo_type', 'Type', 'required', ['list', 'filter']),
                'name' => $name(),
            ]],

            // ------------------------------------------------ Inventory
            'inventory_categories' => ['title' => 'Category', 'fields' => ['name' => $name('Category')],
                'scope' => fn ($q) => $q->whereNull('parent_id')],
            'inventory_subcategories' => ['title' => 'Sub Category', 'table' => 'inventory_categories', 'fields' => [
                'parent_id' => $f('rel:inventory_categories', 'Category', 'required', ['list', 'filter'], ['scope' => fn ($q) => $q->whereNull('parent_id')]),
                'name' => $name('Sub Category'),
            ], 'scope' => fn ($q) => $q->whereNotNull('parent_id')],
            'brands' => ['title' => 'Brand', 'fields' => ['name' => $name('Brand')]],
            'units' => ['title' => 'Unit', 'fields' => ['name' => $name('Unit'), 'short_name' => $f('text', 'Short Name', 'nullable|max:20', ['list'])]],
            'suppliers' => ['title' => 'Supplier', 'fields' => [
                'name' => $name(), 'company' => $f('text', 'Company', 'nullable|max:255', ['list', 'search']),
                'phone' => $f('tel', 'Phone', 'nullable|max:20', ['list', 'search']), 'email' => $f('email', 'Email', 'nullable|email', ['list']),
                'address' => $f('text', 'Address', 'nullable|max:255'),
            ]],
            'stores' => ['title' => 'Store', 'fields' => [
                'name' => $name('Store Name'), 'location' => $f('text', 'Location', 'nullable|max:255', ['list']),
                'keeper' => $f('text', 'Store Keeper', 'nullable|max:255', ['list']),
            ]],
            'customers' => ['title' => 'Customer', 'fields' => [
                'name' => $name(), 'phone' => $f('tel', 'Phone', 'nullable|max:20', ['list', 'search']),
                'email' => $f('email', 'Email', 'nullable|email', ['list']), 'address' => $f('text', 'Address', 'nullable|max:255'),
            ]],
            'products' => ['title' => 'Product', 'fields' => [
                'name' => $name('Product Name'),
                'code' => $f('text', 'Code', 'nullable|max:50', ['list', 'search']),
                'inventory_category_id' => $f('rel:inventory_categories', 'Category', 'nullable', ['list', 'filter'], ['scope' => fn ($q) => $q->whereNull('parent_id')]),
                'sub_category_id' => $f('rel:inventory_categories', 'Sub Category', 'nullable', [], ['depends' => 'inventory_category_id', 'parent_column' => 'parent_id', 'scope' => fn ($q) => $q->whereNotNull('parent_id')]),
                'brand_id' => $f('rel:brands', 'Brand', 'nullable', ['filter']),
                'unit_id' => $f('rel:units', 'Unit', 'nullable', ['list']),
                'purchase_price' => $f('decimal', 'Purchase Price', 'nullable|numeric|min:0', ['list']),
                'sale_price' => $f('decimal', 'Sale Price', 'nullable|numeric|min:0', ['list']),
                'stock' => $f('decimal', 'Opening Stock', 'nullable|numeric|min:0', ['list', 'noedit']),
                'alert_qty' => $f('decimal', 'Alert Quantity', 'nullable|numeric|min:0'),
                'description' => $f('text', 'Description', 'nullable|max:255'),
            ]],

            // ------------------------------------------------ Misc
            'study_materials' => ['title' => 'Study Materials', 'fields' => [
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'branch_id' => $branch(),
                'school_class_id' => $class(['list', 'filter'], 'nullable'),
                'subject_id' => $f('rel:subjects', 'Subject', 'nullable', ['list', 'filter']),
                'type' => $f('select:material_type', 'Type', 'required', ['list', 'filter']),
                'file' => $f('file', 'File', 'nullable|file|max:20480', ['list']),
                'link' => $f('url', 'External Link', 'nullable|url|max:500'),
                'description' => $f('textarea', 'Description', 'nullable', ['wide']),
            ], 'saving' => function ($data, $row) {
                if (! $row) {
                    $data['uploaded_by'] = auth()->id();
                }
                return $data;
            }],
            'branches' => ['title' => 'Branches', 'order' => ['id', 'asc'], 'fields' => [
                'name' => $name('Branch Name'),
                'code' => $f('text', 'Code', 'nullable|max:20', ['list']),
                'phone' => $f('tel', 'Phone', 'nullable|max:20', ['list']),
                'email' => $f('email', 'Email', 'nullable|email', ['list']),
                'address' => $f('textarea', 'Address', 'nullable', ['wide']),
                'is_active' => $f('bool', 'Active', 'boolean', ['list']),
            ], 'saving' => function ($data, $row) {
                $plan = tenant()?->plan;
                if (! $row && $plan && $plan->max_branches > 0 && Record::for('branches')->count() >= $plan->max_branches) {
                    throw new \RuntimeException(__('Your plan allows maximum :n branches.', ['n' => $plan->max_branches]));
                }
                return $data;
            }],
            'sms_templates' => ['title' => 'SMS Template', 'fields' => [
                'name' => $name('Template Name'),
                'body' => $f('textarea', 'Message', 'required|max:1000', ['list', 'wide'], ['help' => 'Placeholders: {name} {class} {roll} {due} {month} {institute} {date}']),
            ]],
            'email_templates' => ['title' => 'Email Template', 'fields' => [
                'name' => $name('Template Name'),
                'subject' => $f('text', 'Subject', 'required|max:255', ['list']),
                'body' => $f('textarea', 'Body', 'required', ['wide']),
            ]],
            'web_sliders' => ['title' => 'Slider', 'order' => ['sort_order', 'asc'], 'fields' => [
                'image' => $f('image', 'Image', 'required_without:id|nullable|image|max:4096', ['list']),
                'title' => $f('text', 'Title', 'nullable|max:255', ['list']),
                'subtitle' => $f('text', 'Subtitle', 'nullable|max:255'),
                'link' => $f('url', 'Link', 'nullable|url'),
                'sort_order' => $f('number', 'Order', 'nullable|integer', ['list']),
                'is_active' => $f('bool', 'Active', 'boolean', ['list']),
            ]],
            'web_cards' => ['title' => 'Homepage Cards', 'order' => ['sort_order', 'asc'], 'fields' => [
                'title' => $f('text', 'Title', 'required|max:255', ['list']),
                'title_bn' => $f('text', 'Title (Bangla)', 'nullable|max:255', ['list']),
                'icon' => $f('text', 'Icon (emoji)', 'nullable|max:10', ['list']),
                'body' => $f('textarea', 'Text', 'nullable', ['wide']),
                'link' => $f('text', 'Link', 'nullable|max:255'),
                'color' => $f('color', 'Color', 'nullable|max:9', ['list']),
                'sort_order' => $f('number', 'Order', 'nullable|integer', ['list']),
            ]],
            'web_pages' => ['title' => 'Website Pages', 'order' => ['sort_order', 'asc'], 'fields' => [
                'title' => $f('text', 'Title', 'required|max:255', ['list', 'search']),
                'title_bn' => $f('text', 'Title (Bangla)', 'nullable|max:255', ['list']),
                'slug' => $f('text', 'Slug', 'nullable|max:100|alpha_dash', ['list']),
                'category' => $f('select:web_category', 'Menu Category', 'required', ['list', 'filter']),
                'image' => $f('image', 'Banner Image', 'nullable|image|max:4096'),
                'body' => $f('richtext', 'Content (English)', 'nullable', ['wide']),
                'body_bn' => $f('richtext', 'Content (Bangla)', 'nullable', ['wide']),
                'show_in_menu' => $f('bool', 'Show in Menu', 'boolean', ['list']),
                'sort_order' => $f('number', 'Order', 'nullable|integer', ['list']),
                'is_published' => $f('bool', 'Published', 'boolean', ['list']),
            ], 'saving' => function ($data) {
                $data['slug'] = Str::slug($data['slug'] ?: $data['title']) ?: Str::random(6);
                return $data;
            }, 'actions' => ['view' => ['label' => 'View', 'url' => fn ($r) => t_url('page/'.$r->slug)]]],
            'web_galleries' => ['title' => 'Gallery', 'order' => ['sort_order', 'asc'], 'fields' => [
                'image' => $f('image', 'Image', 'required_without:id|nullable|image|max:4096', ['list']),
                'title' => $f('text', 'Caption', 'nullable|max:255', ['list']),
                'category' => $f('text', 'Album', 'nullable|max:100', ['list', 'filter']),
                'sort_order' => $f('number', 'Order', 'nullable|integer', ['list']),
            ]],
        ];
    }

    protected static function txn(string $type, string $title, string $headType): array
    {
        $f = fn (...$a) => static::f(...$a);
        return ['title' => $title, 'table' => 'transactions', 'fixed' => ['type' => $type], 'order' => ['date', 'desc'], 'fields' => [
            'date' => $f('date', 'Date', 'required|date', ['list']),
            'branch_id' => $f('rel:branches', 'Branch', 'nullable', ['list', 'filter']),
            'account_id' => $f('rel:accounts', 'Account', 'required', ['list', 'filter']),
            'voucher_head_id' => $f('rel:voucher_heads', 'Voucher Head', 'required', ['list', 'filter'], ['scope' => fn ($q) => $q->where('type', $headType)]),
            'amount' => $f('decimal', 'Amount', 'required|numeric|min:0.01', ['list']),
            'reference' => $f('text', 'Reference', 'nullable|max:100', ['list', 'search']),
            'note' => $f('textarea', 'Note', 'nullable', ['wide']),
        ], 'saving' => function ($data, $row) {
            if (! $row) {
                $data['created_by'] = auth()->id();
            }
            return $data;
        }, 'saved' => fn ($row) => Accounting::recalc($row->account_id),
           'deleted' => fn ($row) => Accounting::recalc($row->account_id),
           'editable' => fn ($row) => empty($row->source_type)];
    }

    protected static function approvalActions(string $table): array
    {
        return [
            'approve' => ['label' => 'Approve', 'when' => fn ($r) => $r->status !== 'approved', 'run' => fn ($r) => $r->update(['status' => 'approved', 'approved_by' => auth()->id()])],
            'reject' => ['label' => 'Reject', 'when' => fn ($r) => $r->status !== 'rejected', 'run' => fn ($r) => $r->update(['status' => 'rejected', 'approved_by' => auth()->id()])],
        ];
    }

    protected static function refreshBook($bookId): void
    {
        $book = Record::for('books')->find($bookId);
        if ($book) {
            $issued = Record::for('book_issues')->where('book_id', $bookId)->where('status', 'issued')->count();
            $book->update(['available' => max(0, $book->quantity - $issued)]);
        }
    }

    /** Teachers always own the records they create. */
    protected static function teacherOwned(array $data): array
    {
        $u = auth()->user();
        if ($u && $u->role === 'teacher' && $u->employee) {
            $data['employee_id'] = $u->employee->id;
        }
        return $data;
    }

    protected static function teacherScope($q, $user)
    {
        if ($user && $user->role === 'teacher' && $user->employee) {
            $q->where('employee_id', $user->employee->id);
        }
        return $q;
    }
}
