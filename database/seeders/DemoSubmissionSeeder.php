<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\Answer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSubmissionSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::with(['students', 'assignments.questions', 'assignments.rubric.criteria.levels'])->get();
        
        foreach ($courses as $course) {
            if ($course->students->isEmpty() || $course->assignments->isEmpty()) continue;
            
            // Get past assignment
            $pastAssignment = $course->assignments->firstWhere('due_at', '<', now());
            if (!$pastAssignment) continue;
            
            // Student 1: Excellent (Scenario A) + Review Required (G)
            if ($studentA = $course->students->get(0)) {
                $this->createSubmission($pastAssignment, $studentA, [
                    'text' => 'This course focuses on advanced practical applications of theory, ensuring systems are scalable and resilient. It uses patterns like MVC to separate concerns...',
                    'score' => 10,
                    'late' => false,
                    'override' => false,
                    'ai_mode' => 'review_required'
                ]);
            }
            
            // Student 2: Average (Scenario B) + Auto Release
            if ($studentB = $course->students->get(1)) {
                $this->createSubmission($pastAssignment, $studentB, [
                    'text' => 'The course is about building software. It teaches us how to code better.',
                    'score' => 6,
                    'late' => false,
                    'override' => false,
                    'ai_mode' => 'auto_release'
                ]);
            }
            
            // Student 3: Weak (Scenario C) + Teacher Override (Scenario F)
            if ($studentC = $course->students->get(2)) {
                $this->createSubmission($pastAssignment, $studentC, [
                    'text' => 'I dont know exactly, mostly computers.',
                    'score' => 3, // AI gives 3
                    'late' => false,
                    'override' => true,
                    'teacher_score' => 5, // Teacher bumped it up
                    'ai_mode' => 'auto_release'
                ]);
            }
            
            // Student 4: Late Submission (Scenario D)
            if ($studentD = $course->students->get(3)) {
                $this->createSubmission($pastAssignment, $studentD, [
                    'text' => 'This is a late submission about the core concepts. The main focus is efficiency.',
                    'score' => 8,
                    'late' => true,
                    'override' => false,
                    'ai_mode' => 'auto_release'
                ]);
            }
            
            // Student 5: Resubmission (Scenario E) - multiple versions
            if ($studentE = $course->students->get(4)) {
                $submission = Submission::create([
                    'assignment_id' => $pastAssignment->id,
                    'student_id' => $studentE->id,
                    'status' => 'graded',
                    'total_score' => 9,
                    'submitted_at' => now()->subDays(2),
                ]);
                
                // Version 1
                DB::table('assignment_submission_versions')->insert([
                    'submission_id' => $submission->id,
                    'version_number' => 1,
                    'submission_text' => 'This course is cool.',
                    'submitted_at' => now()->subDays(5),
                    'is_late' => false,
                    'status' => 'graded',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5)
                ]);
                
                // Version 2
                $v2Id = DB::table('assignment_submission_versions')->insertGetId([
                    'submission_id' => $submission->id,
                    'version_number' => 2,
                    'submission_text' => 'This course focuses on practical engineering and system design.',
                    'submitted_at' => now()->subDays(2),
                    'is_late' => false,
                    'status' => 'graded',
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2)
                ]);
                
                $submission->update(['active_version_id' => $v2Id]);
                
                if ($question = $pastAssignment->questions->first()) {
                    $answer = Answer::create([
                        'submission_id' => $submission->id,
                        'question_id' => $question->id,
                        'answer_text' => 'This course focuses on practical engineering and system design.',
                        'ai_score' => 9,
                        'ai_feedback' => 'Much better improvement.',
                        'ai_confidence' => 0.9,
                        'final_score' => 9,
                        'graded_by' => 'ai',
                    ]);
                    
                    DB::table('ai_grading_logs')->insert([
                        'answer_id' => $answer->id,
                        'prompt_sent' => 'Grade this resubmission.',
                        'raw_response' => '{"score": 9, "feedback": "Much better improvement."}',
                        'model_used' => 'gpt-4',
                        'latency_ms' => 2100,
                        'input_tokens' => 1020,
                        'output_tokens' => 150,
                        'created_at' => now()->subDays(2)
                    ]);
                }
            }
        }
    }
    
    private function createSubmission($assignment, $student, $data)
    {
        $submittedAt = $data['late'] ? $assignment->due_at->addHours(2) : $assignment->due_at->subDays(1);
        
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'status' => $data['ai_mode'] === 'review_required' && !$data['override'] ? 'submitted' : 'graded',
            'total_score' => $data['override'] ? $data['teacher_score'] : $data['score'],
            'submitted_at' => $submittedAt,
        ]);
        
        $vId = DB::table('assignment_submission_versions')->insertGetId([
            'submission_id' => $submission->id,
            'version_number' => 1,
            'submission_text' => $data['text'],
            'submitted_at' => $submittedAt,
            'is_late' => $data['late'],
            'late_duration_minutes' => $data['late'] ? 120 : 0,
            'applied_penalty_points' => $data['late'] ? 1 : 0,
            'status' => 'graded',
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt
        ]);
        
        $submission->update(['active_version_id' => $vId]);
        
        if ($question = $assignment->questions->first()) {
            $answer = Answer::create([
                'submission_id' => $submission->id,
                'question_id' => $question->id,
                'answer_text' => $data['text'],
                'ai_score' => $data['score'],
                'ai_feedback' => 'Automated AI feedback generated based on rubric.',
                'ai_confidence' => 0.85,
                'teacher_score' => $data['override'] ? $data['teacher_score'] : null,
                'teacher_feedback' => $data['override'] ? 'Teacher manual override feedback.' : null,
                'final_score' => $data['override'] ? $data['teacher_score'] : $data['score'],
                'graded_by' => $data['override'] ? 'teacher' : 'ai',
            ]);
            
            DB::table('ai_grading_logs')->insert([
                'answer_id' => $answer->id,
                'prompt_sent' => 'Evaluate: ' . $data['text'],
                'raw_response' => json_encode(['score' => $data['score']]),
                'model_used' => 'gpt-4-turbo',
                'latency_ms' => rand(1200, 4500),
                'input_tokens' => rand(600, 1200),
                'output_tokens' => rand(150, 400),
                'created_at' => $submittedAt->addSeconds(5)
            ]);
        }
        
        // Rubric Grade if exists
        if ($assignment->rubric) {
            $rgId = DB::table('rubric_grades')->insertGetId([
                'submission_id' => $submission->id,
                'submission_version_id' => $vId,
                'rubric_id' => $assignment->rubric_id,
                'total_score' => $data['override'] ? $data['teacher_score'] : $data['score'],
                'graded_by' => $assignment->teacher_id,
                'graded_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            if ($criterion = $assignment->rubric->criteria->first()) {
                DB::table('rubric_grade_items')->insert([
                    'rubric_grade_id' => $rgId,
                    'criterion_id' => $criterion->id,
                    'level_id' => $criterion->levels->first()->id,
                    'criterion_name' => $criterion->name,
                    'level_name' => 'Assessed Level',
                    'points_awarded' => $data['override'] ? $data['teacher_score'] : $data['score'],
                    'criterion_weight' => 100,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }
}
