<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_creates_student_parent_and_logins(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $this->inTenant($inst);
        $class = \App\Models\SchoolClass::first();
        $session = current_session();
        app(\App\Support\Tenant::class)->set(null);
        $res = $this->actingAs($admin)->post('/school/demo/admission/store', [
            'sid' => '20269999', 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'roll' => '99', 'enrollment_status' => 'regular',
            'name' => 'Test Student', 'name_bn' => 'টেস্ট', 'gender' => 'male', 'status' => 'active', 'parent_mode' => 'new',
            'father_name' => 'Test Father', 'father_phone' => '01555555555', 'mother_name' => 'Test Mother', 'admission_fee' => 1500,
            'photo' => UploadedFile::fake()->image('p.jpg'),
        ]);
        $this->inTenant($inst);
        $s = Student::where('sid', '20269999')->first();
        $res->assertRedirect('/school/demo/students/'.$s->id);
        $this->assertNotNull($s->user_id);
        $this->assertNotNull($s->guardian->user_id);
        $this->assertSame('parent', User::find($s->guardian->user_id)->role);
        $this->assertTrue(Enrollment::where('student_id', $s->id)->exists());
        $this->assertEquals(1500, FeeInvoice::where('student_id', $s->id)->sum('due'));
        $this->assertNotNull($s->photo);
        // sibling with existing parent
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/admission/store', [
            'sid' => '20269998', 'academic_session_id' => $session->id, 'school_class_id' => $class->id, 'enrollment_status' => 'regular',
            'name' => 'Sibling', 'status' => 'active', 'parent_mode' => 'existing', 'guardian_id' => $s->guardian_id,
        ])->assertRedirect();
        $this->inTenant($inst);
        $this->assertSame(2, Student::where('guardian_id', $s->guardian_id)->count());
    }

    public function test_fee_generate_collect_and_reverse(): void
    {
        $inst = $this->demo();
        $acc = $this->user($inst, 'accountant');
        $this->actingAs($acc)->post('/school/demo/fees/invoices/generate', ['month' => now()->addMonth()->format('Y-m'), 'fee_type_ids' => [1]])->assertSessionHas('success');
        $this->inTenant($inst);
        $inv = FeeInvoice::where('month', now()->addMonth()->format('Y-m'))->first();
        $this->assertNotNull($inv);
        $before = Transaction::where('type', 'deposit')->sum('amount');
        app(\App\Support\Tenant::class)->set(null);
        $res = $this->actingAs($acc)->post('/school/demo/fees/collect', [
            'student_id' => $inv->student_id, 'pay' => [$inv->id => $inv->due], 'discount' => 50, 'fine' => 20, 'method' => 'cash', 'paid_at' => now()->toDateString(),
        ]);
        $this->inTenant($inst);
        $payment = FeePayment::latest('id')->first();
        $res->assertRedirect('/school/demo/fees/receipt/'.$payment->id);
        $inv->refresh();
        $this->assertSame('paid', $inv->status);
        $this->assertEquals(0, (float) $inv->due);
        $this->assertEquals((float) $inv->total - 50 + 20, (float) $payment->amount);
        $this->assertEqualsWithDelta($before + $payment->amount, Transaction::where('type', 'deposit')->sum('amount'), 0.01);
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($acc)->get('/school/demo/fees/receipt/'.$payment->id)->assertOk()->assertSee($payment->receipt_no);
        $this->actingAs($acc)->delete('/school/demo/fees/payments/'.$payment->id)->assertRedirect();
        $this->inTenant($inst);
        $this->assertEquals((float) $inv->total, (float) $inv->fresh()->due);
        $this->assertFalse(Transaction::where('source_type', 'fee_payment')->where('source_id', $payment->id)->exists());
    }

    public function test_attendance_with_absent_sms_and_device_push(): void
    {
        $inst = $this->demo();
        $teacher = $this->user($inst, 'teacher');
        $this->inTenant($inst);
        $students = \App\Support\StudentQuery::make(new \Illuminate\Http\Request(['school_class_id' => 1]))->where('students.status', 'active')->get();
        $status = $students->mapWithKeys(fn ($s, $i) => [$s->id => $i === 0 ? 'A' : 'P'])->all();
        $balance = $inst->fresh()->sms_balance;
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($teacher)->post('/school/demo/attendance/students', ['date' => now()->toDateString(), 'status' => $status, 'send_sms' => 1])->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertSame('A', \App\Models\StudentAttendance::where('student_id', $students[0]->id)->where('date', now()->toDateString())->value('status'));
        $this->assertTrue(\App\Models\MessageLog::where('purpose', 'absent')->exists());
        $this->assertLessThan($balance, $inst->fresh()->sms_balance);
        // ZKTeco ADMS push
        $device = \App\Models\Device::first();
        $s = $students[1];
        app(\App\Support\Tenant::class)->set(null);
        $this->get('/iclock/cdata?SN='.$device->serial.'&options=all')->assertOk()->assertSee('GET OPTION FROM');
        $this->call('POST', '/iclock/cdata?SN='.$device->serial.'&table=ATTLOG', [], [], [], ['CONTENT_TYPE' => 'text/plain'], (100000 + $s->id)."\t".now()->addDay()->format('Y-m-d')." 08:05:00\t0\t1\n")->assertOk();
        $this->inTenant($inst);
        $this->assertSame('P', \App\Models\StudentAttendance::where('student_id', $s->id)->where('date', now()->addDay()->toDateString())->value('status'));
        // sync users queues commands that the device fetches
        \App\Services\Zkteco::queueUsers($device, 'employees');
        app(\App\Support\Tenant::class)->set(null);
        $this->get('/iclock/getrequest?SN='.$device->serial)->assertOk()->assertSee('DATA UPDATE USERINFO');
    }

    public function test_marks_entry_and_result_generation(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $this->inTenant($inst);
        $exam = \App\Models\Exam::where('is_published', false)->first();
        $subject = \App\Models\ClassSubject::where('school_class_id', $exam->school_class_id)->where('subject_type', 'compulsory')->whereNull('study_group_id')->first()->subject_id;
        $enr = Enrollment::where('school_class_id', $exam->school_class_id)->where('is_primary', true)->get();
        $comps = \App\Services\Results::components($exam->school_class_id, $subject);
        $marks = [];
        foreach ($enr as $i => $e) {
            foreach ($comps as $c) {
                $marks[$e->student_id][$c->mark_component_id] = $i === 0 ? 0 : $c->full_marks * 0.85;
            }
        }
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/result/mark-entry', ['exam_id' => $exam->id, 'subject_id' => $subject, 'marks' => $marks, 'enrollment' => $enr->pluck('id', 'student_id')->all()])->assertSessionHas('success');
        $this->actingAs($admin)->post('/school/demo/result/generate', ['exam_id' => $exam->id, 'publish' => 1])->assertSessionHas('success');
        $this->inTenant($inst);
        $top = \App\Models\ExamResult::where('exam_id', $exam->id)->orderBy('class_position')->first();
        $this->assertEquals(5.00, (float) $top->gpa);
        $this->assertSame('A+', $top->grade);
        $this->assertSame('F', \App\Models\ExamResult::where('exam_id', $exam->id)->where('student_id', $enr[0]->student_id)->value('grade'));
        // too high marks rejected
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/result/mark-entry', ['exam_id' => $exam->id, 'subject_id' => $subject, 'marks' => [$enr[1]->student_id => [$comps[0]->mark_component_id => 999]], 'enrollment' => [$enr[1]->student_id => $enr[1]->id]])->assertSessionHas('error');
    }

    public function test_crud_engine_payroll_inventory_library(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $this->actingAs($admin)->post('/school/demo/r/employees', ['name' => 'New Teacher', 'role' => 'teacher', 'phone' => '01444444444', 'status' => 'active'])->assertRedirect('/school/demo/r/employees');
        $this->inTenant($inst);
        $e = \App\Models\Employee::where('name', 'New Teacher')->first();
        $this->assertNotNull($e->user_id);
        $this->assertTrue($e->is_teacher);
        $book = \App\Models\Book::where('available', '>', 0)->first();
        $available = $book->available;
        $student = Student::first();
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/r/book_issues', ['book_id' => $book->id, 'member_type' => 'student', 'student_id' => $student->id, 'issue_date' => now()->toDateString(), 'due_date' => now()->addDays(7)->toDateString()])->assertRedirect();
        $this->inTenant($inst);
        $this->assertSame($available - 1, (int) $book->fresh()->available);
        $issue = \App\Models\BookIssue::latest('id')->first();
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post("/school/demo/r/book_issues/{$issue->id}/action/return")->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertSame($available, (int) $book->fresh()->available);
        // inventory sale reduces stock; overselling is blocked
        $p = \App\Models\Product::first();
        $stock = (float) $p->stock;
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/inventory/sales', ['date' => now()->toDateString(), 'items' => [['product_id' => $p->id, 'qty' => 2, 'price' => 10]]])->assertRedirect('/school/demo/inventory/sales');
        $this->actingAs($admin)->post('/school/demo/inventory/sales', ['date' => now()->toDateString(), 'items' => [['product_id' => $p->id, 'qty' => 99999, 'price' => 10]]])->assertSessionHas('error');
        $this->inTenant($inst);
        $this->assertEquals($stock - 2, (float) $p->fresh()->stock);
        // salary payment posts an expense
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/payroll/payments', ['month' => now()->format('Y-m'), 'employee_ids' => [1, 2], 'method' => 'cash', 'paid_at' => now()->toDateString()])->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertSame(2, \App\Models\SalaryPayment::where('month', now()->format('Y-m'))->count());
        $this->assertSame(2, Transaction::where('source_type', 'salary_payment')->whereIn('source_id', \App\Models\SalaryPayment::where('month', now()->format('Y-m'))->pluck('id'))->count());
    }

    public function test_settings_theme_backup_restore_import(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $this->actingAs($admin)->post('/school/demo/settings/appearance', ['primary' => '#059669', 'secondary' => '#f97316', 'sidebar' => '#064e3b', 'sidebar_text' => '#d1fae5', 'page' => '#f0fdf4', 'font' => 'Noto Sans Bengali', 'font_size' => 16, 'radius' => 'lg'])->assertSessionHas('success');
        $this->actingAs($admin)->get('/school/demo/dashboard')->assertSee("--font-body:'Noto Sans Bengali'", false)->assertSee('--c-primary:5 150 105', false);
        $this->actingAs($admin)->get('/school/demo')->assertSee('--c-primary:5 150 105', false);
        // backup only students & logins, delete a student, restore (merge)
        $this->actingAs($admin)->post('/school/demo/settings/backup', ['groups' => ['students', 'logins']])->assertSessionHas('success');
        $this->inTenant($inst);
        $backup = \App\Models\Backup::first();
        $s = Student::where('status', 'active')->whereDoesntHave('payments')->first() ?? Student::first();
        $sid = $s->sid;
        \App\Models\Record::for('enrollment_subjects')->whereIn('enrollment_id', Enrollment::where('student_id', $s->id)->pluck('id'))->delete();
        Enrollment::where('student_id', $s->id)->delete();
        $s->delete();
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/settings/restore', ['backup_id' => $backup->id, 'groups' => ['students'], 'mode' => 'merge', 'confirm' => 1])->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertTrue(Student::where('sid', $sid)->exists());
        $this->assertTrue(Enrollment::where('student_id', $s->id)->exists());
        // import teachers from csv
        $csv = "name,name_bn,role,designation,department,phone\nImported Teacher,,teacher,Assistant Teacher,Science,01333333333\n";
        $file = UploadedFile::fake()->createWithContent('t.csv', $csv);
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/settings/import', ['type' => 'teachers', 'file' => $file])->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertTrue(\App\Models\Employee::where('name', 'Imported Teacher')->whereNotNull('user_id')->exists());
        // student import via xlsx template
        app(\App\Support\Tenant::class)->set(null);
        $tpl = $this->actingAs($admin)->get('/school/demo/admission/import/template');
        $tpl->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($path, file_get_contents($tpl->baseResponse->getFile()->getPathname()));
        $this->actingAs($admin)->post('/school/demo/admission/import', ['academic_session_id' => 1, 'file' => new UploadedFile($path, 'students.xlsx', null, null, true)])->assertSessionHas('success');
        $this->inTenant($inst);
        $this->assertTrue(Student::where('name', 'Rahim Uddin')->exists());
    }

    public function test_online_admission_and_sms_campaign_and_certificate(): void
    {
        $inst = $this->demo();
        $this->post('/school/demo/admission', ['school_class_id' => 1, 'name' => 'Online Kid', 'phone' => '01712121212', 'gender' => 'female', 'father_name' => 'F', 'mother_name' => 'M', 'address' => 'Dhaka'])->assertRedirect('/school/demo/admission');
        $this->inTenant($inst);
        $app = \App\Models\OnlineAdmission::where('name', 'Online Kid')->first();
        $this->assertSame('pending', $app->status);
        $admin = $this->user($inst, 'admin');
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->get('/school/demo/admission/create?online='.$app->id)->assertOk()->assertSee('Online Kid');
        $this->actingAs($admin)->post('/school/demo/sms/send', ['channel' => 'sms', 'audience' => 'guardians', 'school_class_id' => 1, 'title' => 'Test', 'message' => 'Hello {name}'])->assertRedirect();
        $this->inTenant($inst);
        $c = \App\Models\Campaign::latest('id')->first();
        $this->assertGreaterThan(0, $c->total);
        $this->assertSame($c->total, \App\Models\MessageLog::where('campaign_id', $c->id)->where('status', 'sent')->count());
        app(\App\Support\Tenant::class)->set(null);
        $res = $this->actingAs($admin)->post('/school/demo/certificates', ['certificate_template_id' => 1, 'student_ids' => [1]]);
        $res->assertOk();
        $this->inTenant($inst);
        $code = \App\Models\IssuedCertificate::first()->code;
        app(\App\Support\Tenant::class)->set(null);
        $this->get('/verify/'.$code)->assertOk()->assertSee(\App\Models\Institute::find($inst->id)->name);
    }
}
