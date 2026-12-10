<?php

namespace App\Services;

use App\Models\Institute;
use App\Models\Record;

/** Default data every new institute starts with. Runs with the tenant already set. */
class TenantSetup
{
    public static function bootstrap(Institute $inst): void
    {
        $mk = fn (string $table, array $rows) => array_map(fn ($r) => Record::make($table)->fill($r)->save(), $rows);

        $mk('branches', [['name' => 'Main Campus', 'code' => 'MAIN', 'phone' => $inst->phone, 'address' => $inst->address, 'is_active' => true]]);
        $y = (int) date('Y');
        $mk('academic_sessions', [['name' => (string) $y, 'start_date' => "$y-01-01", 'end_date' => "$y-12-31", 'is_current' => true]]);
        $mk('shifts', [['name' => 'Morning', 'start_time' => '08:00', 'end_time' => '12:30'], ['name' => 'Day', 'start_time' => '12:45', 'end_time' => '17:00']]);
        $mk('study_groups', [['name' => 'Science', 'name_bn' => 'বিজ্ঞান'], ['name' => 'Humanities', 'name_bn' => 'মানবিক'], ['name' => 'Business Studies', 'name_bn' => 'ব্যবসায় শিক্ষা']]);
        $mk('grades', [
            ['name' => 'A+', 'min_mark' => 80, 'max_mark' => 100, 'point' => 5.00, 'remark' => 'Outstanding'],
            ['name' => 'A', 'min_mark' => 70, 'max_mark' => 79.99, 'point' => 4.00, 'remark' => 'Excellent'],
            ['name' => 'A-', 'min_mark' => 60, 'max_mark' => 69.99, 'point' => 3.50, 'remark' => 'Very Good'],
            ['name' => 'B', 'min_mark' => 50, 'max_mark' => 59.99, 'point' => 3.00, 'remark' => 'Good'],
            ['name' => 'C', 'min_mark' => 40, 'max_mark' => 49.99, 'point' => 2.00, 'remark' => 'Satisfactory'],
            ['name' => 'D', 'min_mark' => 33, 'max_mark' => 39.99, 'point' => 1.00, 'remark' => 'Pass'],
            ['name' => 'F', 'min_mark' => 0, 'max_mark' => 32.99, 'point' => 0.00, 'remark' => 'Fail'],
        ]);
        $mk('mark_components', [['name' => 'Creative Question', 'short_code' => 'CQ'], ['name' => 'Multiple Choice', 'short_code' => 'MCQ'], ['name' => 'Practical', 'short_code' => 'PR'], ['name' => 'Continuous Assessment', 'short_code' => 'CA']]);
        $mk('fee_types', [
            ['name' => 'Tuition Fee', 'name_bn' => 'বেতন', 'frequency' => 'monthly', 'default_amount' => 0],
            ['name' => 'Admission Fee', 'name_bn' => 'ভর্তি ফি', 'frequency' => 'one_time', 'default_amount' => 2000],
            ['name' => 'Exam Fee', 'name_bn' => 'পরীক্ষার ফি', 'frequency' => 'exam', 'default_amount' => 300],
            ['name' => 'Session Fee', 'name_bn' => 'সেশন ফি', 'frequency' => 'yearly', 'default_amount' => 1000],
        ]);
        $mk('leave_categories', [['name' => 'Casual Leave', 'days_per_year' => 10], ['name' => 'Sick Leave', 'days_per_year' => 14], ['name' => 'Earned Leave', 'days_per_year' => 15]]);
        $mk('accounts', [['name' => 'Cash in Hand', 'type' => 'cash', 'opening_balance' => 0, 'balance' => 0, 'is_active' => true]]);
        $mk('voucher_heads', [
            ['name' => 'Student Fees', 'type' => 'income'], ['name' => 'Donation', 'type' => 'income'], ['name' => 'Inventory Sale', 'type' => 'income'],
            ['name' => 'Salary', 'type' => 'expense'], ['name' => 'Utility Bill', 'type' => 'expense'], ['name' => 'Stationery', 'type' => 'expense'], ['name' => 'Inventory Purchase', 'type' => 'expense'],
        ]);
        $mk('event_types', [['name' => 'Holiday', 'color' => '#dc2626'], ['name' => 'Exam', 'color' => '#7c3aed'], ['name' => 'Cultural', 'color' => '#059669'], ['name' => 'Meeting', 'color' => '#2563eb']]);
        $mk('front_office_setups', [
            ['type' => 'source', 'name' => 'Facebook'], ['type' => 'source', 'name' => 'Website'], ['type' => 'source', 'name' => 'Reference'],
            ['type' => 'purpose', 'name' => 'Admission'], ['type' => 'purpose', 'name' => 'Meeting'], ['type' => 'purpose', 'name' => 'Parent Visit'],
            ['type' => 'reference', 'name' => 'Teacher'], ['type' => 'reference', 'name' => 'Guardian'],
            ['type' => 'complain_type', 'name' => 'Academic'], ['type' => 'complain_type', 'name' => 'Transport'], ['type' => 'complain_type', 'name' => 'Others'],
        ]);
        $mk('sms_templates', [
            ['name' => 'Due Reminder', 'body' => 'Dear Parent, {name} (Class {class}, Roll {roll}) has due fees of Tk {due}. Please pay soon. - {institute}'],
            ['name' => 'Absent Notice', 'body' => 'Dear Parent, your child {name} is absent today {date}. - {institute}'],
            ['name' => 'Birthday Wish', 'body' => 'Happy Birthday {name}! Best wishes from {institute}.'],
            ['name' => 'বকেয়া রিমাইন্ডার', 'body' => 'সম্মানিত অভিভাবক, {name} (শ্রেণি {class}, রোল {roll}) এর বকেয়া {due} টাকা। দ্রুত পরিশোধ করুন। - {institute}'],
        ]);
        $mk('email_templates', [['name' => 'General Notice', 'subject' => 'Notice from {institute}', 'body' => "Dear {name},\n\nThis is a notice from {institute}.\n\nThank you."]]);

        // 5 modern card designs
        $cards = [
            ['classic', '#1d4ed8', '#f59e0b'], ['modern', '#7c3aed', '#ec4899'], ['minimal', '#0f766e', '#14b8a6'], ['bold', '#b91c1c', '#f97316'], ['wave', '#006a4e', '#f42a41'],
        ];
        foreach ($cards as $i => [$d, $p, $a]) {
            Record::make('card_templates')->fill(['type' => 'student', 'name' => 'Student '.ucfirst($d), 'design' => $d, 'primary_color' => $p, 'accent_color' => $a, 'show_qr' => true, 'orientation' => 'portrait', 'signature_title' => 'Principal', 'is_default' => $i === 0])->save();
        }
        Record::make('card_templates')->fill(['type' => 'employee', 'name' => 'Employee Modern', 'design' => 'modern', 'primary_color' => '#0f172a', 'accent_color' => '#2563eb', 'show_qr' => true, 'orientation' => 'portrait', 'signature_title' => 'Principal', 'is_default' => true])->save();
        Record::make('card_templates')->fill(['type' => 'admit', 'name' => 'Admit Card Classic', 'design' => 'classic', 'primary_color' => '#1e3a8a', 'accent_color' => '#b45309', 'show_qr' => true, 'orientation' => 'landscape', 'signature_title' => 'Controller of Examinations', 'is_default' => true])->save();

        // 5 modern certificate designs
        $certBody = 'This is to certify that {name}, son/daughter of {father_name} and {mother_name}, was a student of class {class} (Roll {roll}) of {institute} in session {session}. As far as we know, he/she bears a good moral character. We wish him/her every success in life.';
        $certs = [
            ['royal', 'Testimonial', '#1e3a8a', '#b45309'],
            ['modern', 'Certificate of Achievement', '#7c3aed', '#f59e0b'],
            ['elegant', 'Character Certificate', '#78350f', '#ca8a04'],
            ['minimal', 'Transfer Certificate', '#0f172a', '#2563eb'],
            ['geometric', 'Certificate of Participation', '#047857', '#f43f5e'],
        ];
        foreach ($certs as [$d, $t, $p, $a]) {
            Record::make('certificate_templates')->fill(['type' => 'student', 'name' => $t.' ('.ucfirst($d).')', 'design' => $d, 'title' => $t, 'body' => $certBody, 'primary_color' => $p, 'accent_color' => $a, 'show_qr' => true, 'left_signature' => 'Class Teacher', 'right_signature' => 'Principal'])->save();
        }
        Record::make('certificate_templates')->fill(['type' => 'employee', 'name' => 'Experience Certificate', 'design' => 'elegant', 'title' => 'Experience Certificate', 'body' => 'This is to certify that {name} ({emp_id}) has been working at {institute} as {designation} since {joining_date}. During this period we found him/her sincere, honest and dedicated.', 'primary_color' => '#1e3a8a', 'accent_color' => '#b45309', 'show_qr' => true, 'left_signature' => 'Accounts', 'right_signature' => 'Principal'])->save();

        $inst->putSettings([
            'theme' => \App\Support\Theme::PRESETS['Ocean Blue'] + ['font' => 'Hind Siliguri', 'font_size' => 15, 'radius' => 'md'],
            'attendance' => ['absent_sms' => false, 'student_late_after' => '09:15', 'absent_template' => 'Dear Parent, your child {name} (Roll {roll}) is absent today {date}. - {institute}'],
            'birthday' => ['students' => false, 'staff' => false, 'template' => 'Happy Birthday {name}! Best wishes from {institute}.'],
            'library' => ['fine_per_day' => 5],
            'website' => [
                'tagline' => 'Excellence in Education', 'about' => 'Welcome to '.$inst->name.'. We are committed to quality education with modern facilities and dedicated teachers.',
                'slide_duration' => 5, 'hotline' => $inst->phone, 'sections' => ['slider', 'cards', 'about', 'notices', 'teachers', 'events', 'video', 'gallery', 'map'],
                'show_online_admission' => true,
            ],
        ]);
    }
}
