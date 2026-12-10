<?php

namespace App\Support;

/** Static option lists used by forms & filters (keys are stored, values are translated labels). */
class Enums
{
    public static function get(string $key): array
    {
        $all = [
            'gender' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
            'blood_group' => array_combine($bg = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], $bg),
            'religion' => ['islam' => 'Islam', 'hinduism' => 'Hinduism', 'buddhism' => 'Buddhism', 'christianity' => 'Christianity', 'other' => 'Other'],
            'status' => ['active' => 'Active', 'inactive' => 'Inactive'],
            'enrollment_status' => ['regular' => 'Regular', 'irregular' => 'Irregular', 'transferred' => 'Transferred', 'dropped' => 'Dropped'],
            'subject_type' => ['compulsory' => 'Compulsory', 'optional' => 'Optional', 'fourth' => '4th Subject'],
            'subject_kind' => ['theory' => 'Theory', 'practical' => 'Practical', 'both' => 'Theory & Practical'],
            'day' => ['saturday' => 'Saturday', 'sunday' => 'Sunday', 'monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday'],
            'attendance' => ['P' => 'Present', 'L' => 'Late', 'A' => 'Absent', 'LV' => 'Leave'],
            'frequency' => ['monthly' => 'Monthly', 'one_time' => 'One Time', 'yearly' => 'Yearly', 'exam' => 'Exam'],
            'payment_method' => ['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank', 'card' => 'Card'],
            'account_type' => ['cash' => 'Cash', 'bank' => 'Bank', 'mobile' => 'Mobile Banking'],
            'voucher_type' => ['income' => 'Income', 'expense' => 'Expense'],
            'invoice_status' => ['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid'],
            'approval' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'],
            'connection_method' => ['push' => 'ADMS Push (Cloud)', 'tcp' => 'TCP/IP (LAN)', 'usb' => 'USB Import'],
            'platform' => ['zoom' => 'Zoom', 'meet' => 'Google Meet', 'other' => 'Other'],
            'live_status' => ['scheduled' => 'Scheduled', 'live' => 'Live', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
            'member_type' => ['student' => 'Student', 'employee' => 'Employee'],
            'issue_status' => ['issued' => 'Issued', 'returned' => 'Returned', 'lost' => 'Lost'],
            'hostel_type' => ['boys' => 'Boys', 'girls' => 'Girls', 'combined' => 'Combined'],
            'fo_type' => ['source' => 'Source', 'purpose' => 'Purpose', 'reference' => 'Reference', 'complain_type' => 'Complain Type'],
            'enquiry_status' => ['active' => 'Active', 'passive' => 'Passive', 'won' => 'Won', 'lost' => 'Lost'],
            'call_type' => ['incoming' => 'Incoming', 'outgoing' => 'Outgoing'],
            'postal_type' => ['dispatch' => 'Dispatch', 'receive' => 'Receive'],
            'complain_status' => ['pending' => 'Pending', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'],
            'emp_role' => ['teacher' => 'Teacher', 'accountant' => 'Accountant', 'librarian' => 'Librarian', 'receptionist' => 'Receptionist', 'admin' => 'Admin', 'staff' => 'Staff (no login)'],
            'homework_status' => ['complete' => 'Complete', 'incomplete' => 'Incomplete', 'partial' => 'Partial'],
            'material_type' => ['document' => 'Document', 'assignment' => 'Assignment', 'syllabus' => 'Syllabus', 'video' => 'Video', 'other' => 'Other'],
            'audience' => ['all' => 'All', 'students' => 'Students', 'parents' => 'Parents', 'staff' => 'Staff'],
            'web_category' => ['institution' => 'Institution', 'academic' => 'Academic', 'department' => 'Department', 'admission' => 'Admission', 'other' => 'Other'],
            'card_type' => ['student' => 'Student ID Card', 'employee' => 'Employee ID Card', 'admit' => 'Admit Card'],
            'card_design' => ['classic' => 'Classic', 'modern' => 'Modern Gradient', 'minimal' => 'Minimal', 'bold' => 'Bold Header', 'wave' => 'Wave'],
            'cert_type' => ['student' => 'Student', 'employee' => 'Employee'],
            'cert_design' => ['royal' => 'Royal Border', 'modern' => 'Modern Ribbon', 'elegant' => 'Elegant Gold', 'minimal' => 'Minimal Clean', 'geometric' => 'Geometric'],
            'orientation' => ['portrait' => 'Portrait', 'landscape' => 'Landscape'],
            'issue_to' => ['employee' => 'Employee', 'student' => 'Student'],
        ];
        return $all[$key] ?? [];
    }
}
