<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_mobile_and_rate_limit(): void
    {
        $this->demo();
        $this->post('/school/demo/login', ['login' => '01700000000', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/school/demo/login', ['login' => '01700000000', 'password' => '123456'])->assertRedirect('/school/demo/dashboard');
        auth()->logout();
        for ($i = 0; $i < 6; $i++) {
            $r = $this->post('/school/demo/login', ['login' => '01799999999', 'password' => 'x']);
        }
        $r->assertStatus(429);
    }

    public function test_teacher_permissions(): void
    {
        $inst = $this->demo();
        $teacher = $this->user($inst, 'teacher');
        $this->actingAs($teacher)->get('/school/demo/dashboard')->assertOk();
        $this->actingAs($teacher)->get('/school/demo/attendance/students')->assertOk();
        $this->actingAs($teacher)->get('/school/demo/r/homeworks')->assertOk();
        $this->actingAs($teacher)->get('/school/demo/result/mark-entry')->assertOk();
        $this->actingAs($teacher)->get('/school/demo/my/applications')->assertOk();
        $this->actingAs($teacher)->get('/school/demo/fees/collect')->assertForbidden();
        $this->actingAs($teacher)->get('/school/demo/settings/roles')->assertForbidden();
        $this->actingAs($teacher)->get('/school/demo/r/accounts')->assertForbidden();
        // admin can grant a permission
        $admin = $this->user($inst, 'admin');
        $this->actingAs($admin)->post('/school/demo/settings/roles', ['role' => 'teacher', 'perm' => ['accounts' => ['view']]])->assertRedirect();
        \App\Support\Perm::flush();
        $this->actingAs($teacher)->get('/school/demo/r/accounts')->assertOk();
    }

    public function test_other_staff_panels(): void
    {
        $inst = $this->demo();
        foreach (['accountant' => '/school/demo/fees/collect', 'librarian' => '/school/demo/r/books', 'receptionist' => '/school/demo/r/visitors'] as $role => $url) {
            $u = $this->user($inst, $role);
            $this->actingAs($u)->get('/school/demo/dashboard')->assertOk();
            $this->actingAs($u)->get($url)->assertOk();
            $this->actingAs($u)->get('/school/demo/settings/backup')->assertForbidden();
        }
    }

    public function test_student_and_parent_portal(): void
    {
        $inst = $this->demo();
        $student = $this->user($inst, 'student');
        foreach (['dashboard', 'my/profile', 'my/attendance', 'my/fees', 'my/homework', 'my/routine', 'my/exams', 'my/results', 'my/materials', 'my/events', 'my/live', 'profile'] as $p) {
            $this->actingAs($student)->get('/school/demo/'.$p)->assertOk();
        }
        $this->actingAs($student)->get('/school/demo/students')->assertForbidden();
        // parent with two children can switch
        $this->inTenant($inst);
        $s1 = Student::orderBy('id')->first();
        $parent = User::find($s1->guardian->user_id);
        $s2 = Student::where('guardian_id', $s1->guardian_id)->where('id', '!=', $s1->id)->first();
        $this->assertNotNull($s2);
        $this->actingAs($parent)->get('/school/demo/my/child/'.$s2->id)->assertRedirect();
        $this->actingAs($parent)->withSession(['child_id' => $s2->id])->get('/school/demo/my/profile')->assertOk()->assertSee($s2->name);
        $other = Student::where('guardian_id', '!=', $s1->guardian_id)->first();
        $this->actingAs($parent)->get('/school/demo/my/child/'.$other->id)->assertForbidden();
        $exam = \App\Models\Exam::where('is_published', true)->where('school_class_id', $s1->enrollment->school_class_id)->first();
        $this->actingAs($parent)->get('/school/demo/my/marksheet/'.$exam->id)->assertOk();
        $this->actingAs($parent)->get('/school/demo/my/admit-card/'.$exam->id)->assertOk();
    }

    public function test_tenant_isolation(): void
    {
        $demo = $this->demo();
        $this->post('/signup', [
            'institute_name' => 'Second School', 'slug' => 'second', 'phone' => '01811111111', 'admin_name' => 'Admin Two',
            'password' => 'secret12', 'password_confirmation' => 'secret12',
        ])->assertRedirect('/school/second/dashboard');
        $second = Institute::where('slug', 'second')->first();
        $admin2 = $this->user($second, 'admin');
        $this->inTenant($demo);
        $demoStudent = Student::first();
        $demoBook = \App\Models\Book::first();
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin2)->get('/school/second/students')->assertOk()->assertDontSee($demoStudent->name);
        $this->actingAs($admin2)->get('/school/second/students/'.$demoStudent->id)->assertNotFound();
        $this->actingAs($admin2)->get('/school/second/r/books/'.$demoBook->id.'/edit')->assertNotFound();
        $this->actingAs($admin2)->delete('/school/second/r/books/'.$demoBook->id)->assertNotFound();
        // cannot use another institute's panel
        $this->actingAs($admin2)->get('/school/demo/dashboard')->assertRedirect('/school/demo/login');
        // validation rejects foreign ids
        $this->actingAs($admin2)->post('/school/second/r/sections', ['school_class_id' => 1, 'name' => 'X'])->assertSessionHasErrors('school_class_id');
        $this->inTenant($second);
        $this->assertSame(0, Student::count());
        $this->assertSame(1, \App\Models\Branch::count());
    }

    public function test_login_deactivate_blocks_parent(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $this->inTenant($inst);
        $g = \App\Models\Guardian::whereNotNull('user_id')->first();
        app(\App\Support\Tenant::class)->set(null);
        $this->actingAs($admin)->post('/school/demo/logins/parents/'.$g->id.'/toggle')->assertRedirect();
        $this->assertFalse((bool) User::find($g->user_id)->is_active);
        auth()->logout();
        $this->post('/school/demo/login', ['login' => User::find($g->user_id)->login_id, 'password' => User::find($g->user_id)->login_id])->assertSessionHasErrors('login');
    }
}
