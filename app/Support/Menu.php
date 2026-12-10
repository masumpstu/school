<?php

namespace App\Support;

/**
 * Admin-panel navigation. Every item key is also a permission module key.
 * url is relative to /school/{slug}/
 */
class Menu
{
    public static function groups(): array
    {
        return [
            ['label' => 'Dashboard', 'icon' => 'home', 'items' => [
                ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => 'dashboard'],
            ]],
            ['label' => 'Academic Setup', 'icon' => 'academic', 'items' => [
                ['key' => 'academic_sessions', 'label' => 'Academic Session', 'url' => 'r/academic_sessions'],
                ['key' => 'shifts', 'label' => 'Shift', 'url' => 'r/shifts'],
                ['key' => 'school_classes', 'label' => 'Class', 'url' => 'r/school_classes'],
                ['key' => 'sections', 'label' => 'Section', 'url' => 'r/sections'],
                ['key' => 'subjects', 'label' => 'Subject', 'url' => 'r/subjects'],
                ['key' => 'study_groups', 'label' => 'Group', 'url' => 'r/study_groups'],
                ['key' => 'class_subjects', 'label' => 'Class-Subject Config', 'url' => 'r/class_subjects'],
                ['key' => 'class_routines', 'label' => 'Class Schedule', 'url' => 'r/class_routines'],
                ['key' => 'routine_view', 'label' => 'Routine View', 'url' => 'academic/routine'],
            ]],
            ['label' => 'Student', 'icon' => 'users', 'items' => [
                ['key' => 'students', 'label' => 'Student List', 'url' => 'students'],
                ['key' => 'students_deactive', 'label' => 'Deactive Student', 'url' => 'students/deactive'],
                ['key' => 'multi_class', 'label' => 'Multi Class', 'url' => 'students/multi-class'],
            ]],
            ['label' => 'Admission', 'icon' => 'user-plus', 'items' => [
                ['key' => 'admission', 'label' => 'Create Admission', 'url' => 'admission/create'],
                ['key' => 'student_import', 'label' => 'Multi Student Import', 'url' => 'admission/import'],
                ['key' => 'online_admissions', 'label' => 'Online Admission', 'url' => 'admission/online'],
            ]],
            ['label' => 'Attendance', 'icon' => 'check', 'items' => [
                ['key' => 'student_attendance', 'label' => 'Student Attendance', 'url' => 'attendance/students'],
                ['key' => 'student_attendance_report', 'label' => 'Student Attendance Report', 'url' => 'attendance/students/report'],
                ['key' => 'employee_attendance', 'label' => 'Employee Attendance', 'url' => 'attendance/employees'],
                ['key' => 'employee_attendance_report', 'label' => 'Employee Attendance Report', 'url' => 'attendance/employees/report'],
                ['key' => 'devices', 'label' => 'Biometric Devices', 'url' => 'r/devices'],
                ['key' => 'device_logs', 'label' => 'Device Punch Logs', 'url' => 'attendance/device-logs'],
            ]],
            ['label' => 'Fee Management', 'icon' => 'cash', 'items' => [
                ['key' => 'fee_types', 'label' => 'Fee Types', 'url' => 'r/fee_types'],
                ['key' => 'fee_structures', 'label' => 'Class Fee Setup', 'url' => 'r/fee_structures'],
                ['key' => 'fee_invoices', 'label' => 'Fees Pay / Invoice', 'url' => 'fees/invoices'],
                ['key' => 'fee_collect', 'label' => 'Fees Collect', 'url' => 'fees/collect'],
                ['key' => 'fee_payments', 'label' => 'Payment History', 'url' => 'fees/payments'],
                ['key' => 'due_list', 'label' => 'Due List', 'url' => 'fees/due-list'],
                ['key' => 'due_reminder', 'label' => 'Due Reminder', 'url' => 'fees/due-reminder'],
            ]],
            ['label' => 'Homework', 'icon' => 'clipboard', 'items' => [
                ['key' => 'homeworks', 'label' => 'Homework', 'url' => 'r/homeworks'],
                ['key' => 'homework_report', 'label' => 'Evaluation Report', 'url' => 'homework/report'],
            ]],
            ['label' => 'Exam', 'icon' => 'document', 'items' => [
                ['key' => 'exam_terms', 'label' => 'Exam Term', 'url' => 'r/exam_terms'],
                ['key' => 'exam_halls', 'label' => 'Exam Hall', 'url' => 'r/exam_halls'],
                ['key' => 'mark_components', 'label' => 'Mark Components', 'url' => 'r/mark_components'],
                ['key' => 'mark_distributions', 'label' => 'Mark Distribution', 'url' => 'r/mark_distributions'],
                ['key' => 'exams', 'label' => 'Exam Setup', 'url' => 'r/exams'],
                ['key' => 'exam_schedules', 'label' => 'Exam Schedule', 'url' => 'r/exam_schedules'],
                ['key' => 'admit_cards', 'label' => 'Admit Card', 'url' => 'exam/admit-cards'],
            ]],
            ['label' => 'Result', 'icon' => 'chart', 'items' => [
                ['key' => 'mark_entry', 'label' => 'Mark Entries', 'url' => 'result/mark-entry'],
                ['key' => 'grades', 'label' => 'Grades Range', 'url' => 'r/grades'],
                ['key' => 'generate_position', 'label' => 'Generate Position', 'url' => 'result/generate'],
                ['key' => 'result_report', 'label' => 'Result Report', 'url' => 'result/report'],
            ]],
            ['label' => 'Card Management', 'icon' => 'id', 'items' => [
                ['key' => 'id_cards', 'label' => 'ID Card Print', 'url' => 'cards/id'],
                ['key' => 'card_templates', 'label' => 'Card Templates', 'url' => 'r/card_templates'],
            ]],
            ['label' => 'Certificate', 'icon' => 'award', 'items' => [
                ['key' => 'certificates', 'label' => 'Generate Certificate', 'url' => 'certificates'],
                ['key' => 'certificate_templates', 'label' => 'Certificate Templates', 'url' => 'r/certificate_templates'],
            ]],
            ['label' => 'Bulk SMS & Email', 'icon' => 'chat', 'items' => [
                ['key' => 'sms_balance', 'label' => 'SMS Balance & Recharge', 'url' => 'sms/balance'],
                ['key' => 'campaigns', 'label' => 'Send SMS / Email', 'url' => 'sms/send'],
                ['key' => 'sms_templates', 'label' => 'SMS Template', 'url' => 'r/sms_templates'],
                ['key' => 'email_templates', 'label' => 'Email Template', 'url' => 'r/email_templates'],
                ['key' => 'birthday_wish', 'label' => 'Birthday Wish', 'url' => 'sms/birthday'],
                ['key' => 'message_logs', 'label' => 'Delivery Report', 'url' => 'sms/report'],
            ]],
            ['label' => 'Parents', 'icon' => 'family', 'items' => [
                ['key' => 'guardians', 'label' => 'Parents List', 'url' => 'r/guardians'],
                ['key' => 'parent_login', 'label' => 'Login Deactivate', 'url' => 'logins/parents'],
            ]],
            ['label' => 'Employee', 'icon' => 'briefcase', 'items' => [
                ['key' => 'employees', 'label' => 'Employee List', 'url' => 'r/employees'],
                ['key' => 'departments', 'label' => 'Department', 'url' => 'r/departments'],
                ['key' => 'designations', 'label' => 'Designation', 'url' => 'r/designations'],
                ['key' => 'duty_shifts', 'label' => 'Duty Shift', 'url' => 'r/duty_shifts'],
                ['key' => 'employee_login', 'label' => 'Login Deactivate', 'url' => 'logins/employees'],
            ]],
            ['label' => 'HR & Payroll', 'icon' => 'wallet', 'items' => [
                ['key' => 'salary_templates', 'label' => 'Salary Template', 'url' => 'payroll/templates'],
                ['key' => 'salary_assign', 'label' => 'Salary Assign', 'url' => 'payroll/assign'],
                ['key' => 'salary_payments', 'label' => 'Salary Payment', 'url' => 'payroll/payments'],
                ['key' => 'advance_salaries', 'label' => 'Advance Salary', 'url' => 'r/advance_salaries'],
                ['key' => 'leave_categories', 'label' => 'Leave Category', 'url' => 'r/leave_categories'],
                ['key' => 'leave_applications', 'label' => 'Leave Applications', 'url' => 'r/leave_applications'],
                ['key' => 'my_application', 'label' => 'My Application', 'url' => 'my/applications'],
            ]],
            ['label' => 'Live Class Rooms', 'icon' => 'video', 'items' => [
                ['key' => 'live_classes', 'label' => 'Live Classes', 'url' => 'r/live_classes'],
                ['key' => 'live_report', 'label' => 'Live Class Report', 'url' => 'live/report'],
            ]],
            ['label' => 'Events', 'icon' => 'calendar', 'items' => [
                ['key' => 'event_types', 'label' => 'Event Type', 'url' => 'r/event_types'],
                ['key' => 'events', 'label' => 'Events', 'url' => 'r/events'],
                ['key' => 'notices', 'label' => 'Notice Board', 'url' => 'r/notices'],
            ]],
            ['label' => 'Library', 'icon' => 'book', 'items' => [
                ['key' => 'book_categories', 'label' => 'Book Category', 'url' => 'r/book_categories'],
                ['key' => 'books', 'label' => 'Books', 'url' => 'r/books'],
                ['key' => 'book_issues', 'label' => 'Book Issue/Return', 'url' => 'r/book_issues'],
            ]],
            ['label' => 'Transport', 'icon' => 'bus', 'items' => [
                ['key' => 'vehicles', 'label' => 'Vehicle', 'url' => 'r/vehicles'],
                ['key' => 'transport_routes', 'label' => 'Route', 'url' => 'r/transport_routes'],
                ['key' => 'stoppages', 'label' => 'Stoppage', 'url' => 'r/stoppages'],
                ['key' => 'transport_assigns', 'label' => 'Assign Vehicle', 'url' => 'r/transport_assigns'],
            ]],
            ['label' => 'Hostel', 'icon' => 'building', 'items' => [
                ['key' => 'hostels', 'label' => 'Hostel', 'url' => 'r/hostels'],
                ['key' => 'room_types', 'label' => 'Room Type', 'url' => 'r/room_types'],
                ['key' => 'hostel_rooms', 'label' => 'Room', 'url' => 'r/hostel_rooms'],
                ['key' => 'hostel_allocations', 'label' => 'Seat Allocation', 'url' => 'r/hostel_allocations'],
            ]],
            ['label' => 'Front Office', 'icon' => 'phone', 'items' => [
                ['key' => 'admission_enquiries', 'label' => 'Admission Enquiry', 'url' => 'r/admission_enquiries'],
                ['key' => 'visitors', 'label' => 'Visitor Book', 'url' => 'r/visitors'],
                ['key' => 'phone_calls', 'label' => 'Phone Call Log', 'url' => 'r/phone_calls'],
                ['key' => 'postals', 'label' => 'Postal Dispatch/Receive', 'url' => 'r/postals'],
                ['key' => 'complains', 'label' => 'Complain', 'url' => 'r/complains'],
                ['key' => 'front_office_setups', 'label' => 'Setup', 'url' => 'r/front_office_setups'],
            ]],
            ['label' => 'Office Accounting', 'icon' => 'bank', 'items' => [
                ['key' => 'accounts', 'label' => 'Account', 'url' => 'r/accounts'],
                ['key' => 'voucher_heads', 'label' => 'Voucher Head', 'url' => 'r/voucher_heads'],
                ['key' => 'deposits', 'label' => 'Deposit', 'url' => 'r/deposits'],
                ['key' => 'expenses', 'label' => 'Expense', 'url' => 'r/expenses'],
                ['key' => 'transactions', 'label' => 'All Transactions', 'url' => 'accounting/transactions'],
            ]],
            ['label' => 'Inventory', 'icon' => 'box', 'items' => [
                ['key' => 'products', 'label' => 'Product', 'url' => 'r/products'],
                ['key' => 'inventory_categories', 'label' => 'Category', 'url' => 'r/inventory_categories'],
                ['key' => 'inventory_subcategories', 'label' => 'Sub Category', 'url' => 'r/inventory_subcategories'],
                ['key' => 'brands', 'label' => 'Brand', 'url' => 'r/brands'],
                ['key' => 'units', 'label' => 'Unit', 'url' => 'r/units'],
                ['key' => 'suppliers', 'label' => 'Supplier', 'url' => 'r/suppliers'],
                ['key' => 'purchases', 'label' => 'Purchase', 'url' => 'inventory/purchases'],
                ['key' => 'stores', 'label' => 'Store', 'url' => 'r/stores'],
                ['key' => 'customers', 'label' => 'Customer', 'url' => 'r/customers'],
                ['key' => 'sales', 'label' => 'Sale', 'url' => 'inventory/sales'],
                ['key' => 'issues', 'label' => 'Issue', 'url' => 'inventory/issues'],
            ]],
            ['label' => 'Attachment', 'icon' => 'paperclip', 'items' => [
                ['key' => 'study_materials', 'label' => 'Study Materials', 'url' => 'r/study_materials'],
            ]],
            ['label' => 'Branches', 'icon' => 'map', 'items' => [
                ['key' => 'branches', 'label' => 'Branches', 'url' => 'r/branches'],
            ]],
            ['label' => 'Website Setting', 'icon' => 'globe', 'items' => [
                ['key' => 'website_settings', 'label' => 'Website Settings', 'url' => 'website/settings'],
                ['key' => 'web_sliders', 'label' => 'Slider', 'url' => 'r/web_sliders'],
                ['key' => 'web_cards', 'label' => 'Homepage Cards', 'url' => 'r/web_cards'],
                ['key' => 'web_pages', 'label' => 'Pages', 'url' => 'r/web_pages'],
                ['key' => 'web_galleries', 'label' => 'Gallery', 'url' => 'r/web_galleries'],
                ['key' => 'website_preview', 'label' => 'Preview Website', 'url' => '', 'external' => true],
            ]],
            ['label' => 'Setting', 'icon' => 'cog', 'items' => [
                ['key' => 'settings', 'label' => 'Institute Setting', 'url' => 'settings/institute'],
                ['key' => 'appearance', 'label' => 'Font & Color', 'url' => 'settings/appearance'],
                ['key' => 'roles', 'label' => 'Role Permission', 'url' => 'settings/roles'],
                ['key' => 'users', 'label' => 'Users & Password Reset', 'url' => 'settings/users'],
                ['key' => 'backup', 'label' => 'Backup & Restore', 'url' => 'settings/backup'],
                ['key' => 'data_import', 'label' => 'Data Import', 'url' => 'settings/import'],
                ['key' => 'profile', 'label' => 'My Profile', 'url' => 'profile'],
            ]],
        ];
    }

    /** Flat key => label list of all modules. */
    public static function modules(): array
    {
        $out = [];
        foreach (static::groups() as $g) {
            foreach ($g['items'] as $i) {
                $out[$i['key']] = ['label' => $i['label'], 'group' => $g['label']];
            }
        }
        return $out;
    }

    /** Groups filtered for the given user. */
    public static function for($user): array
    {
        $groups = [];
        foreach (static::groups() as $g) {
            $items = array_values(array_filter($g['items'], fn ($i) => Perm::allows($user, $i['key'], 'view')));
            if ($items) {
                $g['items'] = $items;
                $groups[] = $g;
            }
        }
        return $groups;
    }
}
