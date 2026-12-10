<?php

namespace Tests;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Perm::flush();
        \App\Models\PlatformSetting::flush();
    }

    protected function demo(): Institute
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        app(\App\Support\Tenant::class)->set(null);
        return Institute::where('slug', 'demo')->firstOrFail();
    }

    protected function user(Institute $i, string $role): User
    {
        return User::where('institute_id', $i->id)->where('role', $role)->where('is_active', true)->firstOrFail();
    }

    protected function inTenant(Institute $i): void
    {
        app(\App\Support\Tenant::class)->set($i);
    }
}
