<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Assignment;
use App\Models\Rubric;
use App\Models\RubricCriterion;
use App\Models\RubricLevel;
use App\Models\Topic;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Seeder;

class DemoAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::all();
        
        foreach ($courses as $course) {
            // Create a Topic for Questions
            $topic = Topic::create([
                'course_id' => $course->id,
                'title' => 'Core Concepts for ' . $course->name,
                'curriculum_text' => 'Fundamental knowledge required for this course.',
            ]);
            
            // Create a standard short answer Question
            $question = Question::create([
                'topic_id' => $topic->id,
                'created_by' => $course->teacher_id,
                'type' => 'short_answer',
                'prompt' => 'In your own words, describe the primary focus of this course and its real-world applications.',
                'status' => 'approved',
                'points' => 10,
                'source' => 'manual',
            ]);
            
            // 4 Assignments per course, spaced out
            for ($i = 0; $i < 4; $i++) {
                $status = 'published';
                $isPast = $i === 0; // Assignment 1 is in the past
                
                $assignment = Assignment::create([
                    'course_id' => $course->id,
                    'teacher_id' => $course->teacher_id,
                    'title' => $course->name . ' — Assignment ' . ($i + 1),
                    'description' => 'This is a core assignment covering recent modules. Please ensure your answers are detailed.',
                    'status' => $status,
                    'due_at' => $isPast ? now()->subWeeks(1) : now()->addWeeks($i)->addDays(3),
                    'ai_grading_mode' => $i % 2 === 0 ? 'auto_release' : 'review_required',
                    'allow_late' => true,
                    'grace_period_minutes' => 60,
                    'late_penalty_type' => 'percentage',
                    'late_penalty_value' => 10,
                    'penalty_period_minutes' => 1440,
                    'max_attempts' => 3,
                ]);
                
                $assignment->questions()->attach($question->id, ['order' => 1]);
                
                // Add a Rubric for the first two assignments
                if ($i < 2) {
                    $rubric = Rubric::create([
                        'course_id' => $course->id,
                        'assignment_id' => $assignment->id,
                        'name' => 'Standard Grading Rubric',
                        'description' => 'Used to evaluate completeness and accuracy.',
                    ]);
                    
                    $criterion = RubricCriterion::create([
                        'rubric_id' => $rubric->id,
                        'name' => 'Clarity and Accuracy',
                        'description' => 'How well did the student explain the concepts?',
                        'weight' => 100,
                        'position' => 1,
                    ]);
                    
                    RubricLevel::create(['criterion_id' => $criterion->id, 'name' => 'Excellent', 'description' => 'Clear and accurate', 'points' => 10, 'position' => 1]);
                    RubricLevel::create(['criterion_id' => $criterion->id, 'name' => 'Good', 'description' => 'Mostly correct', 'points' => 7, 'position' => 2]);
                    RubricLevel::create(['criterion_id' => $criterion->id, 'name' => 'Needs Improvement', 'description' => 'Vague or incorrect', 'points' => 4, 'position' => 3]);
                    
                    $assignment->update(['rubric_id' => $rubric->id]);
                }
            }
            
            // Seed one Quiz per course
            $quiz = Quiz::create([
                'course_id' => $course->id,
                'teacher_id' => $course->teacher_id,
                'title' => 'Midterm Assessment Quiz',
                'description' => 'A timed quiz to test your knowledge of the first half of the course.',
                'duration_minutes' => 60,
                'available_from' => now()->subDays(2),
                'available_until' => now()->addDays(5),
                'max_attempts' => 2,
                'passing_grade_percent' => 70,
                'status' => 'published',
                'ai_grading_mode' => 'auto_release',
            ]);
            
            $quiz->questions()->attach($question->id, ['order' => 1, 'points_override' => 10]);
        }
    }
}
