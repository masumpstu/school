<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use App\Models\Employee;
use App\Models\ExamResult;
use App\Models\IssuedCertificate;
use App\Models\Student;
use App\Support\StudentQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function index()
    {
        $templates = CertificateTemplate::orderBy('type')->orderBy('id')->get();
        $opt = StudentQuery::filterOptions();
        $issued = IssuedCertificate::orderByDesc('id')->limit(15)->get();
        return view('admin.certificates.index', compact('templates', 'opt', 'issued'));
    }

    public function print(Request $request)
    {
        $data = $request->validate([
            'certificate_template_id' => ['required', \Illuminate\Validation\Rule::exists('certificate_templates', 'id')->where('institute_id', tid())],
            'student_ids' => 'nullable|array', 'employee_ids' => 'nullable|array', 'date' => 'nullable|date',
        ]);
        $t = CertificateTemplate::findOrFail($data['certificate_template_id']);
        $date = $data['date'] ?? now()->toDateString();
        $people = collect();
        if ($t->type === 'employee') {
            $people = Employee::with('designation')->whereIn('id', array_filter($data['employee_ids'] ?? []))->get();
        } else {
            $ids = array_filter($data['student_ids'] ?? []);
            if (! $ids && $request->filled('school_class_id')) {
                $ids = StudentQuery::make($request)->where('students.status', 'active')->pluck('students.id')->all();
            }
            $people = Student::with('guardian', 'enrollment.schoolClass', 'enrollment.section', 'enrollment.academicSession')->whereIn('id', $ids)->get();
        }
        if ($people->isEmpty()) {
            return back()->with('error', __('Select at least one person.'));
        }
        $certs = [];
        foreach ($people as $p) {
            $issued = IssuedCertificate::create([
                'certificate_template_id' => $t->id, 'holder_type' => $t->type, 'holder_id' => $p->id,
                'serial' => next_number('issued_certificates', 'serial', 'CERT-'.date('Y').'-', 4), 'code' => Str::lower(Str::random(12)), 'issued_at' => $date,
            ]);
            $certs[] = ['person' => $p, 'issued' => $issued, 'body' => static::fill($t, $p, $date)];
        }
        return view('admin.certificates.print', compact('t', 'certs'));
    }

    public static function fill(CertificateTemplate $t, $p, string $date): string
    {
        $inst = tenant();
        if ($t->type === 'employee') {
            $vars = ['name' => $p->name, 'name_bn' => $p->name_bn, 'emp_id' => $p->emp_id, 'designation' => $p->designation?->name,
                'joining_date' => fmt_date($p->joining_date, 'd F Y'), 'dob' => fmt_date($p->dob, 'd F Y')];
        } else {
            $e = $p->enrollment;
            $gpa = ExamResult::where('student_id', $p->id)->latest('id')->value('gpa');
            $vars = ['name' => $p->name, 'name_bn' => $p->name_bn, 'father_name' => $p->guardian?->father_name, 'mother_name' => $p->guardian?->mother_name,
                'class' => $e?->schoolClass?->name, 'section' => $e?->section?->name, 'roll' => $e?->roll, 'sid' => $p->sid,
                'session' => $e?->academicSession?->name, 'dob' => fmt_date($p->dob, 'd F Y'), 'gpa' => $gpa !== null ? number_format($gpa, 2) : ''];
        }
        $vars += ['institute' => $inst->name, 'date' => fmt_date($date, 'd F Y')];
        $body = e($t->body);
        foreach ($vars as $k => $v) {
            $body = str_replace('{'.$k.'}', '<b>'.e((string) $v).'</b>', $body);
        }
        return nl2br($body);
    }
}
