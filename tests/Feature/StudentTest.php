'''<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\Tenant;

class StudentTest extends TestCase
{
    protected $user;
    protected $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test School',
            'slug' => 'test-school',
            'email' => 'test@school.com',
        ]);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_can_list_students()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/students');

        $response->assertStatus(200);
    }

    public function test_can_create_student()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/students', [
                'admission_number' => 'ADM-001',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'class' => 'Form 1',
                'admission_date' => now()->toDateString(),
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('students', [
            'admission_number' => 'ADM-001',
            'first_name' => 'John',
        ]);
    }

    public function test_can_view_student()
    {
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'admission_number' => 'ADM-002',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'class' => 'Form 2',
            'admission_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/students/{$student->id}");

        $response->assertStatus(200);
    }

    public function test_can_update_student()
    {
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'admission_number' => 'ADM-003',
            'first_name' => 'Bob',
            'last_name' => 'Smith',
            'class' => 'Form 3',
            'admission_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/students/{$student->id}", [
                'first_name' => 'Robert',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name' => 'Robert',
        ]);
    }

    public function test_can_delete_student()
    {
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'admission_number' => 'ADM-004',
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'class' => 'Form 4',
            'admission_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/students/{$student->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }
}
'''
