<?php

use App\Http\Controllers as C;
use App\Http\Controllers\Admin as A;
use App\Http\Controllers\SuperAdmin as S;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- Installer
Route::prefix('install')->controller(C\InstallController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'install')->name('install.run');
});

// ---------------------------------------------------------------- SaaS landing & signup
Route::get('/', [C\HomeController::class, 'index'])->name('home');
Route::get('/signup', [C\SignupController::class, 'create'])->name('signup');
Route::post('/signup', [C\SignupController::class, 'store'])->middleware('throttle:public-forms')->name('signup.store');
Route::get('/locale/{locale}', [C\LocaleController::class, 'switch'])->name('locale');
Route::get('/verify/{code}', [C\HomeController::class, 'verify'])->name('verify');

// ---------------------------------------------------------------- ZKTeco ADMS push endpoints
Route::any('/iclock/cdata', [C\IclockController::class, 'cdata']);
Route::get('/iclock/getrequest', [C\IclockController::class, 'getrequest']);
Route::post('/iclock/devicecmd', [C\IclockController::class, 'devicecmd']);

// ---------------------------------------------------------------- Super admin
Route::prefix('superadmin')->name('sa.')->group(function () {
    Route::get('/login', [S\AuthController::class, 'show'])->name('login');
    Route::post('/login', [S\AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/logout', [S\AuthController::class, 'logout'])->name('logout');
    Route::middleware('superadmin')->group(function () {
        Route::get('/', [S\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('institutes', S\InstituteController::class)->except(['show']);
        Route::post('institutes/{institute}/toggle', [S\InstituteController::class, 'toggle'])->name('institutes.toggle');
        Route::post('institutes/{institute}/extend', [S\InstituteController::class, 'extend'])->name('institutes.extend');
        Route::get('institutes/{institute}/login', [S\InstituteController::class, 'loginAs'])->name('institutes.login');
        Route::resource('plans', S\PlanController::class)->except(['show']);
        Route::resource('sms-packages', S\SmsPackageController::class)->except(['show'])->parameters(['sms-packages' => 'smsPackage']);
        Route::get('subscriptions', [S\BillingController::class, 'subscriptions'])->name('subscriptions');
        Route::post('subscriptions/{subscription}/{status}', [S\BillingController::class, 'subscriptionStatus'])->name('subscriptions.status');
        Route::get('recharges', [S\BillingController::class, 'recharges'])->name('recharges');
        Route::post('recharges/{recharge}/{status}', [S\BillingController::class, 'rechargeStatus'])->name('recharges.status');
        Route::get('settings', [S\SettingController::class, 'edit'])->name('settings');
        Route::post('settings', [S\SettingController::class, 'update']);
        Route::post('settings/test-sms', [S\SettingController::class, 'testSms'])->name('settings.test-sms');
        Route::get('backup', [S\SettingController::class, 'backup'])->name('backup');
    });
});

// ---------------------------------------------------------------- Institute (tenant)
Route::prefix('school/{slug}')->middleware('tenant')->group(function () {
    // Public website
    Route::controller(C\SiteController::class)->name('site.')->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('/page/{page}', 'page')->name('page');
        Route::get('/notices', 'notices')->name('notices');
        Route::get('/notices/{id}', 'notice')->name('notice');
        Route::get('/events', 'events')->name('events');
        Route::get('/teachers', 'teachers')->name('teachers');
        Route::get('/gallery', 'gallery')->name('gallery');
        Route::get('/results', 'results')->name('results');
        Route::get('/admission', 'admission')->name('admission');
        Route::post('/admission', 'admissionStore')->middleware('throttle:public-forms')->name('admission.store');
        Route::get('/contact', 'contact')->name('contact');
    });

    Route::get('/login', [C\Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [C\Auth\LoginController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::post('/logout', [C\Auth\LoginController::class, 'logout'])->name('logout');

    Route::middleware('tenant.auth')->group(function () {
        Route::get('/dashboard', [A\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/subscription', [A\SettingController::class, 'subscription'])->name('subscription');
        Route::post('/subscription', [A\SettingController::class, 'renew'])->middleware('role:admin');
        Route::get('/profile', [A\SettingController::class, 'profile'])->name('profile');
        Route::post('/profile', [A\SettingController::class, 'profileUpdate']);

        // ---------- Student / Parent portal
        Route::prefix('my')->name('portal.')->middleware('role:student,parent')->controller(C\Panel\PortalController::class)->group(function () {
            Route::get('/child/{id}', 'switchChild')->name('child');
            Route::get('/profile', 'profile')->name('profile');
            Route::get('/attendance', 'attendance')->name('attendance');
            Route::get('/fees', 'fees')->name('fees');
            Route::get('/receipt/{id}', 'receipt')->name('receipt');
            Route::get('/homework', 'homework')->name('homework');
            Route::get('/routine', 'routine')->name('routine');
            Route::get('/exams', 'exams')->name('exams');
            Route::get('/results', 'results')->name('results');
            Route::get('/marksheet/{exam}', 'marksheet')->name('marksheet');
            Route::get('/admit-card/{exam}', 'admitCard')->name('admit');
            Route::get('/materials', 'materials')->name('materials');
            Route::get('/events', 'events')->name('events');
            Route::get('/live', 'live')->name('live');
        });

        // ---------- Staff panels (admin, accountant, librarian, receptionist, teacher)
        Route::middleware('role:admin,accountant,librarian,receptionist,teacher')->group(function () {
            Route::get('/lookup/{table}', [A\ResourceController::class, 'lookup'])->name('lookup');
            // Generic CRUD engine
            Route::controller(A\ResourceController::class)->prefix('r/{resource}')->name('r.')->middleware('perm:resource')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create')->middleware('perm:resource,create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->name('edit')->middleware('perm:resource,edit');
                Route::put('/{id}', 'update')->name('update');
                Route::delete('/{id}', 'destroy')->name('destroy');
                Route::post('/bulk-delete', 'bulkDestroy')->name('bulk')->middleware('perm:resource,delete');
                Route::post('/{id}/action/{action}', 'action')->name('action')->middleware('perm:resource,edit');
            });

            Route::get('/academic/routine', [A\AcademicController::class, 'routine'])->middleware('perm:routine_view');

            Route::controller(A\StudentController::class)->prefix('students')->group(function () {
                Route::get('/', 'index')->middleware('perm:students');
                Route::get('/deactive', 'deactive')->middleware('perm:students_deactive');
                Route::get('/multi-class', 'multiClass')->middleware('perm:multi_class');
                Route::post('/multi-class', 'multiClassStore')->middleware('perm:multi_class,create');
                Route::delete('/multi-class/{id}', 'multiClassDestroy')->middleware('perm:multi_class,delete');
                Route::get('/{id}', 'show')->middleware('perm:students');
                Route::post('/{id}/status', 'toggleStatus')->middleware('perm:students,edit');
                Route::delete('/{id}', 'destroy')->middleware('perm:students,delete');
            });

            Route::controller(A\AdmissionController::class)->prefix('admission')->group(function () {
                Route::get('/create', 'create')->middleware('perm:admission,create');
                Route::post('/store', 'store')->middleware('perm:admission,create');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->middleware('perm:students,edit');
                Route::put('/{id}', 'update')->whereNumber('id')->middleware('perm:students,edit');
                Route::get('/guardians', 'guardians')->middleware('perm:admission');
                Route::get('/import', 'import')->middleware('perm:student_import');
                Route::get('/import/template', 'template')->middleware('perm:student_import');
                Route::post('/import', 'importStore')->middleware('perm:student_import,create');
                Route::get('/online', 'online')->middleware('perm:online_admissions');
                Route::get('/online/{id}', 'onlineShow')->middleware('perm:online_admissions');
                Route::post('/online/{id}/approve', 'approve')->middleware('perm:online_admissions,edit');
                Route::post('/online/{id}/reject', 'reject')->middleware('perm:online_admissions,edit');
            });

            Route::controller(A\AttendanceController::class)->prefix('attendance')->group(function () {
                Route::get('/students', 'students')->middleware('perm:student_attendance');
                Route::post('/students', 'studentsStore')->middleware('perm:student_attendance,create');
                Route::get('/students/report', 'studentReport')->middleware('perm:student_attendance_report');
                Route::get('/employees', 'employees')->middleware('perm:employee_attendance');
                Route::post('/employees', 'employeesStore')->middleware('perm:employee_attendance,create');
                Route::get('/employees/report', 'employeeReport')->middleware('perm:employee_attendance_report');
                Route::get('/device-logs', 'deviceLogs')->middleware('perm:device_logs');
            });

            Route::controller(A\FeeController::class)->prefix('fees')->group(function () {
                Route::get('/invoices', 'invoices')->middleware('perm:fee_invoices');
                Route::post('/invoices/generate', 'generate')->middleware('perm:fee_invoices,create');
                Route::post('/invoices/custom', 'customInvoice')->middleware('perm:fee_invoices,create');
                Route::delete('/invoices/{id}', 'destroyInvoice')->middleware('perm:fee_invoices,delete');
                Route::get('/collect', 'collect')->middleware('perm:fee_collect');
                Route::post('/collect', 'collectStore')->middleware('perm:fee_collect,create');
                Route::get('/payments', 'payments')->middleware('perm:fee_payments');
                Route::delete('/payments/{id}', 'destroyPayment')->middleware('perm:fee_payments,delete');
                Route::get('/receipt/{id}', 'receipt')->middleware('perm:fee_payments');
                Route::get('/due-list', 'dueList')->middleware('perm:due_list');
                Route::get('/due-reminder', 'reminder')->middleware('perm:due_reminder');
                Route::post('/due-reminder', 'reminderSend')->middleware('perm:due_reminder,create');
            });

            Route::get('/accounting/transactions', [A\AccountingController::class, 'transactions'])->middleware('perm:transactions');

            Route::controller(A\HomeworkController::class)->prefix('homework')->group(function () {
                Route::get('/report', 'report')->middleware('perm:homework_report');
                Route::get('/{id}/evaluate', 'evaluate')->middleware('perm:homeworks,edit');
                Route::post('/{id}/evaluate', 'evaluateStore')->middleware('perm:homeworks,edit');
            });

            Route::get('/exam/admit-cards', [A\CardController::class, 'admit'])->middleware('perm:admit_cards');
            Route::controller(A\ResultController::class)->prefix('result')->group(function () {
                Route::get('/mark-entry', 'entry')->middleware('perm:mark_entry');
                Route::post('/mark-entry', 'entryStore')->middleware('perm:mark_entry,create');
                Route::get('/generate', 'generate')->middleware('perm:generate_position');
                Route::post('/generate', 'generateStore')->middleware('perm:generate_position,create');
                Route::get('/report', 'report')->middleware('perm:result_report');
                Route::get('/marksheet/{exam}/{student}', 'marksheet')->middleware('perm:result_report');
            });
            Route::get('/cards/id', [A\CardController::class, 'id'])->middleware('perm:id_cards');
            Route::get('/certificates', [A\CertificateController::class, 'index'])->middleware('perm:certificates');
            Route::post('/certificates', [A\CertificateController::class, 'print'])->middleware('perm:certificates,create');

            Route::controller(A\PayrollController::class)->prefix('payroll')->group(function () {
                Route::get('/templates', 'templates')->middleware('perm:salary_templates');
                Route::post('/templates', 'templateStore')->middleware('perm:salary_templates,create');
                Route::delete('/templates/{id}', 'templateDestroy')->middleware('perm:salary_templates,delete');
                Route::get('/assign', 'assign')->middleware('perm:salary_assign');
                Route::post('/assign', 'assignStore')->middleware('perm:salary_assign,edit');
                Route::get('/payments', 'payments')->middleware('perm:salary_payments');
                Route::post('/payments', 'pay')->middleware('perm:salary_payments,create');
                Route::delete('/payments/{id}', 'paymentDestroy')->middleware('perm:salary_payments,delete');
                Route::get('/slip/{id}', 'slip');
            });
            Route::controller(A\MyController::class)->prefix('my')->group(function () {
                Route::get('/applications', 'applications');
                Route::post('/leave', 'leave');
                Route::post('/advance', 'advance');
                Route::get('/salary', 'salary');
            });
            Route::controller(A\LoginControlController::class)->prefix('logins')->group(function () {
                Route::get('/parents', 'parents')->middleware('perm:parent_login');
                Route::get('/employees', 'employees')->middleware('perm:employee_login');
                Route::post('/{type}/{id}/toggle', 'toggle');
            });
            Route::get('/live/report', [A\LiveController::class, 'report'])->middleware('perm:live_report');

            Route::controller(A\InventoryController::class)->prefix('inventory')->group(function () {
                Route::get('/{type}', 'index')->whereIn('type', ['purchases', 'sales', 'issues']);
                Route::get('/{type}/create', 'create')->whereIn('type', ['purchases', 'sales', 'issues']);
                Route::post('/{type}', 'store')->whereIn('type', ['purchases', 'sales', 'issues']);
                Route::get('/{type}/{id}', 'show')->whereIn('type', ['purchases', 'sales', 'issues']);
                Route::delete('/{type}/{id}', 'destroy')->whereIn('type', ['purchases', 'sales', 'issues']);
            });

            Route::controller(A\CommController::class)->prefix('sms')->group(function () {
                Route::get('/balance', 'balance')->middleware('perm:sms_balance');
                Route::post('/balance', 'recharge')->middleware('perm:sms_balance,create');
                Route::get('/send', 'send')->middleware('perm:campaigns');
                Route::post('/send', 'sendStore')->middleware('perm:campaigns,create');
                Route::get('/report', 'report')->middleware('perm:message_logs');
                Route::get('/birthday', 'birthday')->middleware('perm:birthday_wish');
                Route::post('/birthday', 'birthdayStore')->middleware('perm:birthday_wish,edit');
            });

            Route::get('/website/settings', [A\WebsiteController::class, 'edit'])->middleware('perm:website_settings');
            Route::post('/website/settings', [A\WebsiteController::class, 'update'])->middleware('perm:website_settings,edit');

            Route::controller(A\SettingController::class)->prefix('settings')->group(function () {
                Route::get('/institute', 'institute')->middleware('perm:settings');
                Route::post('/institute', 'instituteUpdate')->middleware('perm:settings,edit');
                Route::get('/appearance', 'appearance')->middleware('perm:appearance');
                Route::post('/appearance', 'appearanceUpdate')->middleware('perm:appearance,edit');
                Route::get('/roles', 'roles')->middleware('perm:roles');
                Route::post('/roles', 'rolesUpdate')->middleware('role:admin');
                Route::get('/users', 'users')->middleware('perm:users');
                Route::post('/users/{id}/password', 'resetPassword')->middleware('perm:users,edit');
                Route::post('/users/{id}/toggle', 'toggleUser')->middleware('perm:users,edit');
                Route::post('/users', 'userStore')->middleware('role:admin');
            });
            Route::controller(A\BackupController::class)->prefix('settings')->group(function () {
                Route::get('/backup', 'index')->middleware('perm:backup');
                Route::post('/backup', 'create')->middleware('perm:backup,create');
                Route::get('/backup/{id}/download', 'download')->middleware('perm:backup');
                Route::delete('/backup/{id}', 'destroy')->middleware('perm:backup,delete');
                Route::post('/restore', 'restore')->middleware('role:admin');
                Route::get('/import', 'import')->middleware('perm:data_import');
                Route::get('/import/template/{type}', 'template')->middleware('perm:data_import');
                Route::post('/import', 'importStore')->middleware('perm:data_import,create');
            });
        });
    });
});
