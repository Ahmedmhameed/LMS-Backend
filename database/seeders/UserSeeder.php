<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Exactly one, known admin account for easy demo login.
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ])->assignRole('admin');

        // Teachers: the demo teacher first (predictable login), then the rest.
        $teachers = collect([
            User::factory()->create([
                'name' => 'Teacher User',
                'email' => 'teacher@example.com',
                'password' => bcrypt('password'),
            ]),
        ])->concat(
            User::factory()->count(max(0, DatabaseSeeder::TEACHER_COUNT - 1))->create()
        );
        $teachers->each(fn (User $user) => $user->assignRole('teacher'));

        // Students: the demo student first, then a larger set.
        $students = collect([
            User::factory()->create([
                'name' => 'Student User',
                'email' => 'student@example.com',
                'password' => bcrypt('password'),
            ]),
        ])->concat(
            User::factory()->count(max(0, DatabaseSeeder::STUDENT_COUNT - 1))->create()
        );
        $students->each(fn (User $user) => $user->assignRole('student'));
    }
}
