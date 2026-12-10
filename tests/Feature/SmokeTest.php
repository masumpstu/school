<?php

namespace Tests\Feature;

use App\Support\Resources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Visits every page of every panel and checks that nothing crashes. */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load(): void
    {
        $this->demo();
        foreach (['/', '/signup', '/superadmin/login', '/school/demo', '/school/demo/login', '/school/demo/notices', '/school/demo/events', '/school/demo/teachers',
            '/school/demo/gallery', '/school/demo/results', '/school/demo/admission', '/school/demo/contact', '/school/demo/page/about-us'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/school/demo/results?exam=1&sid='.date('Y').'0001')->assertOk();
        $this->get('/school/nope')->assertNotFound();
    }

    public function test_every_admin_page_loads_in_both_languages(): void
    {
        $inst = $this->demo();
        $admin = $this->user($inst, 'admin');
        $urls = [];
        foreach (Route::getRoutes() as $r) {
            $uri = $r->uri();
            if (! in_array('GET', $r->methods(), true) || ! str_starts_with($uri, 'school/{slug}/') || str_contains($uri, '{resource}')) {
                continue;
            }
            if (preg_match('/\{(?!slug)/', $uri) || str_starts_with($uri, 'school/{slug}/my/') || $uri === 'school/{slug}/login') {
                continue;
            }
            $urls[] = '/'.str_replace('{slug}', 'demo', $uri);
        }
        foreach (array_keys(Resources::all()) as $key) {
            $urls[] = "/school/demo/r/{$key}";
            $urls[] = "/school/demo/r/{$key}/create";
        }
        $this->inTenant($inst);
        $sid = \App\Models\Student::value('id');
        $exam = \App\Models\Exam::where('is_published', true)->value('id');
        $hw = \App\Models\Homework::value('id');
        $pay = \App\Models\FeePayment::value('id');
        $sal = \App\Models\SalaryPayment::value('id');
        $urls = array_merge($urls, [
            "/school/demo/students/{$sid}", "/school/demo/admission/{$sid}/edit", "/school/demo/fees/receipt/{$pay}", "/school/demo/payroll/slip/{$sal}",
            "/school/demo/homework/{$hw}/evaluate", "/school/demo/result/marksheet/{$exam}/{$sid}", "/school/demo/result/marksheet/{$exam}/all",
            "/school/demo/result/report?exam_id={$exam}", "/school/demo/result/report?exam_id={$exam}&tab=marksheet", "/school/demo/result/report?exam_id={$exam}&tab=subject&subject_id=1",
            "/school/demo/result/mark-entry?exam_id={$exam}&subject_id=1", '/school/demo/fees/collect?student_id='.$sid, '/school/demo/students?export=print',
            '/school/demo/attendance/students?school_class_id=1', '/school/demo/attendance/students/report?school_class_id=1', '/school/demo/academic/routine?school_class_id=1',
            '/school/demo/cards/id?go=1&type=student&school_class_id=1', '/school/demo/cards/id?go=1&type=employee', "/school/demo/exam/admit-cards?go=1&exam_id={$exam}",
            '/school/demo/fees/due-reminder?preview=1', '/school/demo/inventory/purchases/create', '/school/demo/inventory/sales/create', '/school/demo/inventory/issues/create',
            '/school/demo/r/books?export=print', '/school/demo/admission/online/1', '/school/demo/r/employees/1/edit', '/school/demo/r/card_templates/1/edit',
        ]);
        app(\App\Support\Tenant::class)->set(null);
        $this->withoutExceptionHandling();
        $fails = [];
        foreach (['bn', 'en'] as $loc) {
            foreach (array_unique($urls) as $url) {
                try {
                    $res = $this->actingAs($admin)->withSession(['locale' => $loc])->get($url);
                    if ($res->getStatusCode() !== 200) {
                        $fails[] = "{$url} [{$loc}] status ".$res->getStatusCode();
                    }
                } catch (\Throwable $e) {
                    $fails[] = "{$url} [{$loc}] ".get_class($e).': '.mb_substr($e->getMessage(), 0, 300);
                }
            }
        }
        $this->assertSame([], $fails, implode("\n", $fails));
        // Excel exports
        foreach (['/school/demo/students?export=excel', '/school/demo/r/books?export=excel', '/school/demo/fees/payments?export=excel', '/school/demo/fees/due-list?export=excel'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
    }

    public function test_superadmin_pages_load(): void
    {
        $this->demo();
        $sa = \App\Models\User::where('role', 'superadmin')->first();
        foreach (['/superadmin', '/superadmin/institutes', '/superadmin/institutes/create', '/superadmin/institutes/1/edit', '/superadmin/plans', '/superadmin/plans/create',
            '/superadmin/sms-packages', '/superadmin/subscriptions', '/superadmin/recharges', '/superadmin/settings'] as $url) {
            $this->actingAs($sa)->get($url)->assertOk();
        }
    }
}
