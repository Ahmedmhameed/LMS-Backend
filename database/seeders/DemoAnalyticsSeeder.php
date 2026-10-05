<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoAnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::with('students')->get();
        
        foreach ($courses as $course) {
            foreach ($course->students->take(3) as $index => $student) {
                // Add some extra notifications to fulfill the requirements
                DB::table('notifications')->insert([
                    'id' => Str::uuid(),
                    'type' => 'App\Notifications\AssignmentGraded',
                    'notifiable_type' => 'App\Models\User',
                    'notifiable_id' => $student->id,
                    'data' => json_encode(['message' => 'Your assignment for ' . $course->name . ' has been graded.']),
                    'read_at' => $index % 2 === 0 ? now()->subHours(5) : null,
                    'created_at' => now()->subDays(1),
                    'updated_at' => now()->subDays(1),
                ]);
            }
        }
    }
}
