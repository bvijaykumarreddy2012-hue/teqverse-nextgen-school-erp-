<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2026 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\\Feature;

use App\\Models\\School;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class ImpersonationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_can_impersonate_teacher_in_the_same_school(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $teacher = User::factory()->teacher()->for($school)->create();

        $this->actingAs($admin)
            ->get('/teacher/'.$teacher->id.'/impersonate')
            ->assertRedirect('/teacher/dashboard');
    }

    public function test_school_admin_cannot_impersonate_teacher_from_another_school(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();

        $otherSchool = School::factory()->create();
        $foreignTeacher = User::factory()->teacher()->for($otherSchool)->create();

        $this->actingAs($admin)
            ->get('/teacher/'.$foreignTeacher->id.'/impersonate')
            ->assertNotFound();
    }

    public function test_school_admin_cannot_impersonate_a_user_with_the_wrong_role(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $student = User::factory()->student()->for($school)->create();

        $this->actingAs($admin)
            ->get('/teacher/'.$student->id.'/impersonate')
            ->assertNotFound();
    }

    public function test_school_admin_cannot_impersonate_themselves(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();

        $this->actingAs($admin)
            ->get('/teacher/'.$admin->id.'/impersonate')
            ->assertForbidden();
    }

    public function test_site_admin_can_impersonate_a_school_admin(): void
    {
        $siteAdmin = User::factory()->siteAdmin()->create();
        $school = School::factory()->create();
        $schoolAdmin = User::factory()->schoolAdmin()->for($school)->create();

        $controller = new \\App\\Http\\Controllers\\Auth\\ImpersonateController();
        $this->actingAs($siteAdmin);

        $response = $controller->schoolAdminimpersonate($schoolAdmin->id);

        $this->assertTrue($response->isRedirect('/admin/dashboard'));
    }
}
