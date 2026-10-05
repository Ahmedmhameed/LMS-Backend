<?php

namespace App\Services\CanonicalMigration;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Answer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssignmentMigrationHandler
{
    /**
     * Migrate a legacy Assignment to canonical Assessment with all attempts
     * Returns an array of projected models.
     */
    public function migrate(int $legacyAssignmentId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        $legacyAssignment = DB::table('assignments')->where('id', $legacyAssignmentId)->first();
        if (!$legacyAssignment) {
            throw new \Exception("Legacy assignment {$legacyAssignmentId} not found");
        }

        // firstOrNew provides deterministic application-level lookup;
        // The database UNIQUE constraint on legacy_assignment_id provides the final identity enforcement.
        $assessment = Assessment::firstOrNew(['legacy_assignment_id' => $legacyAssignment->id]);
        if (!$assessment->exists) {
            $assessment->id = (string) Str::uuid();
        }
        $assessment->fill([
            'course_id' => $legacyAssignment->course_id,
            'module_id' => $legacyAssignment->module_id ?? null,
            'title' => $legacyAssignment->title,
            'description' => $legacyAssignment->description,
            'assessment_type' => 'assignment',
            'status' => $legacyAssignment->is_published ? 'published' : 'draft', // REPOSITORY-PROVEN prerequisite
            'due_at' => $legacyAssignment->due_at ?? null,
            'available_from' => $legacyAssignment->available_from ?? null,
            'available_until' => $legacyAssignment->available_until ?? null,
            'duration_minutes' => null, // Assignments generally don't have duration_minutes
            'max_attempts' => $legacyAssignment->max_attempts ?? null,
            'passing_score_percent' => $legacyAssignment->passing_score_percent ?? null,
            'grading_policy' => 'latest', // EXPLICIT CANONICAL DECISION
            'allow_late' => $legacyAssignment->allow_late ?? false,
            'is_group_assignment' => $legacyAssignment->is_group_assignment ?? false,
            'auto_release' => false,
            'created_at' => $legacyAssignment->created_at,
            'updated_at' => $legacyAssignment->updated_at,
        ]);

        if ($mode === MigrationExecutionMode::NORMAL) {
            $assessment->save();
        }

        $attemptsData = $this->migrateAttempts($assessment->id, $legacyAssignmentId, $mode);
        
        return [
            'assessment' => $assessment,
            'attempts' => $attemptsData['attempts'],
            'answers' => $attemptsData['answers'],
        ];
    }

    protected function migrateAttempts(string $assessmentId, int $legacyAssignmentId, MigrationExecutionMode $mode): array
    {
        $legacyVersions = DB::table('assignment_submission_versions')
            ->join('submissions', 'assignment_submission_versions.submission_id', '=', 'submissions.id')
            ->where('submissions.assignment_id', $legacyAssignmentId)
            ->select(
                'assignment_submission_versions.*',
                'submissions.user_id',
                'submissions.group_id',
                'submissions.created_at as started_at'
            )
            ->get();

        $projectedAttempts = [];
        $projectedAnswers = [];

        foreach ($legacyVersions as $version) {
            $hasGrade = !is_null($version->grade);

            $attempt = Attempt::firstOrNew(['legacy_submission_version_id' => $version->id]);
            if (!$attempt->exists) {
                $attempt->id = (string) Str::uuid();
            }
            $attempt->fill([
                'assessment_id' => $assessmentId,
                'student_id' => $version->user_id,
                'group_id' => $version->group_id,
                'attempt_number' => $version->version_number,
                'status' => $hasGrade ? 'graded' : 'submitted',
                'is_released' => $hasGrade,
                'started_at' => $version->started_at,
                'submitted_at' => $version->created_at,
                'total_score' => $version->grade,
                'created_at' => $version->created_at,
                'updated_at' => $version->updated_at,
            ]);

            if ($mode === MigrationExecutionMode::NORMAL) {
                $attempt->save();
            }

            $projectedAttempts[] = $attempt;

            $projectedAnswers[] = $this->createSyntheticAnswer($attempt, $mode);
        }
        
        return [
            'attempts' => $projectedAttempts,
            'answers' => $projectedAnswers,
        ];
    }

    protected function createSyntheticAnswer(Attempt $attempt, MigrationExecutionMode $mode): Answer
    {
        $answer = Answer::firstOrNew([
            'attempt_id' => $attempt->id,
            'question_id' => null, // question_id = NULL for synthetic
        ]);
        if (!$answer->exists) {
            $answer->id = (string) Str::uuid();
        }
        $answer->fill([
            'teacher_score' => $attempt->total_score,
            'final_score' => $attempt->total_score,
            'status' => is_null($attempt->total_score) ? 'submitted' : 'graded',
            'created_at' => $attempt->created_at,
            'updated_at' => $attempt->updated_at,
        ]);

        if ($mode === MigrationExecutionMode::NORMAL) {
            $answer->save();
        }
        
        return $answer;
    }
}

