<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\UserAccounts;
use App\Support\StudentQuery;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        return $this->list($request, 'active');
    }

    public function deactive(Request $request)
    {
        return $this->list($request, 'inactive');
    }

    protected function list(Request $request, string $status)
    {
        $q = StudentQuery::sorted(StudentQuery::make($request)->where('students.status', $status))->with('guardian');
        $maps = [
            'classes' => options('school_classes'), 'sections' => options('sections'), 'branches' => options('branches'), 'groups' => options('study_groups'),
        ];
        if ($request->filled('export')) {
            $rows = $q->limit(10000)->get();
            $data = $rows->map(fn ($s) => [$s->sid, $s->name, $s->name_bn, $maps['classes'][$s->school_class_id] ?? '', $maps['sections'][$s->section_id] ?? '', $s->roll,
                $maps['groups'][$s->study_group_id] ?? '', $s->phone, $s->guardian?->displayName(), $s->guardian?->primaryPhone(), __(ucfirst((string) $s->gender)), $s->blood_group, $s->dob, (float) $s->monthly_fee])->all();
            $head = [__('Student ID'), __('Name'), __('Name (Bangla)'), __('Class'), __('Section'), __('Roll'), __('Group'), __('Mobile'), __('Guardian'), __('Guardian Phone'), __('Gender'), __('Blood Group'), __('Date of Birth'), __('Monthly Fee')];
            if ($request->input('export') === 'excel') {
                return Xlsx::download('students-'.date('Ymd').'.xlsx', $head, $data);
            }
            return view('admin.students.print', compact('head', 'data'));
        }
        $students = $q->paginate((int) $request->input('per_page', 25))->withQueryString();
        $opt = StudentQuery::filterOptions();
        return view('admin.students.index', compact('students', 'opt', 'maps', 'status'));
    }

    public function show($id)
    {
        $student = Student::with(['guardian', 'enrollments.schoolClass', 'enrollments.section', 'enrollments.academicSession', 'enrollments.studyGroup', 'enrollments.branch', 'enrollments.subjects'])->findOrFail($id);
        $att = StudentAttendance::where('student_id', $id)->whereYear('date', now()->year)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $invoices = FeeInvoice::where('student_id', $id)->orderByDesc('id')->limit(24)->get();
        $payments = FeePayment::where('student_id', $id)->orderByDesc('id')->limit(24)->get();
        $results = \App\Models\ExamResult::with('exam')->where('student_id', $id)->orderByDesc('id')->get();
        $subjects = options('subjects');
        return view('admin.students.show', compact('student', 'att', 'invoices', 'payments', 'results', 'subjects'));
    }

    public function toggleStatus(Request $request, $id)
    {
        $s = Student::findOrFail($id);
        $active = $s->status !== 'active';
        $s->update(['status' => $active ? 'active' : 'inactive', 'deactivated_at' => $active ? null : now()->toDateString(), 'deactivate_reason' => $active ? null : $request->input('reason')]);
        if ($s->user_id) {
            \App\Models\User::whereKey($s->user_id)->update(['is_active' => $active]);
        }
        return back()->with('success', $active ? __('Student activated.') : __('Student deactivated.'));
    }

    public function destroy($id)
    {
        $s = Student::findOrFail($id);
        if (FeePayment::where('student_id', $id)->exists()) {
            return back()->with('error', __('This student has fee payments. Deactivate the student instead of deleting.'));
        }
        DB::transaction(function () use ($s) {
            $eids = Enrollment::where('student_id', $s->id)->pluck('id');
            \App\Models\EnrollmentSubject::whereIn('enrollment_id', $eids)->delete();
            Enrollment::where('student_id', $s->id)->delete();
            foreach (FeeInvoice::where('student_id', $s->id)->get() as $inv) {
                $inv->items()->delete();
                $inv->delete();
            }
            foreach (['student_attendances', 'marks', 'exam_results', 'homework_evaluations', 'transport_assigns', 'hostel_allocations'] as $t) {
                \App\Models\Record::for($t)->where('student_id', $s->id)->delete();
            }
            UserAccounts::remove($s->user_id);
            $s->delete();
        });
        activity('Deleted student', $s->sid);
        return redirect(t_url('students'))->with('success', __('Deleted successfully.'));
    }

    public function multiClass(Request $request)
    {
        $rows = Enrollment::with('student', 'schoolClass', 'section', 'academicSession', 'studyGroup')->where('is_primary', false)
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->school_class_id))
            ->orderByDesc('id')->paginate(25)->withQueryString();
        $opt = StudentQuery::filterOptions();
        return view('admin.students.multi-class', compact('rows', 'opt'));
    }

    public function multiClassStore(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', \Illuminate\Validation\Rule::exists('students', 'id')->where('institute_id', tid())],
            'academic_session_id' => ['required', \Illuminate\Validation\Rule::exists('academic_sessions', 'id')->where('institute_id', tid())],
            'school_class_id' => ['required', \Illuminate\Validation\Rule::exists('school_classes', 'id')->where('institute_id', tid())],
            'section_id' => ['nullable', \Illuminate\Validation\Rule::exists('sections', 'id')->where('institute_id', tid())],
            'study_group_id' => ['nullable', \Illuminate\Validation\Rule::exists('study_groups', 'id')->where('institute_id', tid())],
            'branch_id' => ['nullable', \Illuminate\Validation\Rule::exists('branches', 'id')->where('institute_id', tid())],
            'roll' => 'nullable|string|max:20',
        ]);
        $dup = Enrollment::where('student_id', $data['student_id'])->where('academic_session_id', $data['academic_session_id'])->where('school_class_id', $data['school_class_id'])->exists();
        if ($dup) {
            return back()->with('error', __('This student is already enrolled in this class for the session.'));
        }
        Enrollment::create($data + ['is_primary' => false, 'enrollment_status' => 'regular']);
        return back()->with('success', __('Student added to another class.'));
    }

    public function multiClassDestroy($id)
    {
        Enrollment::where('is_primary', false)->findOrFail($id)->delete();
        return back()->with('success', __('Deleted successfully.'));
    }
}
