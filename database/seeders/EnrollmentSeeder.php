<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::role('student')->get();
        $demoStudent = User::where('email', 'student@example.com')->firstOrFail();

        Course::all()->each(function (Course $course) use ($students, $demoStudent) {
            // Enroll a realistic subset (~60%), always including the demo student
            // so the student-facing pages always have data to show.
            $subset = $students
                ->where('id', '!=', $demoStudent->id)
                ->shuffle()
                ->take((int) ceil($students->count() * 0.6))
                ->push($demoStudent)
                ->unique('id');

            $course->students()->syncWithoutDetaching($subset->pluck('id'));
        });
    }
}
