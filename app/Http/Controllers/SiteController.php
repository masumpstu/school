<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Event;
use App\Models\ExamResult;
use App\Models\Notice;
use App\Models\OnlineAdmission;
use App\Models\Student;
use App\Models\WebCard;
use App\Models\WebGallery;
use App\Models\WebPage;
use App\Models\WebSlider;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Public website of each institute: /school/{slug} */
class SiteController extends Controller
{
    protected function shared(): array
    {
        $menuPages = WebPage::where('is_published', true)->where('show_in_menu', true)->orderBy('sort_order')->get()->groupBy('category');
        return ['menuPages' => $menuPages, 'w' => tsetting('website', [])];
    }

    public function home()
    {
        $data = $this->shared();
        $data['sliders'] = WebSlider::where('is_active', true)->orderBy('sort_order')->get();
        $data['cards'] = WebCard::orderBy('sort_order')->get();
        $data['notices'] = Notice::where('is_published', true)->whereIn('audience', ['all', 'parents', 'students'])->orderByDesc('date')->limit(6)->get();
        $data['events'] = Event::where('is_published', true)->orderByDesc('start_date')->limit(4)->get();
        $data['teachers'] = Employee::with('designation')->where('status', 'active')->where('is_teacher', true)->where('show_on_website', true)->orderBy('id')->limit(8)->get();
        $data['gallery'] = WebGallery::orderBy('sort_order')->limit(8)->get();
        $data['academicPages'] = WebPage::where('is_published', true)->whereIn('category', ['academic', 'department'])->orderBy('sort_order')->limit(6)->get();
        $data['stats'] = [
            'students' => Student::where('status', 'active')->count(),
            'teachers' => Employee::where('status', 'active')->where('is_teacher', true)->count(),
            'staff' => Employee::where('status', 'active')->count(),
            'classes' => \App\Models\SchoolClass::count(),
        ];
        return view('site.home', $data);
    }

    public function page(string $page)
    {
        $p = WebPage::where('slug', $page)->where('is_published', true)->firstOrFail();
        return view('site.page', $this->shared() + ['page' => $p]);
    }

    public function notices()
    {
        $notices = Notice::where('is_published', true)->whereIn('audience', ['all', 'parents', 'students'])->orderByDesc('date')->paginate(15);
        return view('site.notices', $this->shared() + compact('notices'));
    }

    public function notice($id)
    {
        $notice = Notice::where('is_published', true)->findOrFail($id);
        return view('site.notice', $this->shared() + compact('notice'));
    }

    public function events()
    {
        $events = Event::with('eventType')->where('is_published', true)->orderByDesc('start_date')->paginate(12);
        return view('site.events', $this->shared() + compact('events'));
    }

    public function teachers()
    {
        $teachers = Employee::with('designation', 'department')->where('status', 'active')->where('show_on_website', true)->orderByDesc('is_teacher')->orderBy('id')->get();
        return view('site.teachers', $this->shared() + compact('teachers'));
    }

    public function gallery()
    {
        $images = WebGallery::orderBy('sort_order')->get();
        return view('site.gallery', $this->shared() + compact('images'));
    }

    public function results(Request $request)
    {
        abort_if(! (tsetting('website.show_results', true)), 404);
        $exams = \App\Models\Exam::with('schoolClass', 'academicSession')->where('is_published', true)->orderByDesc('id')->get();
        $result = null;
        $sheet = null;
        if ($request->filled(['exam', 'sid'])) {
            $exam = $exams->firstWhere('id', (int) $request->exam);
            $student = Student::where('sid', trim($request->sid))->first();
            if ($exam && $student && ($result = ExamResult::where('exam_id', $exam->id)->where('student_id', $student->id)->first())) {
                $sheet = \App\Http\Controllers\Admin\ResultController::marksheetData($exam, $student->id) + ['exam' => $exam];
            } else {
                session()->flash('error', __('No published result found for this Student ID.'));
            }
        }
        return view('site.results', $this->shared() + compact('exams', 'result', 'sheet'));
    }

    public function admission()
    {
        abort_if(! tsetting('website.show_online_admission', true), 404);
        $classes = \App\Models\SchoolClass::orderBy('sort_order')->get();
        $groups = options('study_groups');
        return view('site.admission', $this->shared() + compact('classes', 'groups'));
    }

    public function admissionStore(Request $request)
    {
        abort_if(! tsetting('website.show_online_admission', true), 404);
        if ($request->filled('website_url')) { // honeypot
            return back();
        }
        $ex = fn ($t) => Rule::exists($t, 'id')->where('institute_id', tid());
        $data = $request->validate([
            'school_class_id' => ['required', $ex('school_classes')], 'study_group_id' => ['nullable', $ex('study_groups')],
            'name' => 'required|string|max:255', 'name_bn' => 'nullable|string|max:255', 'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'email' => 'nullable|email|max:255', 'dob' => 'nullable|date|before:today', 'gender' => 'required|in:male,female,other',
            'blood_group' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-', 'religion' => 'nullable|in:islam,hinduism,buddhism,christianity,other',
            'birth_reg_no' => 'nullable|string|max:30', 'father_name' => 'required|string|max:255', 'father_phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'mother_name' => 'required|string|max:255', 'mother_phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/'], 'address' => 'required|string|max:1000',
            'previous_school' => 'nullable|string|max:255', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
        ]);
        $data['photo'] = $request->hasFile('photo') ? store_upload($request->file('photo'), 'online-admission', 'image') : null;
        $data['application_no'] = 'APP-'.date('y').strtoupper(\Illuminate\Support\Str::random(6));
        $data['academic_session_id'] = current_session()?->id;
        $data['branch_id'] = \App\Models\Branch::value('id');
        $data['status'] = 'pending';
        $app = OnlineAdmission::create($data);
        return redirect(t_url('admission'))->with('success', __('Application submitted! Your application number is :no. The institute will contact you.', ['no' => $app->application_no]));
    }

    public function contact()
    {
        return view('site.contact', $this->shared());
    }
}
