<?php

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\Plan;
use App\Models\Record;
use App\Models\User;
use App\Services\Fees;
use App\Services\Results;
use App\Services\TenantSetup;
use App\Services\UserAccounts;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;

/** Demo school at /school/demo  — admin login 01700000000 / 123456 */
class DemoSchoolSeeder extends Seeder
{
    protected function mk(string $table, array $data)
    {
        $r = Record::make($table)->fill($data);
        $r->save();
        return $r;
    }

    public function run(): void
    {
        if (Institute::where('slug', 'demo')->exists()) {
            return;
        }
        mt_srand(2026);
        $inst = Institute::create([
            'name' => 'Dhaka Ideal Model High School', 'short_name' => 'DIMHS', 'slug' => 'demo', 'eiin' => '108234', 'reg_no' => 'REG-5521',
            'email' => 'info@dimhs.edu.bd', 'phone' => '01700000000', 'alt_phone' => '029001122', 'website' => 'dimhs.edu.bd',
            'address' => 'Road 7, Mirpur 10, Dhaka', 'post_office' => 'Mirpur', 'postal_code' => '1216',
            'plan_id' => Plan::orderByDesc('price')->value('id'), 'subscription_ends_at' => now()->addYear()->toDateString(), 'status' => 'active', 'sms_balance' => 2000,
            'receipt_footer' => 'Fees once paid are not refundable. Keep this receipt for future reference.',
        ]);
        app(\App\Support\Tenant::class)->set($inst);
        TenantSetup::bootstrap($inst);
        $logo = $this->svg('demo/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><circle cx="60" cy="60" r="58" fill="#1d4ed8"/><circle cx="60" cy="60" r="48" fill="none" stroke="#fbbf24" stroke-width="4"/><path d="M60 28 30 42l30 14 24-11.5V62h5V42L60 28Z" fill="#fff"/><path d="M42 54v12c0 5 8 10 18 10s18-5 18-10V54l-18 8.5L42 54Z" fill="#fbbf24"/><text x="60" y="100" font-size="12" font-family="sans-serif" text-anchor="middle" fill="#fff" font-weight="bold">DIMHS</text></svg>');
        $inst->update(['logo' => $logo]);

        User::create(['institute_id' => $inst->id, 'name' => 'Md. Rafiqul Islam', 'login_id' => '01700000000', 'phone' => '01700000000', 'email' => 'admin@dimhs.edu.bd', 'password' => '123456', 'role' => 'admin']);

        $main = Record::for('branches')->first();
        $mirpur = $this->mk('branches', ['name' => 'Pallabi Campus', 'code' => 'PLB', 'phone' => '01700000001', 'address' => 'Pallabi, Dhaka', 'is_active' => true]);
        $session = Record::for('academic_sessions')->where('is_current', true)->first();
        $shift = Record::for('shifts')->first();
        $groups = Record::for('study_groups')->pluck('id', 'name');

        // ---------------- Classes, sections, subjects
        $classes = [];
        foreach (['Six' => ['ষষ্ঠ', 6], 'Seven' => ['সপ্তম', 7], 'Eight' => ['অষ্টম', 8], 'Nine' => ['নবম', 9], 'Ten' => ['দশম', 10]] as $n => [$bn, $num]) {
            $c = $this->mk('school_classes', ['name' => $n, 'name_bn' => $bn, 'numeric_name' => $num, 'sort_order' => $num]);
            $classes[$n] = ['class' => $c, 'A' => $this->mk('sections', ['school_class_id' => $c->id, 'name' => 'A', 'capacity' => 40]), 'B' => $this->mk('sections', ['school_class_id' => $c->id, 'name' => 'B', 'capacity' => 40])];
        }
        $subjects = [];
        foreach ([['Bangla', 'বাংলা', '101'], ['English', 'ইংরেজি', '107'], ['Mathematics', 'গণিত', '109'], ['Science', 'বিজ্ঞান', '127'], ['Bangladesh & Global Studies', 'বাংলাদেশ ও বিশ্বপরিচয়', '150'],
            ['Religion', 'ধর্ম', '111'], ['ICT', 'তথ্য ও যোগাযোগ প্রযুক্তি', '154'], ['Physics', 'পদার্থবিজ্ঞান', '136'], ['Chemistry', 'রসায়ন', '137'], ['Biology', 'জীববিজ্ঞান', '138'],
            ['Higher Mathematics', 'উচ্চতর গণিত', '126'], ['Accounting', 'হিসাববিজ্ঞান', '146'], ['Agriculture', 'কৃষিশিক্ষা', '134']] as [$n, $bn, $code]) {
            $subjects[$n] = $this->mk('subjects', ['name' => $n, 'name_bn' => $bn, 'code' => $code, 'type' => 'theory']);
        }
        $common = ['Bangla', 'English', 'Mathematics', 'Religion', 'ICT'];
        foreach ($classes as $cn => $c) {
            $list = in_array($cn, ['Nine', 'Ten']) ? $common : array_merge($common, ['Science', 'Bangladesh & Global Studies', 'Agriculture']);
            foreach ($list as $i => $s) {
                $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'subject_id' => $subjects[$s]->id, 'subject_type' => $s === 'Agriculture' ? 'fourth' : 'compulsory', 'sort_order' => $i]);
            }
            if (in_array($cn, ['Nine', 'Ten'])) {
                foreach (['Physics', 'Chemistry', 'Biology'] as $s) {
                    $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'study_group_id' => $groups['Science'], 'subject_id' => $subjects[$s]->id, 'subject_type' => 'compulsory', 'sort_order' => 10]);
                }
                $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'study_group_id' => $groups['Science'], 'subject_id' => $subjects['Higher Mathematics']->id, 'subject_type' => 'fourth', 'sort_order' => 20]);
                $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'study_group_id' => $groups['Business Studies'], 'subject_id' => $subjects['Accounting']->id, 'subject_type' => 'compulsory', 'sort_order' => 10]);
                $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'subject_id' => $subjects['Bangladesh & Global Studies']->id, 'subject_type' => 'compulsory', 'sort_order' => 6]);
                $this->mk('class_subjects', ['school_class_id' => $c['class']->id, 'subject_id' => $subjects['Agriculture']->id, 'subject_type' => 'optional', 'sort_order' => 30]);
            }
            $cq = Record::for('mark_components')->where('short_code', 'CQ')->value('id');
            $mcq = Record::for('mark_components')->where('short_code', 'MCQ')->value('id');
            foreach (Record::for('class_subjects')->where('school_class_id', $c['class']->id)->pluck('subject_id')->unique() as $sid) {
                $this->mk('mark_distributions', ['school_class_id' => $c['class']->id, 'subject_id' => $sid, 'mark_component_id' => $cq, 'full_marks' => 70, 'pass_marks' => 23]);
                $this->mk('mark_distributions', ['school_class_id' => $c['class']->id, 'subject_id' => $sid, 'mark_component_id' => $mcq, 'full_marks' => 30, 'pass_marks' => 10]);
            }
        }

        // ---------------- Employees (20)
        $depts = [];
        foreach (['Science', 'Arts', 'Commerce', 'Administration'] as $d) {
            $depts[$d] = $this->mk('departments', ['name' => $d]);
        }
        $des = [];
        foreach ([['Principal', 'প্রধান শিক্ষক', 1], ['Assistant Head Teacher', 'সহকারী প্রধান শিক্ষক', 1], ['Senior Teacher', 'সিনিয়র শিক্ষক', 1], ['Assistant Teacher', 'সহকারী শিক্ষক', 1],
            ['Accountant', 'হিসাবরক্ষক', 0], ['Librarian', 'গ্রন্থাগারিক', 0], ['Receptionist', 'অভ্যর্থনাকারী', 0], ['Office Assistant', 'অফিস সহকারী', 0], ['Guard', 'নিরাপত্তা প্রহরী', 0]] as [$n, $bn, $t]) {
            $des[$n] = $this->mk('designations', ['name' => $n, 'name_bn' => $bn, 'is_teacher' => (bool) $t]);
        }
        $duty = $this->mk('duty_shifts', ['name' => 'Day Duty', 'start_time' => '08:00', 'end_time' => '15:00', 'late_after' => 15]);
        $tplT = $this->salaryTemplate('Senior Teacher', 25000, [['name' => 'House Rent', 'amount' => 5000], ['name' => 'Medical', 'amount' => 1500]], [['name' => 'Provident Fund', 'amount' => 1000]]);
        $tplA = $this->salaryTemplate('Assistant Teacher', 18000, [['name' => 'House Rent', 'amount' => 4000], ['name' => 'Medical', 'amount' => 1000]], [['name' => 'Provident Fund', 'amount' => 700]]);
        $tplS = $this->salaryTemplate('Office Staff', 12000, [['name' => 'House Rent', 'amount' => 2500]], []);
        $staff = [
            ['Prof. Abdul Hakim', 'প্রফেসর আব্দুল হাকিম', 'teacher', 'Principal', 'Administration', $tplT, 'male'],
            ['Shahana Parvin', 'শাহানা পারভীন', 'teacher', 'Assistant Head Teacher', 'Arts', $tplT, 'female'],
            ['Md. Kamrul Hasan', 'মোঃ কামরুল হাসান', 'teacher', 'Senior Teacher', 'Science', $tplT, 'male'],
            ['Nasrin Akter', 'নাসরিন আক্তার', 'teacher', 'Senior Teacher', 'Arts', $tplT, 'female'],
            ['Mizanur Rahman', 'মিজানুর রহমান', 'teacher', 'Senior Teacher', 'Science', $tplT, 'male'],
            ['Farhana Yasmin', 'ফারহানা ইয়াসমিন', 'teacher', 'Assistant Teacher', 'Science', $tplA, 'female'],
            ['Shafiqul Islam', 'শফিকুল ইসলাম', 'teacher', 'Assistant Teacher', 'Commerce', $tplA, 'male'],
            ['Rokeya Begum', 'রোকেয়া বেগম', 'teacher', 'Assistant Teacher', 'Arts', $tplA, 'female'],
            ['Anisur Rahman', 'আনিসুর রহমান', 'teacher', 'Assistant Teacher', 'Science', $tplA, 'male'],
            ['Tahmina Sultana', 'তাহমিনা সুলতানা', 'teacher', 'Assistant Teacher', 'Arts', $tplA, 'female'],
            ['Jahangir Alam', 'জাহাঙ্গীর আলম', 'teacher', 'Assistant Teacher', 'Commerce', $tplA, 'male'],
            ['Sumaiya Khatun', 'সুমাইয়া খাতুন', 'teacher', 'Assistant Teacher', 'Science', $tplA, 'female'],
            ['Habibur Rahman', 'হাবিবুর রহমান', 'teacher', 'Assistant Teacher', 'Arts', $tplA, 'male'],
            ['Abul Kalam', 'আবুল কালাম', 'accountant', 'Accountant', 'Administration', $tplS, 'male'],
            ['Monira Akter', 'মনিরা আক্তার', 'librarian', 'Librarian', 'Administration', $tplS, 'female'],
            ['Sadia Islam', 'সাদিয়া ইসলাম', 'receptionist', 'Receptionist', 'Administration', $tplS, 'female'],
            ['Rashed Khan', 'রাশেদ খান', 'staff', 'Office Assistant', 'Administration', $tplS, 'male'],
            ['Alamgir Hossain', 'আলমগীর হোসেন', 'staff', 'Office Assistant', 'Administration', $tplS, 'male'],
            ['Kader Mia', 'কাদের মিয়া', 'staff', 'Guard', 'Administration', $tplS, 'male'],
            ['Nur Islam', 'নূর ইসলাম', 'staff', 'Guard', 'Administration', $tplS, 'male'],
        ];
        $employees = [];
        foreach ($staff as $i => [$name, $bn, $role, $d, $dep, $tpl, $g]) {
            $e = \App\Models\Employee::create([
                'emp_id' => 'E'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'name' => $name, 'name_bn' => $bn, 'role' => $role, 'is_teacher' => $role === 'teacher',
                'branch_id' => $i % 6 === 5 ? $mirpur->id : $main->id, 'department_id' => $depts[$dep]->id, 'designation_id' => $des[$d]->id, 'duty_shift_id' => $duty->id,
                'salary_template_id' => $tpl->id, 'phone' => '0171100'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'email' => null, 'gender' => $g,
                'dob' => Carbon::create(1975 + $i, ($i % 12) + 1, ($i % 27) + 1)->toDateString(), 'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$i % 4], 'religion' => 'islam',
                'qualification' => $role === 'teacher' ? ['M.Sc', 'M.A', 'B.Sc (Hons), B.Ed', 'M.Com'][$i % 4] : 'HSC', 'joining_date' => Carbon::create(2010 + ($i % 12), 1, 1)->toDateString(),
                'address' => 'Mirpur, Dhaka', 'status' => 'active', 'login_active' => true, 'show_on_website' => $role === 'teacher',
            ]);
            UserAccounts::syncEmployee($e);
            $employees[] = $e;
        }
        $teachers = array_values(array_filter($employees, fn ($e) => $e->is_teacher));

        // class teacher for subjects + routine
        $days = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        $slots = [['08:00', '08:45'], ['08:45', '09:30'], ['09:30', '10:15'], ['10:30', '11:15'], ['11:15', '12:00']];
        $ti = 0;
        foreach ($classes as $cn => $c) {
            $csub = Record::for('class_subjects')->where('school_class_id', $c['class']->id)->whereNull('study_group_id')->pluck('subject_id')->unique()->values();
            foreach (['A', 'B'] as $sec) {
                foreach ($days as $di => $day) {
                    foreach ($slots as $si => [$st, $en]) {
                        $sid = $csub[($di + $si) % $csub->count()];
                        $this->mk('class_routines', ['branch_id' => $main->id, 'academic_session_id' => $session->id, 'school_class_id' => $c['class']->id, 'section_id' => $c[$sec]->id,
                            'shift_id' => $shift->id, 'day' => $day, 'subject_id' => $sid, 'employee_id' => $teachers[($ti + $si + $di) % count($teachers)]->id, 'start_time' => $st, 'end_time' => $en, 'room' => (string) (100 + $c['class']->numeric_name * 2 + ($sec === 'B' ? 1 : 0))]);
                    }
                }
                $ti++;
            }
        }

        // ---------------- Students (75)
        $first = ['Rahim', 'Karim', 'Tanvir', 'Sakib', 'Arif', 'Nayeem', 'Fahim', 'Rafi', 'Imran', 'Shuvo', 'Tamim', 'Rakib', 'Sabbir', 'Mehedi', 'Ashik', 'Nusrat', 'Sadia', 'Fatema', 'Ayesha', 'Mim', 'Tania', 'Jannat', 'Riya', 'Sumi', 'Lamia', 'Anika', 'Maliha', 'Tasnim', 'Afia', 'Nabila'];
        $firstBn = ['রহিম', 'করিম', 'তানভীর', 'সাকিব', 'আরিফ', 'নাঈম', 'ফাহিম', 'রাফি', 'ইমরান', 'শুভ', 'তামিম', 'রাকিব', 'সাব্বির', 'মেহেদী', 'আশিক', 'নুসরাত', 'সাদিয়া', 'ফাতেমা', 'আয়েশা', 'মিম', 'তানিয়া', 'জান্নাত', 'রিয়া', 'সুমি', 'লামিয়া', 'আনিকা', 'মালিহা', 'তাসনিম', 'আফিয়া', 'নাবিলা'];
        $last = ['Ahmed', 'Hossain', 'Islam', 'Rahman', 'Uddin', 'Khan', 'Chowdhury', 'Sarkar', 'Mia', 'Akter'];
        $lastBn = ['আহমেদ', 'হোসেন', 'ইসলাম', 'রহমান', 'উদ্দিন', 'খান', 'চৌধুরী', 'সরকার', 'মিয়া', 'আক্তার'];
        $fathers = ['Abdul Karim', 'Mofizul Islam', 'Nurul Huda', 'Shahidul Alam', 'Golam Mostafa', 'Abul Hossain', 'Delwar Hossain', 'Mahbubur Rahman', 'Zahirul Haque', 'Anwar Hossain'];
        $mothers = ['Rahima Begum', 'Salma Khatun', 'Nasima Akter', 'Shirin Sultana', 'Hasina Begum', 'Rokshana Parvin', 'Laila Arjumand', 'Kohinoor Begum', 'Morium Begum', 'Shahnaz Parvin'];
        $sids = [];
        $n = 0;
        $fees = ['Six' => 600, 'Seven' => 650, 'Eight' => 700, 'Nine' => 850, 'Ten' => 900];
        foreach ($classes as $cn => $c) {
            for ($k = 1; $k <= 15; $k++) {
                $n++;
                $fi = ($n * 7) % 30;
                $li = ($n * 3) % 10;
                $female = $fi >= 15;
                $g = \App\Models\Guardian::create([
                    'father_name' => $fathers[($n + 2) % 10].' '.$last[$li], 'father_phone' => '0181'.str_pad((string) (2000000 + $n), 7, '0', STR_PAD_LEFT), 'father_occupation' => ['Business', 'Service', 'Teacher', 'Farmer', 'Doctor'][$n % 5],
                    'mother_name' => $mothers[$n % 10], 'mother_phone' => '0191'.str_pad((string) (3000000 + $n), 7, '0', STR_PAD_LEFT), 'mother_occupation' => 'Housewife',
                    'address' => ['Mirpur 10', 'Pallabi', 'Kazipara', 'Shewrapara', 'Mirpur 2'][$n % 5].', Dhaka', 'login_active' => true,
                ]);
                UserAccounts::syncGuardian($g);
                $s = \App\Models\Student::create([
                    'sid' => date('Y').str_pad((string) $n, 4, '0', STR_PAD_LEFT), 'guardian_id' => $g->id,
                    'name' => $first[$fi].' '.$last[$li], 'name_bn' => $firstBn[$fi].' '.$lastBn[$li], 'phone' => $n % 3 === 0 ? '0161'.str_pad((string) (4000000 + $n), 7, '0', STR_PAD_LEFT) : null,
                    'birth_reg_no' => '2012'.str_pad((string) (1000000000000 + $n * 7919), 13, '0', STR_PAD_LEFT),
                    'dob' => Carbon::create((int) date('Y') - $c['class']->numeric_name - 6, (($n * 5) % 12) + 1, (($n * 11) % 27) + 1)->toDateString(),
                    'gender' => $female ? 'female' : 'male', 'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-', 'B-'][$n % 6], 'religion' => $n % 9 === 0 ? 'hinduism' : 'islam',
                    'present_address' => $g->address, 'permanent_address' => ['Cumilla', 'Barishal', 'Rangpur', 'Khulna', 'Sylhet'][$n % 5],
                    'admission_date' => $session->start_date, 'monthly_fee' => 0, 'status' => 'active',
                ]);
                UserAccounts::syncStudent($s);
                $sec = $k <= 8 ? 'A' : 'B';
                $grp = in_array($cn, ['Nine', 'Ten']) ? ($k % 3 === 0 ? $groups['Business Studies'] : $groups['Science']) : null;
                $en = \App\Models\Enrollment::create([
                    'student_id' => $s->id, 'branch_id' => $k % 5 === 0 ? $mirpur->id : $main->id, 'academic_session_id' => $session->id, 'school_class_id' => $c['class']->id,
                    'section_id' => $c[$sec]->id, 'study_group_id' => $grp, 'shift_id' => $shift->id, 'roll' => (string) ($sec === 'A' ? $k : $k - 8),
                    'fee_start_month' => Carbon::parse($session->start_date)->format('Y-m'), 'enrollment_status' => 'regular', 'is_primary' => true,
                ]);
                foreach (Record::for('class_subjects')->where('school_class_id', $c['class']->id)->where(fn ($q) => $q->whereNull('study_group_id')->orWhere('study_group_id', $grp))->get() as $cs) {
                    if ($cs->subject_type === 'optional') {
                        continue;
                    }
                    $this->mk('enrollment_subjects', ['enrollment_id' => $en->id, 'subject_id' => $cs->subject_id, 'subject_type' => $cs->subject_type]);
                }
                $sids[] = $s->id;
            }
            $tuition = Record::for('fee_types')->where('frequency', 'monthly')->first();
            $this->mk('fee_structures', ['academic_session_id' => $session->id, 'school_class_id' => $c['class']->id, 'fee_type_id' => $tuition->id, 'amount' => $fees[$cn]]);
        }
        // one sibling: student #2 shares guardian with student #1
        $s2 = \App\Models\Student::find($sids[1]);
        $s2->update(['guardian_id' => \App\Models\Student::find($sids[0])->guardian_id]);
        // a deactivated student and one multi-class enrollment
        \App\Models\Student::find(end($sids))->update(['status' => 'inactive', 'deactivated_at' => now()->subDays(20)->toDateString(), 'deactivate_reason' => 'Transferred']);
        \App\Models\Enrollment::create(['student_id' => $sids[3], 'academic_session_id' => $session->id, 'school_class_id' => $classes['Seven']['class']->id, 'section_id' => $classes['Seven']['A']->id, 'roll' => '50', 'is_primary' => false, 'enrollment_status' => 'regular']);

        // ---------------- Fees: invoices for last 3 months + current, payments
        auth()->setUser(User::where('institute_id', $inst->id)->where('role', 'admin')->first());
        $tuitionIds = Record::for('fee_types')->where('frequency', 'monthly')->pluck('id')->all();
        for ($m = 3; $m >= 0; $m--) {
            $month = now()->startOfMonth()->subMonths($m)->format('Y-m');
            $list = \App\Support\StudentQuery::make(new Request())->where('students.status', 'active')->get();
            Fees::generate($list, $month, $tuitionIds, now()->startOfMonth()->subMonths($m)->day(10)->toDateString());
        }
        $cash = Record::for('accounts')->first();
        $bank = $this->mk('accounts', ['name' => 'Dutch-Bangla Bank', 'type' => 'bank', 'bank_name' => 'DBBL', 'account_no' => '1101100012345', 'opening_balance' => 150000, 'balance' => 150000, 'is_active' => true]);
        $this->mk('accounts', ['name' => 'bKash Merchant', 'type' => 'mobile', 'opening_balance' => 0, 'balance' => 0, 'is_active' => true]);
        foreach (\App\Models\FeeInvoice::orderBy('month')->get() as $i => $inv) {
            $monthsAgo = Carbon::createFromFormat('Y-m-d', $inv->month.'-01')->diffInMonths(now()->startOfMonth());
            $payProb = $monthsAgo >= 2 ? 92 : ($monthsAgo >= 1 ? 80 : 45);
            if (mt_rand(1, 100) <= $payProb) {
                $student = \App\Models\Student::with('enrollment')->find($inv->student_id);
                $date = Carbon::createFromFormat('Y-m-d', $inv->month.'-'.str_pad((string) mt_rand(3, 18), 2, '0', STR_PAD_LEFT));
                if ($date->isFuture()) {
                    $date = now();
                }
                $partial = mt_rand(1, 10) === 1;
                Fees::collect($student, [$inv->id => $partial ? round($inv->total / 2) : $inv->total], ['method' => ['cash', 'cash', 'bkash', 'nagad'][$i % 4], 'paid_at' => $date->toDateString()]);
            }
        }
        // ---------------- Accounting expenses for 6 months
        $heads = Record::for('voucher_heads')->where('type', 'expense')->pluck('id', 'name');
        for ($m = 5; $m >= 0; $m--) {
            $d = now()->startOfMonth()->subMonths($m);
            foreach ([['Utility Bill', 8500], ['Stationery', 3200]] as [$h, $amt]) {
                $this->mk('transactions', ['type' => 'expense', 'account_id' => $cash->id, 'voucher_head_id' => $heads[$h], 'amount' => $amt + mt_rand(0, 2000), 'date' => $d->copy()->addDays(5)->toDateString(), 'note' => $h.' '.$d->format('M Y'), 'branch_id' => $main->id]);
            }
        }
        $this->mk('transactions', ['type' => 'deposit', 'account_id' => $bank->id, 'voucher_head_id' => Record::for('voucher_heads')->where('name', 'Donation')->value('id'), 'amount' => 50000, 'date' => now()->subMonths(2)->toDateString(), 'note' => 'Donation from alumni association']);

        // ---------------- Salary: paid for last month
        $lastMonth = now()->subMonth()->format('Y-m');
        foreach ($employees as $e) {
            $t = \App\Models\SalaryTemplate::find($e->salary_template_id);
            $p = \App\Models\SalaryPayment::create(['slip_no' => next_number('salary_payments', 'slip_no', 'SAL-'), 'employee_id' => $e->id, 'month' => $lastMonth, 'basic' => $t->basic,
                'allowance' => $t->allowanceTotal(), 'deduction' => $t->deductionTotal(), 'advance_deduction' => 0, 'bonus' => 0, 'net' => $t->net, 'method' => 'bank', 'account_id' => $bank->id, 'paid_at' => now()->startOfMonth()->toDateString()]);
            \App\Services\Accounting::post('expense', (float) $t->net, 'Salary', 'salary_payment', $p->id, $bank->id, $p->paid_at, $e->name, $e->branch_id, $p->slip_no);
        }
        foreach (Record::for('accounts')->pluck('id') as $aid) {
            \App\Services\Accounting::recalc($aid);
        }
        $this->mk('advance_salaries', ['employee_id' => $employees[5]->id, 'amount' => 3000, 'reason' => 'Family emergency', 'deduct_month' => now()->format('Y-m'), 'status' => 'pending']);
        $leaveCat = Record::for('leave_categories')->first();
        $this->mk('leave_applications', ['employee_id' => $employees[7]->id, 'leave_category_id' => $leaveCat->id, 'from_date' => now()->addDays(3)->toDateString(), 'to_date' => now()->addDays(4)->toDateString(), 'days' => 2, 'reason' => 'Personal work', 'status' => 'pending']);

        // ---------------- Attendance: last 10 school days
        $day = now();
        $done = 0;
        while ($done < 10) {
            if ($day->isFriday()) {
                $day = $day->copy()->subDay();
                continue;
            }
            foreach (\App\Models\Enrollment::where('is_primary', true)->get() as $e) {
                $r = mt_rand(1, 100);
                $this->mk('student_attendances', ['student_id' => $e->student_id, 'enrollment_id' => $e->id, 'branch_id' => $e->branch_id, 'school_class_id' => $e->school_class_id, 'section_id' => $e->section_id,
                    'date' => $day->toDateString(), 'status' => $r <= 85 ? 'P' : ($r <= 92 ? 'L' : ($r <= 98 ? 'A' : 'LV')), 'in_time' => '08:'.str_pad((string) mt_rand(0, 30), 2, '0', STR_PAD_LEFT).':00', 'source' => $r % 2 ? 'device' : 'manual']);
            }
            foreach ($employees as $e) {
                $r = mt_rand(1, 100);
                $this->mk('employee_attendances', ['employee_id' => $e->id, 'branch_id' => $e->branch_id, 'date' => $day->toDateString(), 'status' => $r <= 90 ? 'P' : ($r <= 96 ? 'L' : 'A'), 'in_time' => '07:5'.mt_rand(0, 9).':00', 'out_time' => '15:0'.mt_rand(0, 9).':00', 'source' => 'device']);
            }
            $done++;
            $day = $day->copy()->subDay();
        }
        $this->mk('devices', ['name' => 'Main Gate ZKTeco K40', 'branch_id' => $main->id, 'serial' => 'BJ2C201060001', 'connection_method' => 'push', 'ip' => '192.168.1.201', 'port' => 4370, 'comm_key' => '0', 'timezone' => 'Asia/Dhaka', 'is_active' => true, 'last_connected_at' => now()->subMinutes(7)]);

        // ---------------- Exams: Half Yearly (published, with marks) + Annual (upcoming)
        $terms = [];
        foreach ([['Half Yearly', 'অর্ধ-বার্ষিক', 1], ['Annual', 'বার্ষিক', 2]] as [$tn, $tb, $o]) {
            $terms[$tn] = $this->mk('exam_terms', ['name' => $tn, 'name_bn' => $tb, 'sort_order' => $o]);
        }
        $hall = $this->mk('exam_halls', ['name' => 'Main Hall', 'capacity' => 120]);
        $this->mk('exam_halls', ['name' => 'Room 201', 'capacity' => 40]);
        foreach ($classes as $cn => $c) {
            $half = \App\Models\Exam::create(['branch_id' => null, 'academic_session_id' => $session->id, 'exam_term_id' => $terms['Half Yearly']->id, 'school_class_id' => $c['class']->id,
                'name' => 'Half Yearly - '.$cn, 'start_date' => now()->subMonths(2)->toDateString(), 'end_date' => now()->subMonths(2)->addDays(10)->toDateString(), 'is_published' => true]);
            $annual = \App\Models\Exam::create(['academic_session_id' => $session->id, 'exam_term_id' => $terms['Annual']->id, 'school_class_id' => $c['class']->id,
                'name' => 'Annual - '.$cn, 'start_date' => now()->addDays(12)->toDateString(), 'end_date' => now()->addDays(24)->toDateString(), 'is_published' => false]);
            $subIds = Record::for('class_subjects')->where('school_class_id', $c['class']->id)->pluck('subject_id')->unique()->values();
            foreach ($subIds as $k => $sid) {
                $this->mk('exam_schedules', ['exam_id' => $annual->id, 'subject_id' => $sid, 'date' => now()->addDays(12 + $k)->toDateString(), 'start_time' => '10:00', 'end_time' => '13:00', 'exam_hall_id' => $hall->id]);
            }
            $cq = Record::for('mark_components')->where('short_code', 'CQ')->value('id');
            $mcq = Record::for('mark_components')->where('short_code', 'MCQ')->value('id');
            foreach (\App\Models\Enrollment::where('school_class_id', $c['class']->id)->where('is_primary', true)->get() as $en) {
                $talent = mt_rand(45, 95);
                foreach (\App\Models\EnrollmentSubject::where('enrollment_id', $en->id)->get() as $es) {
                    $comp = Results::components($c['class']->id, $es->subject_id);
                    $vals = [$cq => min(70, max(8, round($talent * 0.7 + mt_rand(-12, 8)))), $mcq => min(30, max(5, round($talent * 0.3 + mt_rand(-5, 4))))];
                    [$tot, $gr, $pt] = Results::evaluate($comp, $vals, false);
                    \App\Models\Mark::create(['exam_id' => $half->id, 'student_id' => $en->student_id, 'enrollment_id' => $en->id, 'subject_id' => $es->subject_id, 'components' => $vals, 'total' => $tot, 'grade' => $gr, 'point' => $pt]);
                }
            }
            Results::generate($half);
        }

        // ---------------- Homework, live classes, materials
        foreach (array_slice(array_keys($classes), 0, 5) as $i => $cn) {
            $c = $classes[$cn];
            $this->mk('homeworks', ['branch_id' => $main->id, 'academic_session_id' => $session->id, 'school_class_id' => $c['class']->id, 'section_id' => $c['A']->id, 'subject_id' => $subjects['Mathematics']->id,
                'employee_id' => $teachers[$i]->id, 'title' => 'Exercise '.($i + 3).'.1 (1-10)', 'description' => 'Solve all problems in your khata.', 'assign_date' => now()->subDays(2)->toDateString(), 'submission_date' => now()->addDays(2)->toDateString()]);
            $this->mk('live_classes', ['branch_id' => $main->id, 'school_class_id' => $c['class']->id, 'section_id' => null, 'subject_id' => $subjects['English']->id, 'employee_id' => $teachers[$i + 1]->id,
                'title' => 'English Grammar: Tense', 'platform' => $i % 2 ? 'meet' : 'zoom', 'link' => $i % 2 ? 'https://meet.google.com/abc-defg-hij' : 'https://zoom.us/j/1234567890', 'start_at' => now()->addDays($i)->setTime(19, 0), 'duration' => 40, 'status' => 'scheduled']);
            $this->mk('study_materials', ['branch_id' => $main->id, 'school_class_id' => $c['class']->id, 'subject_id' => $subjects['Science']->id, 'title' => 'Science Syllabus '.$cn, 'type' => 'syllabus', 'link' => 'https://nctb.gov.bd', 'description' => 'Full syllabus for this session']);
        }

        // ---------------- Events & notices
        $types = Record::for('event_types')->pluck('id', 'name');
        foreach ([['Annual Sports Day', 'Cultural', 15], ['Victory Day Celebration', 'Holiday', 6], ['Parents Meeting', 'Meeting', 9], ['Science Fair 2026', 'Cultural', 20], ['Winter Vacation Begins', 'Holiday', 25]] as [$t, $ty, $d]) {
            $this->mk('events', ['title' => $t, 'event_type_id' => $types[$ty], 'start_date' => now()->addDays($d)->toDateString(), 'end_date' => now()->addDays($d)->toDateString(), 'description' => $t.' at the school campus. All students are requested to attend.', 'is_published' => true]);
        }
        foreach ([['Annual Exam Routine Published', 'The annual examination will start from '.now()->addDays(12)->format('d F Y').'. Collect admit cards from the office.'], ['Admission Going On for Next Session', 'Admission for classes Six to Nine is going on. Apply online from our website.'],
            ['Monthly Fee Payment Reminder', 'Please pay the monthly fees within the 10th of every month to avoid fine.'], ['Victory Day Holiday', 'The school will remain closed on 16 December on the occasion of Victory Day.']] as $i => [$t, $b]) {
            $this->mk('notices', ['title' => $t, 'body' => $b, 'date' => now()->subDays($i * 3)->toDateString(), 'audience' => 'all', 'is_published' => true]);
        }

        // ---------------- Library, transport, hostel, front office, inventory
        $bc = [];
        foreach (['Literature', 'Science', 'Mathematics', 'History', 'Islamic'] as $b) {
            $bc[$b] = $this->mk('book_categories', ['name' => $b]);
        }
        $books = [];
        foreach ([['Gitanjali', 'Rabindranath Tagore', 'Literature'], ['Pather Panchali', 'Bibhutibhushan', 'Literature'], ['A Brief History of Time', 'Stephen Hawking', 'Science'], ['Physics for SSC', 'Dr. Shahjahan Tapan', 'Science'],
            ['Higher Math Made Easy', 'S. U. Ahmed', 'Mathematics'], ['Muktijuddher Itihas', 'Muntassir Mamoon', 'History'], ['Himu', 'Humayun Ahmed', 'Literature'], ['Chemistry Basics', 'Hajari & Nag', 'Science'],
            ['Seerat-un-Nabi', 'Allama Shibli', 'Islamic'], ['Feluda Samagra', 'Satyajit Ray', 'Literature']] as $i => [$t, $a, $cat]) {
            $q = 3 + $i % 4;
            $books[] = $this->mk('books', ['title' => $t, 'author' => $a, 'book_category_id' => $bc[$cat]->id, 'rack_no' => 'R-'.($i % 5 + 1), 'quantity' => $q, 'available' => $q, 'price' => 150 + $i * 30, 'publisher' => 'Ananya']);
        }
        foreach (array_slice($sids, 0, 5) as $i => $sid) {
            $this->mk('book_issues', ['book_id' => $books[$i]->id, 'member_type' => 'student', 'student_id' => $sid, 'issue_date' => now()->subDays(10 + $i)->toDateString(), 'due_date' => now()->subDays($i - 2)->toDateString(), 'status' => 'issued']);
            $books[$i]->update(['available' => $books[$i]->quantity - 1]);
        }
        $route = $this->mk('transport_routes', ['name' => 'Mirpur - Uttara', 'start_point' => 'Mirpur 10', 'end_point' => 'Uttara Sector 7', 'fare' => 1200]);
        $st1 = $this->mk('stoppages', ['transport_route_id' => $route->id, 'name' => 'Mirpur 10 Circle', 'pickup_time' => '07:00', 'fare' => 1000]);
        $this->mk('stoppages', ['transport_route_id' => $route->id, 'name' => 'Airport', 'pickup_time' => '07:20', 'fare' => 1200]);
        $bus = $this->mk('vehicles', ['vehicle_no' => 'DHAKA METRO-JA-11-2233', 'model' => 'Toyota Coaster', 'capacity' => 30, 'driver_name' => 'Mokbul Hossain', 'driver_phone' => '01755000111', 'driver_license' => 'DK0123456', 'helper_name' => 'Sohel', 'helper_phone' => '01755000222']);
        foreach (array_slice($sids, 10, 6) as $sid) {
            $this->mk('transport_assigns', ['student_id' => $sid, 'vehicle_id' => $bus->id, 'transport_route_id' => $route->id, 'stoppage_id' => $st1->id, 'fare' => 1000, 'start_date' => $session->start_date]);
        }
        $hostel = $this->mk('hostels', ['name' => 'Shaheed Smriti Boys Hostel', 'type' => 'boys', 'address' => 'Campus', 'warden_name' => 'Md. Jalal', 'warden_phone' => '01733000999']);
        $rt = $this->mk('room_types', ['name' => '4 Seat Non-AC', 'description' => 'Shared room']);
        $room = $this->mk('hostel_rooms', ['hostel_id' => $hostel->id, 'room_type_id' => $rt->id, 'room_no' => '101', 'beds' => 4, 'cost_per_bed' => 3000]);
        foreach (array_slice($sids, 20, 3) as $i => $sid) {
            $this->mk('hostel_allocations', ['student_id' => $sid, 'hostel_room_id' => $room->id, 'bed_no' => (string) ($i + 1), 'from_date' => $session->start_date, 'monthly_fee' => 3000]);
        }
        $this->mk('admission_enquiries', ['name' => 'Mahmudul Hasan', 'phone' => '01822334455', 'school_class_id' => $classes['Six']['class']->id, 'source' => 'Facebook', 'date' => now()->toDateString(), 'next_follow_up' => now()->addDays(3)->toDateString(), 'status' => 'active', 'note' => 'Asking about admission fee']);
        $this->mk('visitors', ['name' => 'Rezaul Karim', 'phone' => '01922113344', 'purpose' => 'Parent Visit', 'person_to_meet' => 'Principal', 'persons' => 2, 'date' => now()->toDateString(), 'in_time' => '10:15', 'out_time' => '10:45']);
        $this->mk('phone_calls', ['name' => 'Selina Akter', 'phone' => '01633221100', 'date' => now()->toDateString(), 'call_type' => 'incoming', 'duration' => '3 min', 'note' => 'Asked about exam routine']);
        $this->mk('complains', ['complain_by' => 'Guardian of Roll 5 (Six A)', 'phone' => '01711998877', 'complain_type' => 'Transport', 'date' => now()->subDay()->toDateString(), 'description' => 'Bus arrived late two days.', 'status' => 'pending']);
        $this->mk('postals', ['type' => 'receive', 'title' => 'Dhaka Education Board', 'reference_no' => 'DEB/2026/115', 'date' => now()->subDays(4)->toDateString(), 'note' => 'Registration circular']);
        $icat = $this->mk('inventory_categories', ['name' => 'Stationery']);
        $sub = $this->mk('inventory_categories', ['name' => 'Paper', 'parent_id' => $icat->id]);
        $unit = $this->mk('units', ['name' => 'Piece', 'short_name' => 'pcs']);
        $sup = $this->mk('suppliers', ['name' => 'Nilkhet Book & Stationery', 'phone' => '01799887766', 'address' => 'Nilkhet, Dhaka']);
        $this->mk('stores', ['name' => 'Main Store', 'location' => 'Ground floor', 'keeper' => 'Rashed Khan']);
        foreach ([['A4 Paper Ream', 'P-001', 450, 520, 25], ['White Board Marker', 'M-002', 35, 50, 120], ['Exam Khata', 'K-003', 12, 20, 600], ['School Tie', 'U-004', 80, 150, 60]] as [$pn, $code, $pp, $sp, $stock]) {
            $this->mk('products', ['name' => $pn, 'code' => $code, 'inventory_category_id' => $icat->id, 'sub_category_id' => $pn === 'A4 Paper Ream' ? $sub->id : null, 'unit_id' => $unit->id, 'purchase_price' => $pp, 'sale_price' => $sp, 'stock' => $stock, 'alert_qty' => 10]);
        }

        // ---------------- Website content (SVG placeholders, replace with real photos later)
        $slides = [['#1d4ed8', '#7c3aed', 'Welcome to '.$inst->name], ['#059669', '#0ea5e9', 'Admission Going On'], ['#b91c1c', '#f59e0b', 'Excellence in Education']];
        foreach ($slides as $i => [$a, $b, $t]) {
            $img = $this->svg("demo/slide{$i}.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 600"><defs><linearGradient id="g" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="'.$a.'"/><stop offset="1" stop-color="'.$b.'"/></linearGradient></defs><rect width="1600" height="600" fill="url(#g)"/><circle cx="1350" cy="120" r="220" fill="#fff" opacity=".08"/><circle cx="200" cy="520" r="260" fill="#fff" opacity=".06"/><g fill="#fff" opacity=".18"><rect x="1000" y="260" width="420" height="260" rx="12"/><rect x="1060" y="200" width="300" height="70" rx="10"/></g></svg>');
            $this->mk('web_sliders', ['image' => $img, 'title' => $t, 'subtitle' => 'Quality education with modern facilities since 1995', 'sort_order' => $i, 'is_active' => true]);
        }
        foreach ([['Online Admission', 'অনলাইন ভর্তি', '📝', 'admission', '#2563eb'], ['Results', 'ফলাফল', '🏆', 'results', '#059669'], ['Notice Board', 'নোটিশ', '📢', 'notices', '#d97706'], ['Teachers', 'শিক্ষকবৃন্দ', '👩‍🏫', 'teachers', '#7c3aed']] as $i => [$t, $tb, $ic, $link, $col]) {
            $this->mk('web_cards', ['title' => $t, 'title_bn' => $tb, 'icon' => $ic, 'body' => 'Click to see '.$t, 'link' => $link, 'color' => $col, 'sort_order' => $i]);
        }
        foreach ([['About Us', 'আমাদের সম্পর্কে', 'institution', '<p>Dhaka Ideal Model High School was established in 1995 with a vision to provide quality education in Mirpur.</p>'], ['History', 'ইতিহাস', 'institution', '<p>Started with 120 students, today the school has more than 1500 students and 60 teachers.</p>'],
            ['Mission & Vision', 'লক্ষ্য ও উদ্দেশ্য', 'institution', '<ul><li>Quality education</li><li>Moral values</li><li>Digital learning</li></ul>'], ['Science Department', 'বিজ্ঞান বিভাগ', 'department', '<p>Well equipped physics, chemistry and biology labs.</p>'],
            ['Academic Calendar', 'একাডেমিক ক্যালেন্ডার', 'academic', '<p>January: Session starts. June: Half yearly exam. December: Annual exam.</p>'], ['Admission Rules', 'ভর্তির নিয়ম', 'admission', '<p>Admission test is held in December for classes Six to Nine.</p>']] as $i => [$t, $tb, $cat, $body]) {
            $this->mk('web_pages', ['title' => $t, 'title_bn' => $tb, 'slug' => \Illuminate\Support\Str::slug($t), 'category' => $cat, 'body' => $body, 'body_bn' => null, 'show_in_menu' => true, 'sort_order' => $i, 'is_published' => true]);
        }
        foreach (['Annual Sports', 'Science Fair', 'Cultural Program', 'Prize Giving', 'Study Tour', 'Debate Club'] as $i => $t) {
            $img = $this->svg("demo/gallery{$i}.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="hsl('.($i * 55).',65%,55%)"/><circle cx="300" cy="80" r="40" fill="#fff" opacity=".5"/><path d="M0 300 120 160 200 240 280 170 400 300Z" fill="#fff" opacity=".35"/><text x="20" y="40" font-family="sans-serif" font-size="26" fill="#fff" font-weight="bold">'.$t.'</text></svg>');
            $this->mk('web_galleries', ['image' => $img, 'title' => $t, 'category' => 'Events', 'sort_order' => $i]);
        }
        $inst->refresh();
        $inst->putSettings(['website' => array_merge($inst->setting('website', []), [
            'tagline' => 'Excellence in Education since 1995', 'established' => '1995', 'principal_name' => 'Prof. Abdul Hakim',
            'principal_message' => 'We believe every child can shine. Our dedicated teachers and modern facilities help students grow with knowledge, discipline and values.',
            'about' => 'Dhaka Ideal Model High School is one of the leading schools in Mirpur, Dhaka. We offer classes Six to Ten in Science, Humanities and Business Studies groups with experienced teachers, digital classrooms, science labs and a rich library.',
            'hotline' => '01700000000', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3650.4!2d90.36!3d23.80!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1',
            'facebook' => 'https://facebook.com', 'footer_text' => 'A model institution for quality education.',
            'sections' => ['slider', 'cards', 'about', 'notices', 'stats', 'teachers', 'departments', 'events', 'video', 'gallery', 'map'], 'show_online_admission' => true, 'show_results' => true,
        ])]);
        $this->mk('online_admissions', ['application_no' => 'APP-26DEMO01', 'academic_session_id' => $session->id, 'school_class_id' => $classes['Six']['class']->id, 'name' => 'Arafat Hossain', 'phone' => '01812345678',
            'gender' => 'male', 'father_name' => 'Belal Hossain', 'mother_name' => 'Rina Begum', 'address' => 'Kazipara, Dhaka', 'previous_school' => 'Sunflower Kindergarten', 'status' => 'pending']);
        auth()->forgetUser();
        app(\App\Support\Tenant::class)->set(null);
    }

    protected function salaryTemplate(string $name, float $basic, array $al, array $de): \App\Models\SalaryTemplate
    {
        $t = new \App\Models\SalaryTemplate(['name' => $name, 'basic' => $basic, 'allowances' => $al, 'deductions' => $de]);
        $t->computeTotals();
        $t->save();
        return $t;
    }

    protected function svg(string $path, string $content): string
    {
        $full = public_path('uploads/'.$path);
        @mkdir(dirname($full), 0775, true);
        file_put_contents($full, $content);
        return $path;
    }
}
