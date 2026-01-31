'''<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Student;
use App\Models\FeeStructure;
use App\Models\Subject;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create subscription plans
        SubscriptionPlan::firstOrCreate([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 99.99,
            'billing_cycle' => 'monthly',
            'max_students' => 100,
            'max_users' => 5,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        SubscriptionPlan::firstOrCreate([
            'name' => 'Professional',
            'slug' => 'professional',
            'price' => 299.99,
            'billing_cycle' => 'monthly',
            'max_students' => 500,
            'max_users' => 20,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        SubscriptionPlan::firstOrCreate([
            'name' => 'Enterprise',
            'slug' => 'enterprise',
            'price' => 999.99,
            'billing_cycle' => 'monthly',
            'max_students' => null,
            'max_users' => null,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        // Create demo tenant
        $tenant = Tenant::firstOrCreate([
            'slug' => 'demo-school',
        ], [
            'name' => 'Demo School',
            'email' => 'admin@demoschool.com',
            'status' => 'active',
        ]);

        // Create admin user
        User::firstOrCreate([
            'email' => 'admin@demoschool.com',
        ], [
            'tenant_id' => $tenant->id,
            'name' => 'Admin User',
            'password' => Hash::make('password'),
            'is_admin' => true,
        ]);

        // Create sample students
        for ($i = 1; $i <= 10; $i++) {
            Student::firstOrCreate([
                'admission_number' => 'ADM-' . str_pad($i, 5, '0', STR_PAD_LEFT),
            ], [
                'tenant_id' => $tenant->id,
                'first_name' => 'Student',
                'last_name' => $i,
                'class' => 'Form ' . (($i % 4) + 1),
                'admission_date' => now()->subYear(),
                'status' => 'active',
            ]);
        }

        // Create fee structures
        FeeStructure::firstOrCreate([
            'tenant_id' => $tenant->id,
            'name' => 'Form 1 Fees 2024',
            'class' => 'Form 1',
            'term' => '1',
            'academic_year' => '2024',
        ], [
            'tuition_fee' => 50000,
            'registration_fee' => 5000,
            'activity_fee' => 2000,
            'transport_fee' => 3000,
            'total_amount' => 60000,
            'is_active' => true,
            'created_by' => User::where('tenant_id', $tenant->id)->first()->id,
        ]);

        // Create subjects
        $subjects = ['Mathematics', 'English', 'Science', 'History', 'Geography'];
        foreach ($subjects as $subject) {
            Subject::firstOrCreate([
                'tenant_id' => $tenant->id,
                'code' => strtoupper(substr($subject, 0, 3)),
                'name' => $subject,
            ], [
                'class' => 'Form 1',
                'is_active' => true,
            ]);
        }
    }
}
'''
