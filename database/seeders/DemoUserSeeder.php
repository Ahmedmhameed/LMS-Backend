<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');
        
        // Admin
        $admin = User::create([
            'name' => 'Sarah Morgan',
            'email' => 'admin@lms.test',
            'password' => $password,
            'email_verified_at' => now(),
            'last_activity' => now()->subMinutes(5)->timestamp,
        ]);
        $admin->assignRole('admin');
        UserProfile::create(['user_id' => $admin->id, 'bio' => 'System Administrator for LMS.']);
        
        // Teachers
        $teachers = [
            ['name' => 'Dr. James Wilson', 'email' => 'james.wilson@lms.test', 'bio' => 'Professor of Computer Science with 15 years of industry experience.'],
            ['name' => 'Emily Carter', 'email' => 'emily.carter@lms.test', 'bio' => 'Senior Lecturer specializing in Artificial Intelligence and Database Architecture.'],
            ['name' => 'Michael Anderson', 'email' => 'michael.anderson@lms.test', 'bio' => 'Instructor for discrete mathematics and theoretical computer science.']
        ];
        
        foreach ($teachers as $t) {
            $user = User::create([
                'name' => $t['name'],
                'email' => $t['email'],
                'password' => $password,
                'email_verified_at' => now(),
                'last_activity' => now()->subDays(rand(0, 2))->timestamp,
            ]);
            $user->assignRole('teacher');
            UserProfile::create(['user_id' => $user->id, 'bio' => $t['bio']]);
        }
        
        // Students (15 total)
        $studentNames = [
            'Daniel Brooks', 'Olivia Bennett', 'Noah Williams', 'Emma Richardson',
            'Liam Cooper', 'Sophia Mitchell', 'Ethan Parker', 'Mia Thompson',
            'Lucas Turner', 'Amelia Collins', 'Mason Hughes', 'Harper Wright',
            'Logan Foster', 'Evelyn Murphy', 'Alexander Reed'
        ];
        
        foreach ($studentNames as $name) {
            $email = strtolower(str_replace(' ', '.', $name)) . '@lms.test';
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
                'last_activity' => now()->subDays(rand(0, 14))->timestamp,
            ]);
            $user->assignRole('student');
            UserProfile::create(['user_id' => $user->id, 'bio' => 'Undergraduate student.']);
        }
    }
}
