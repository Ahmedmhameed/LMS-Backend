<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Database\Seeder;

class DemoEnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::role('student')->get();
        
        // Target counts for each course based on the requirements
        $enrollmentCounts = [
            'Modern Web Development' => 10,
            'Database Systems & PostgreSQL' => 8,
            'Discrete Mathematics' => 12,
            'Software Engineering' => 7,
            'Introduction to Artificial Intelligence' => 9,
        ];
        
        foreach ($enrollmentCounts as $courseName => $count) {
            $course = Course::where('name', $courseName)->first();
            if (!$course) continue;
            
            $enrollees = $students->shuffle()->take($count);
            
            foreach ($enrollees as $index => $student) {
                $status = 'active';
                
                // Demonstrate different statuses based on arbitrary index
                if ($index === 0) {
                    $status = 'completed';
                } elseif ($index === 1 && $count > 8) {
                    $status = 'suspended';
                } elseif ($index === 2 && $count > 10) {
                    $status = 'pending';
                }
                
                $course->students()->attach($student->id, [
                    'status' => $status,
                    'enrolled_at' => now()->subWeeks(rand(4, 8)),
                    'completed_at' => $status === 'completed' ? now()->subDays(rand(1, 5)) : null,
                ]);
            }
        }
        
        // Blocking Scenario: Student A blocks Student B
        if ($students->count() >= 2) {
            UserBlock::create([
                'blocker_id' => $students[0]->id,
                'blocked_id' => $students[1]->id,
            ]);
        }
    }
}
