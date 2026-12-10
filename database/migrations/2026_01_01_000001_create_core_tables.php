<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('price', 12, 2)->default(0);
            $t->unsignedInteger('duration_days')->default(30);
            $t->unsignedInteger('max_students')->default(0);
            $t->unsignedInteger('max_branches')->default(1);
            $t->unsignedInteger('sms_bonus')->default(0);
            $t->text('features')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('institutes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('short_name')->nullable();
            $t->string('slug')->unique();
            $t->string('eiin')->nullable();
            $t->string('reg_no')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('alt_phone')->nullable();
            $t->string('website')->nullable();
            $t->text('address')->nullable();
            $t->string('post_office')->nullable();
            $t->string('postal_code')->nullable();
            $t->string('logo')->nullable();
            $t->text('receipt_footer')->nullable();
            $t->foreignId('plan_id')->nullable()->index();
            $t->date('trial_ends_at')->nullable();
            $t->date('subscription_ends_at')->nullable();
            $t->string('status', 20)->default('active');
            $t->integer('sms_balance')->default(0);
            $t->longText('settings')->nullable();
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->nullable()->index();
            $t->string('name');
            $t->string('login_id');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('password');
            $t->string('role', 30)->index();
            $t->boolean('is_active')->default(true);
            $t->string('avatar')->nullable();
            $t->string('locale', 5)->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->unique(['institute_id', 'login_id']);
            $t->index(['institute_id', 'phone']);
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration');
        });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('job_batches', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->integer('total_jobs');
            $t->integer('pending_jobs');
            $t->integer('failed_jobs');
            $t->longText('failed_job_ids');
            $t->mediumText('options')->nullable();
            $t->integer('cancelled_at')->nullable();
            $t->integer('created_at');
            $t->integer('finished_at')->nullable();
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });

        Schema::create('platform_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->index();
            $t->foreignId('plan_id')->index();
            $t->decimal('amount', 12, 2)->default(0);
            $t->date('starts_at');
            $t->date('ends_at');
            $t->string('payment_method')->nullable();
            $t->string('payment_ref')->nullable();
            $t->string('status', 20)->default('pending');
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('sms_packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('credits');
            $t->decimal('price', 12, 2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('sms_recharges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->index();
            $t->foreignId('sms_package_id')->nullable();
            $t->unsignedInteger('credits');
            $t->decimal('amount', 12, 2);
            $t->string('payment_method')->nullable();
            $t->string('payment_ref')->nullable();
            $t->string('status', 20)->default('pending');
            $t->timestamp('approved_at')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->index();
            $t->string('role', 30);
            $t->longText('permissions')->nullable();
            $t->timestamps();
            $t->unique(['institute_id', 'role']);
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->index();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institute_id')->nullable()->index();
            $t->foreignId('user_id')->nullable();
            $t->string('action');
            $t->string('subject')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'branches', 'role_permissions', 'sms_recharges', 'sms_packages', 'subscriptions', 'platform_settings', 'failed_jobs', 'job_batches', 'jobs', 'cache_locks', 'cache', 'sessions', 'users', 'institutes', 'plans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
