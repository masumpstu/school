<?php
/*
 | Compact schema for every tenant table. Each table automatically gets:
 |   id, institute_id (indexed), created_at, updated_at
 | Column syntax: name:type[?][=default]
 |   s=string  t=text  lt=longText  i=integer  u=unsigned int  d=decimal(12,2)
 |   dt=date  tm=time  ts=timestamp  b=boolean  fk=foreign id (indexed)
 |   ? = nullable
 */
return [
    // ---------- Academic ----------
    'academic_sessions' => 'name:s, start_date:dt?, end_date:dt?, is_current:b=0',
    'shifts' => 'name:s, start_time:tm?, end_time:tm?',
    'school_classes' => 'name:s, name_bn:s?, numeric_name:i=0, sort_order:i=0',
    'sections' => 'school_class_id:fk, name:s, capacity:u?',
    'study_groups' => 'name:s, name_bn:s?',
    'subjects' => 'name:s, name_bn:s?, code:s?, type:s=theory',
    'class_subjects' => 'school_class_id:fk, study_group_id:fk?, subject_id:fk, subject_type:s=compulsory, employee_id:fk?, sort_order:i=0',
    'class_routines' => 'branch_id:fk?, academic_session_id:fk?, school_class_id:fk, section_id:fk?, shift_id:fk?, day:s, subject_id:fk, employee_id:fk?, start_time:tm, end_time:tm, room:s?',

    // ---------- Students ----------
    'guardians' => 'user_id:fk?, father_name:s?, father_phone:s?, father_occupation:s?, mother_name:s?, mother_phone:s?, mother_occupation:s?, guardian_name:s?, guardian_phone:s?, guardian_relation:s?, email:s?, nid:s?, address:t?, login_active:b=1',
    'students' => 'user_id:fk?, guardian_id:fk?, sid:s, name:s, name_bn:s?, phone:s?, email:s?, birth_reg_no:s?, dob:dt?, gender:s?, blood_group:s?, religion:s?, photo:s?, present_address:t?, permanent_address:t?, admission_date:dt?, monthly_fee:d=0, status:s=active, deactivated_at:dt?, deactivate_reason:s?, device_pin:s?',
    'enrollments' => 'student_id:fk, branch_id:fk?, academic_session_id:fk, school_class_id:fk, section_id:fk?, study_group_id:fk?, shift_id:fk?, roll:s?, fee_start_month:s?, enrollment_status:s=regular, is_primary:b=1',
    'enrollment_subjects' => 'enrollment_id:fk, subject_id:fk, subject_type:s=compulsory',
    'online_admissions' => 'application_no:s, branch_id:fk?, academic_session_id:fk?, school_class_id:fk?, study_group_id:fk?, name:s, name_bn:s?, phone:s, email:s?, dob:dt?, gender:s?, blood_group:s?, religion:s?, birth_reg_no:s?, father_name:s?, father_phone:s?, mother_name:s?, mother_phone:s?, address:t?, previous_school:s?, photo:s?, status:s=pending, student_id:fk?, note:t?',

    // ---------- Attendance ----------
    'student_attendances' => 'student_id:fk, enrollment_id:fk?, branch_id:fk?, school_class_id:fk?, section_id:fk?, date:dt, status:s=P, in_time:tm?, source:s=manual, sms_sent:b=0, note:s?',
    'employee_attendances' => 'employee_id:fk, branch_id:fk?, date:dt, status:s=P, in_time:tm?, out_time:tm?, source:s=manual, note:s?',
    'devices' => 'branch_id:fk?, name:s, serial:s, connection_method:s=push, ip:s?, port:u=4370, comm_key:s?, timezone:s=Asia/Dhaka, is_active:b=1, last_connected_at:ts?, last_synced_at:ts?',
    'device_logs' => 'device_id:fk, pin:s, punched_at:ts, status:s?, processed:b=0',
    'device_commands' => 'device_id:fk, command:t, status:s=pending, sent_at:ts?',

    // ---------- Fees ----------
    'fee_types' => 'name:s, name_bn:s?, frequency:s=monthly, default_amount:d=0',
    'fee_structures' => 'academic_session_id:fk?, school_class_id:fk, study_group_id:fk?, fee_type_id:fk, amount:d=0',
    'fee_invoices' => 'invoice_no:s, student_id:fk, enrollment_id:fk?, branch_id:fk?, academic_session_id:fk?, month:s?, title:s?, total:d=0, discount:d=0, fine:d=0, paid:d=0, due:d=0, status:s=unpaid, due_date:dt?',
    'fee_invoice_items' => 'fee_invoice_id:fk, fee_type_id:fk?, title:s, amount:d=0',
    'fee_payments' => 'receipt_no:s, student_id:fk, branch_id:fk?, amount:d=0, discount:d=0, fine:d=0, method:s=cash, reference:s?, account_id:fk?, paid_at:dt, collected_by:fk?, note:s?',
    'fee_payment_items' => 'fee_payment_id:fk, fee_invoice_id:fk, amount:d=0, discount:d=0, fine:d=0',

    // ---------- Accounting ----------
    'accounts' => 'name:s, type:s=cash, bank_name:s?, account_no:s?, opening_balance:d=0, balance:d=0, is_active:b=1',
    'voucher_heads' => 'name:s, type:s=expense',
    'transactions' => 'branch_id:fk?, account_id:fk, voucher_head_id:fk?, type:s, amount:d=0, date:dt, reference:s?, note:t?, source_type:s?, source_id:fk?, created_by:fk?',

    // ---------- Homework / Live / Materials ----------
    'homeworks' => 'branch_id:fk?, academic_session_id:fk?, school_class_id:fk, section_id:fk?, subject_id:fk?, employee_id:fk?, title:s, description:t?, attachment:s?, assign_date:dt, submission_date:dt?',
    'homework_evaluations' => 'homework_id:fk, student_id:fk, status:s=incomplete, marks:d?, remark:s?, evaluated_at:dt?',
    'live_classes' => 'branch_id:fk?, school_class_id:fk, section_id:fk?, subject_id:fk?, employee_id:fk?, title:s, platform:s=zoom, link:s, meeting_id:s?, passcode:s?, start_at:ts, duration:u=40, status:s=scheduled, note:t?',
    'study_materials' => 'branch_id:fk?, school_class_id:fk?, subject_id:fk?, title:s, type:s=document, file:s?, link:s?, description:t?, uploaded_by:fk?',

    // ---------- Exam & Result ----------
    'exam_terms' => 'name:s, name_bn:s?, sort_order:i=0',
    'exam_halls' => 'name:s, capacity:u=0, note:s?',
    'mark_components' => 'name:s, short_code:s',
    'mark_distributions' => 'school_class_id:fk, subject_id:fk, mark_component_id:fk, full_marks:d=0, pass_marks:d=0',
    'exams' => 'branch_id:fk?, academic_session_id:fk, exam_term_id:fk, school_class_id:fk, name:s?, start_date:dt?, end_date:dt?, is_published:b=0, note:t?',
    'exam_schedules' => 'exam_id:fk, subject_id:fk, date:dt, start_time:tm?, end_time:tm?, exam_hall_id:fk?',
    'marks' => 'exam_id:fk, student_id:fk, enrollment_id:fk?, subject_id:fk, components:t?, total:d=0, grade:s?, point:d=0, is_absent:b=0',
    'grades' => 'name:s, min_mark:d=0, max_mark:d=0, point:d=0, remark:s?',
    'exam_results' => 'exam_id:fk, student_id:fk, enrollment_id:fk?, total_marks:d=0, gpa:d=0, grade:s?, failed_subjects:u=0, class_position:u?, section_position:u?, status:s=pass',

    // ---------- Cards & Certificates ----------
    'card_templates' => 'type:s, name:s, design:s=classic, primary_color:s=#1d4ed8, accent_color:s=#f59e0b, show_qr:b=1, orientation:s=portrait, signature_title:s?, signature_image:s?, background:s?, is_default:b=0',
    'certificate_templates' => 'type:s=student, name:s, design:s=royal, title:s, body:t, primary_color:s=#1e3a8a, accent_color:s=#b45309, show_qr:b=1, left_signature:s?, right_signature:s?, signature_image:s?',
    'issued_certificates' => 'certificate_template_id:fk, holder_type:s, holder_id:fk, serial:s, code:s, issued_at:dt',

    // ---------- Employees & HR ----------
    'departments' => 'name:s',
    'designations' => 'name:s, name_bn:s?, is_teacher:b=0',
    'duty_shifts' => 'name:s, start_time:tm, end_time:tm, late_after:u=15',
    'employees' => 'user_id:fk?, branch_id:fk?, emp_id:s, name:s, name_bn:s?, role:s=teacher, department_id:fk?, designation_id:fk?, duty_shift_id:fk?, salary_template_id:fk?, phone:s?, email:s?, gender:s?, dob:dt?, blood_group:s?, religion:s?, nid:s?, qualification:s?, joining_date:dt?, photo:s?, address:t?, status:s=active, login_active:b=1, device_pin:s?, is_teacher:b=0, show_on_website:b=1',
    'salary_templates' => 'name:s, basic:d=0, allowances:t?, deductions:t?, gross:d=0, net:d=0',
    'salary_payments' => 'slip_no:s, employee_id:fk, month:s, basic:d=0, allowance:d=0, deduction:d=0, advance_deduction:d=0, bonus:d=0, net:d=0, method:s=cash, account_id:fk?, paid_at:dt, note:s?, paid_by:fk?',
    'advance_salaries' => 'employee_id:fk, amount:d=0, reason:t?, deduct_month:s?, status:s=pending, approved_by:fk?, is_deducted:b=0',
    'leave_categories' => 'name:s, days_per_year:u=0',
    'leave_applications' => 'employee_id:fk, leave_category_id:fk, from_date:dt, to_date:dt, days:u=1, reason:t?, attachment:s?, status:s=pending, approved_by:fk?, remark:s?',

    // ---------- Events / Notices ----------
    'event_types' => 'name:s, color:s=#2563eb',
    'events' => 'branch_id:fk?, event_type_id:fk?, title:s, description:t?, start_date:dt, end_date:dt?, image:s?, is_published:b=1',
    'notices' => 'title:s, body:t?, date:dt, attachment:s?, audience:s=all, is_published:b=1',

    // ---------- Library ----------
    'book_categories' => 'name:s',
    'books' => 'book_category_id:fk?, title:s, author:s?, isbn:s?, publisher:s?, edition:s?, rack_no:s?, quantity:u=1, available:u=1, price:d=0',
    'book_issues' => 'book_id:fk, member_type:s=student, student_id:fk?, employee_id:fk?, issue_date:dt, due_date:dt, return_date:dt?, fine:d=0, status:s=issued',

    // ---------- Transport ----------
    'vehicles' => 'vehicle_no:s, model:s?, capacity:u=0, driver_name:s?, driver_phone:s?, driver_license:s?, helper_name:s?, helper_phone:s?, note:s?',
    'transport_routes' => 'name:s, start_point:s?, end_point:s?, fare:d=0',
    'stoppages' => 'transport_route_id:fk, name:s, pickup_time:tm?, fare:d=0',
    'transport_assigns' => 'student_id:fk, vehicle_id:fk?, transport_route_id:fk?, stoppage_id:fk?, fare:d=0, start_date:dt?',

    // ---------- Hostel ----------
    'hostels' => 'name:s, type:s=boys, address:s?, warden_name:s?, warden_phone:s?',
    'room_types' => 'name:s, description:s?',
    'hostel_rooms' => 'hostel_id:fk, room_type_id:fk?, room_no:s, beds:u=1, cost_per_bed:d=0',
    'hostel_allocations' => 'student_id:fk, hostel_room_id:fk, bed_no:s?, from_date:dt?, to_date:dt?, monthly_fee:d=0',

    // ---------- Front Office ----------
    'front_office_setups' => 'type:s, name:s',
    'admission_enquiries' => 'name:s, phone:s, email:s?, address:s?, school_class_id:fk?, source:s?, reference:s?, date:dt, next_follow_up:dt?, status:s=active, note:t?',
    'visitors' => 'name:s, phone:s?, purpose:s?, person_to_meet:s?, persons:u=1, date:dt, in_time:tm?, out_time:tm?, id_card:s?, note:s?',
    'phone_calls' => 'name:s, phone:s, date:dt, call_type:s=incoming, duration:s?, next_follow_up:dt?, note:t?',
    'postals' => 'type:s=dispatch, title:s, reference_no:s?, address:s?, date:dt, attachment:s?, note:s?',
    'complains' => 'complain_by:s, phone:s?, complain_type:s?, source:s?, date:dt, description:t?, action_taken:t?, assigned_to:s?, status:s=pending',

    // ---------- Inventory ----------
    'inventory_categories' => 'parent_id:fk?, name:s',
    'brands' => 'name:s',
    'units' => 'name:s, short_name:s?',
    'suppliers' => 'name:s, phone:s?, email:s?, address:s?, company:s?',
    'stores' => 'name:s, location:s?, keeper:s?',
    'customers' => 'name:s, phone:s?, email:s?, address:s?',
    'products' => 'inventory_category_id:fk?, sub_category_id:fk?, brand_id:fk?, unit_id:fk?, name:s, code:s?, purchase_price:d=0, sale_price:d=0, stock:d=0, alert_qty:d=0, description:s?',
    'purchases' => 'supplier_id:fk?, store_id:fk?, invoice_no:s, date:dt, total:d=0, paid:d=0, note:s?',
    'purchase_items' => 'purchase_id:fk, product_id:fk, qty:d=0, price:d=0, total:d=0',
    'sales' => 'customer_id:fk?, invoice_no:s, date:dt, total:d=0, paid:d=0, note:s?',
    'sale_items' => 'sale_id:fk, product_id:fk, qty:d=0, price:d=0, total:d=0',
    'issues' => 'issue_to:s=employee, student_id:fk?, employee_id:fk?, date:dt, return_date:dt?, note:s?',
    'issue_items' => 'issue_id:fk, product_id:fk, qty:d=0',

    // ---------- Communication ----------
    'sms_templates' => 'name:s, body:t',
    'email_templates' => 'name:s, subject:s, body:t',
    'campaigns' => 'channel:s=sms, title:s, audience:t?, message:t, subject:s?, total:u=0, sent:u=0, failed:u=0, status:s=queued, created_by:fk?',
    'message_logs' => 'campaign_id:fk?, channel:s=sms, recipient:s, name:s?, message:t, status:s=queued, credits:u=0, response:t?, sent_at:ts?, purpose:s?',

    // ---------- Website ----------
    'web_sliders' => 'title:s?, subtitle:s?, image:s, link:s?, sort_order:i=0, is_active:b=1',
    'web_pages' => 'slug:s, title:s, title_bn:s?, body:lt?, body_bn:lt?, category:s=institution, image:s?, show_in_menu:b=1, sort_order:i=0, is_published:b=1',
    'web_galleries' => 'title:s?, image:s, category:s?, sort_order:i=0',
    'web_cards' => 'title:s, title_bn:s?, icon:s?, body:t?, link:s?, color:s=#2563eb, sort_order:i=0',

    // ---------- Backups ----------
    'backups' => 'file:s, groups:t?, size:u=0, created_by:fk?, note:s?',
];
