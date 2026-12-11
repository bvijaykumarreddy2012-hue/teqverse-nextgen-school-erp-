<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2026 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\School;
use App\Models\StudentParentLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentTenantBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_cannot_access_a_child_user_from_another_school_even_if_a_bad_link_exists(): void
    {
        $parentSchool = School::factory()->create();
        $otherSchool = School::factory()->create();

        $parent = User::factory()->parent()->for($parentSchool)->create();
        $foreignStudent = User::factory()->student()->for($otherSchool)->create();

        // Simulate a corrupt/legacy relationship row: its school_id says
        // the parent's school, but the linked student belongs to another.
        StudentParentLink::create([
            'school_id' => $parentSchool->id,
            'parent_id' => $parent->id,
            'student_id' => $foreignStudent->id,
            'status' => 'active',
        ]);

        Sanctum::actingAs($parent);

        $this->getJson('/api/v2/my-children/'.$foreignStudent->id.'/details')
            ->assertForbidden();
    }

    public function test_non_parent_cannot_use_parent_child_api_even_if_a_link_exists(): void
    {
        $school = School::factory()->create();
        $teacher = User::factory()->teacher()->for($school)->create();
        $student = User::factory()->student()->for($school)->create();

        StudentParentLink::create([
            'school_id' => $school->id,
            'parent_id' => $teacher->id,
            'student_id' => $student->id,
            'status' => 'active',
        ]);

        Sanctum::actingAs($teacher);

        $this->getJson('/api/v2/my-children/'.$student->id.'/details')
            ->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_use_parent_child_api(): void
    {
        $this->getJson('/api/v2/my-children/123/details')
            ->assertUnauthorized();
    }
}
