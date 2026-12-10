<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentSubject;
use App\Models\FeeInvoice;
use App\Models\Guardian;
use App\Models\OnlineAdmission;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\UserAccounts;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdmissionController extends Controller
{
    protected function exists(string $table): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists($table, 'id')->where('institute_id', tid());
    }

    protected function formData(): array
    {
        return [
            'branches' => options('branches'),
            'sessions' => options('academic_sessions'),
            'classes' => SchoolClass::orderBy('sort_order')->orderBy('numeric_name')->get(),
            'sections' => Section::orderBy('name')->get(),
            'groups' => options('study_groups'),
            'shifts' => options('shifts'),
            'classSubjects' => ClassSubject::with('subject')->orderBy('sort_order')->get(),
        ];
    }

    public static function nextSid(): string
    {
        return next_number('students', 'sid', date('Y'), 4);
    }

    public function create(Request $request)
    {
        $student = null;
        $enrollment = null;
        $chosen = [];
        $prefill = null;
        if ($request->filled('online')) {
            $prefill = OnlineAdmission::find($request->online);
        }
        return view('admin.admission.form', $this->formData() + ['student' => $student, 'enrollment' => $enrollment, 'chosen' => $chosen, 'sid' => static::nextSid(), 'prefill' => $prefill]);
    }

    public function edit($id)
    {
        $student = Student::with('guardian')->findOrFail($id);
        $enrollment = Enrollment::where('student_id', $id)->where('is_primary', true)->latest('id')->first();
        $chosen = $enrollment ? EnrollmentSubject::where('enrollment_id', $enrollment->id)->where('subject_type', '!=', 'compulsory')->pluck('subject_type', 'subject_id')->all() : [];
        return view('admin.admission.form', $this->formData() + ['student' => $student, 'enrollment' => $enrollment, 'chosen' => $chosen, 'sid' => $student->sid, 'prefill' => null]);
    }

    protected function rules(?Student $student): array
    {
        return [
            'sid' => ['required', 'string', 'max:30', Rule::unique('students', 'sid')->where('institute_id', tid())->ignore($student?->id)],
            'branch_id' => ['nullable', $this->exists('branches')],
            'academic_session_id' => ['required', $this->exists('academic_sessions')],
            'school_class_id' => ['required', $this->exists('school_classes')],
            'study_group_id' => ['nullable', $this->exists('study_groups')],
            'section_id' => ['nullable', $this->exists('sections')],
            'shift_id' => ['nullable', $this->exists('shifts')],
            'roll' => 'nullable|string|max:20',
            'admission_date' => 'nullable|date',
            'fee_start_month' => 'nullable|date_format:Y-m',
            'enrollment_status' => 'required|in:regular,irregular,transferred,dropped',
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'email' => 'nullable|email|max:255',
            'birth_reg_no' => 'nullable|string|max:30',
            'dob' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
            'blood_group' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'religion' => 'nullable|in:islam,hinduism,buddhism,christianity,other',
            'monthly_fee' => 'nullable|numeric|min:0',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status' => 'required|in:active,inactive',
            'present_address' => 'nullable|string|max:1000',
            'permanent_address' => 'nullable|string|max:1000',
            'parent_mode' => 'required|in:existing,new',
            'guardian_id' => ['nullable', 'required_if:parent_mode,existing', $this->exists('guardians')],
            'father_name' => 'nullable|string|max:255',
            'father_phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'father_occupation' => 'nullable|string|max:255',
            'mother_name' => 'nullable|string|max:255',
            'mother_phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'mother_occupation' => 'nullable|string|max:255',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'guardian_relation' => 'nullable|string|max:50',
            'optional_subjects' => 'nullable|array',
            'optional_subjects.*' => ['nullable', $this->exists('subjects')],
            'fourth_subject' => ['nullable', $this->exists('subjects')],
            'admission_fee' => 'nullable|numeric|min:0',
            'online_id' => 'nullable|integer',
        ];
    }

    public function store(Request $request)
    {
        $plan = tenant()->plan;
        if ($plan && $plan->max_students > 0 && Student::where('status', 'active')->count() >= $plan->max_students) {
            return back()->withInput()->with('error', __('Your plan allows maximum :n active students. Please upgrade.', ['n' => $plan->max_students]));
        }
        $data = $request->validate($this->rules(null), ['father_phone.regex' => __('Enter a valid 11 digit mobile number.')]);
        if ($data['parent_mode'] === 'new' && empty($data['father_name']) && empty($data['mother_name']) && empty($data['guardian_name'])) {
            return back()->withInput()->withErrors(['father_name' => __('Enter at least one parent / guardian name.')]);
        }
        $student = DB::transaction(fn () => $this->persist($request, $data, null));
        activity('New admission', $student->sid);
        return redirect(t_url('students/'.$student->id))->with('success', __('Admission completed. Student ID: :sid', ['sid' => $student->sid]));
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $data = $request->validate($this->rules($student));
        DB::transaction(fn () => $this->persist($request, $data, $student));
        return redirect(t_url('students/'.$student->id))->with('success', __('Student updated successfully.'));
    }

    protected function persist(Request $request, array $data, ?Student $student): Student
    {
        // Parent
        if ($data['parent_mode'] === 'existing') {
            $guardian = Guardian::findOrFail($data['guardian_id']);
        } else {
            $gdata = collect($data)->only(['father_name', 'father_phone', 'father_occupation', 'mother_name', 'mother_phone', 'mother_occupation', 'guardian_name', 'guardian_phone', 'guardian_relation'])->all();
            $gdata['address'] = $data['present_address'] ?? null;
            $guardian = $student?->guardian_id ? Guardian::find($student->guardian_id) : null;
            if ($guardian) {
                $guardian->update($gdata);
            } else {
                $guardian = Guardian::create($gdata + ['login_active' => true]);
            }
        }
        UserAccounts::syncGuardian($guardian);

        $sdata = collect($data)->only(['sid', 'name', 'name_bn', 'phone', 'email', 'birth_reg_no', 'dob', 'gender', 'blood_group', 'religion', 'monthly_fee', 'status', 'present_address', 'permanent_address', 'admission_date'])->all();
        $sdata['guardian_id'] = $guardian->id;
        $sdata['monthly_fee'] = $sdata['monthly_fee'] ?? 0;
        $sdata['admission_date'] = $sdata['admission_date'] ?? now()->toDateString();
        if ($request->hasFile('photo')) {
            $sdata['photo'] = store_upload($request->file('photo'), 'students', 'image');
        } elseif (! $student && ! empty($data['online_id'])) {
            $sdata['photo'] = OnlineAdmission::find($data['online_id'])?->photo;
        }
        if ($student) {
            $student->update($sdata);
        } else {
            $student = Student::create($sdata);
        }
        UserAccounts::syncStudent($student);

        $edata = collect($data)->only(['branch_id', 'academic_session_id', 'school_class_id', 'section_id', 'study_group_id', 'shift_id', 'roll', 'fee_start_month', 'enrollment_status'])->all();
        $enrollment = Enrollment::where('student_id', $student->id)->where('is_primary', true)->latest('id')->first();
        if ($enrollment) {
            $enrollment->update($edata);
        } else {
            $enrollment = Enrollment::create($edata + ['student_id' => $student->id, 'is_primary' => true]);
        }

        // Subjects: compulsory from class config + chosen optional / 4th subject
        EnrollmentSubject::where('enrollment_id', $enrollment->id)->delete();
        $config = ClassSubject::where('school_class_id', $enrollment->school_class_id)
            ->where(fn ($q) => $q->whereNull('study_group_id')->orWhere('study_group_id', $enrollment->study_group_id))->get();
        foreach ($config->where('subject_type', 'compulsory') as $cs) {
            EnrollmentSubject::create(['enrollment_id' => $enrollment->id, 'subject_id' => $cs->subject_id, 'subject_type' => 'compulsory']);
        }
        foreach (array_filter($data['optional_subjects'] ?? []) as $sid) {
            EnrollmentSubject::create(['enrollment_id' => $enrollment->id, 'subject_id' => $sid, 'subject_type' => 'optional']);
        }
        if (! empty($data['fourth_subject'])) {
            EnrollmentSubject::create(['enrollment_id' => $enrollment->id, 'subject_id' => $data['fourth_subject'], 'subject_type' => 'fourth']);
        }

        if (! empty($data['admission_fee']) && (float) $data['admission_fee'] > 0) {
            $inv = FeeInvoice::create([
                'invoice_no' => next_number('fee_invoices', 'invoice_no', 'INV-'), 'student_id' => $student->id, 'enrollment_id' => $enrollment->id,
                'branch_id' => $enrollment->branch_id, 'academic_session_id' => $enrollment->academic_session_id, 'month' => now()->format('Y-m'),
                'title' => __('Admission Fee'), 'total' => $data['admission_fee'], 'due' => $data['admission_fee'], 'status' => 'unpaid', 'due_date' => now()->addDays(7)->toDateString(),
            ]);
            $ft = \App\Models\FeeType::where('frequency', 'one_time')->first();
            $inv->items()->create(['fee_type_id' => $ft?->id, 'title' => __('Admission Fee'), 'amount' => $data['admission_fee']]);
        }
        if (! empty($data['online_id'])) {
            OnlineAdmission::whereKey($data['online_id'])->update(['status' => 'approved', 'student_id' => $student->id]);
        }
        return $student;
    }

    public function guardians(Request $request)
    {
        return app(ResourceController::class)->lookup($request, 'guardians');
    }

    // ------------------------------------------------------------- Excel / CSV import
    public const IMPORT_COLUMNS = ['name', 'name_bn', 'class', 'section', 'group', 'roll', 'gender', 'dob', 'phone', 'email', 'blood_group', 'religion', 'birth_reg_no', 'monthly_fee', 'father_name', 'father_phone', 'mother_name', 'mother_phone', 'present_address'];

    public function import()
    {
        return view('admin.admission.import', $this->formData());
    }

    public function template()
    {
        return Xlsx::download('student-import-template.xlsx', self::IMPORT_COLUMNS, [
            ['Rahim Uddin', 'রহিম উদ্দিন', 'Six', 'A', '', '1', 'male', '2014-05-10', '01711000000', '', 'B+', 'islam', '20141234567890123', '800', 'Karim Uddin', '01811000000', 'Rahima Begum', '', 'Dhaka'],
        ]);
    }

    public function importStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
            'academic_session_id' => ['required', $this->exists('academic_sessions')],
            'branch_id' => ['nullable', $this->exists('branches')],
        ]);
        $file = $request->file('file');
        $rows = Xlsx::read($file->getRealPath(), $file->getClientOriginalExtension());
        $classes = SchoolClass::all();
        $sections = Section::all();
        $groups = \App\Models\StudyGroup::all();
        $ok = 0;
        $errors = [];
        foreach ($rows as $i => $r) {
            $line = $i + 2;
            $class = $classes->first(fn ($c) => strcasecmp($c->name, $r['class'] ?? '') === 0 || $c->name_bn === ($r['class'] ?? '') || (string) $c->numeric_name === ($r['class'] ?? ''));
            if (empty($r['name']) || ! $class) {
                $errors[] = __('Row :n: name or class is missing/invalid.', ['n' => $line]);
                continue;
            }
            $section = $sections->first(fn ($s) => $s->school_class_id === $class->id && strcasecmp($s->name, $r['section'] ?? '') === 0);
            $group = $groups->first(fn ($g) => strcasecmp($g->name, $r['group'] ?? '') === 0 || $g->name_bn === ($r['group'] ?? ''));
            $dob = $r['dob'] ?? null;
            if (is_numeric($dob) && $dob > 20000) {
                $dob = \Carbon\Carbon::create(1899, 12, 30)->addDays((int) $dob)->toDateString();
            }
            try {
                DB::transaction(function () use ($r, $class, $section, $group, $dob, $request) {
                    $phone = fn ($v) => preg_match('/^0?1[3-9]\d{8}$/', (string) $v) ? (strlen($v) === 10 ? '0'.$v : $v) : null;
                    $guardian = Guardian::create([
                        'father_name' => $r['father_name'] ?? null, 'father_phone' => $phone($r['father_phone'] ?? ''),
                        'mother_name' => $r['mother_name'] ?? null, 'mother_phone' => $phone($r['mother_phone'] ?? ''),
                        'address' => $r['present_address'] ?? null, 'login_active' => true,
                    ]);
                    UserAccounts::syncGuardian($guardian);
                    $student = Student::create([
                        'sid' => static::nextSid(), 'guardian_id' => $guardian->id, 'name' => $r['name'], 'name_bn' => $r['name_bn'] ?? null,
                        'phone' => $phone($r['phone'] ?? ''), 'email' => filter_var($r['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
                        'dob' => $dob ?: null, 'gender' => in_array(strtolower($r['gender'] ?? ''), ['male', 'female', 'other']) ? strtolower($r['gender']) : null,
                        'blood_group' => in_array(strtoupper($r['blood_group'] ?? ''), ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']) ? strtoupper($r['blood_group']) : null,
                        'religion' => in_array(strtolower($r['religion'] ?? ''), ['islam', 'hinduism', 'buddhism', 'christianity', 'other']) ? strtolower($r['religion']) : null,
                        'birth_reg_no' => $r['birth_reg_no'] ?? null, 'monthly_fee' => (float) ($r['monthly_fee'] ?? 0),
                        'present_address' => $r['present_address'] ?? null, 'admission_date' => now()->toDateString(), 'status' => 'active',
                    ]);
                    UserAccounts::syncStudent($student);
                    $en = Enrollment::create([
                        'student_id' => $student->id, 'branch_id' => $request->branch_id, 'academic_session_id' => $request->academic_session_id,
                        'school_class_id' => $class->id, 'section_id' => $section?->id, 'study_group_id' => $group?->id, 'roll' => $r['roll'] ?? null,
                        'enrollment_status' => 'regular', 'is_primary' => true, 'fee_start_month' => now()->format('Y-m'),
                    ]);
                    foreach (ClassSubject::where('school_class_id', $class->id)->where('subject_type', 'compulsory')->where(fn ($q) => $q->whereNull('study_group_id')->orWhere('study_group_id', $group?->id))->get() as $cs) {
                        EnrollmentSubject::create(['enrollment_id' => $en->id, 'subject_id' => $cs->subject_id, 'subject_type' => 'compulsory']);
                    }
                });
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = __('Row :n: :e', ['n' => $line, 'e' => $e->getMessage()]);
            }
        }
        return back()->with('success', __(':n students imported.', ['n' => $ok]))->with('import_errors', $errors);
    }

    // ------------------------------------------------------------- Online admission
    public function online(Request $request)
    {
        $rows = OnlineAdmission::with('schoolClass')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')->orWhere('application_no', $request->q)))
            ->orderByDesc('id')->paginate(25)->withQueryString();
        return view('admin.admission.online', compact('rows'));
    }

    public function onlineShow($id)
    {
        $app = OnlineAdmission::with('schoolClass', 'studyGroup', 'academicSession', 'branch')->findOrFail($id);
        return view('admin.admission.online-show', compact('app'));
    }

    public function approve($id)
    {
        $app = OnlineAdmission::findOrFail($id);
        return redirect(t_url('admission/create?online='.$app->id));
    }

    public function reject(Request $request, $id)
    {
        OnlineAdmission::findOrFail($id)->update(['status' => 'rejected', 'note' => $request->input('note')]);
        return back()->with('success', __('Application rejected.'));
    }
}
