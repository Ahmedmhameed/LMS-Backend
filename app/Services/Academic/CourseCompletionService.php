<?php

namespace App\Services\Academic;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Gradebook\GradebookService;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseCompletionService
{
    public function __construct(
        protected ActivityCompletionService $progressService,
        protected GradebookService $gradebookService,
        protected ActivityLogService $activityLogService
    ) {}

    public function checkEligibility(Course $course, User $student): array
    {
        abort_unless($course->hasActiveEnrollment($student), 403);

        $progressData = $this->progressService->calculateCourseProgress($course, $student);
        $gradeData = $this->gradebookService->calculateStudentCourseGrade($course, $student);

        $currentProgress = (float) ($progressData['progress_percent'] ?? 0.0);
        $requiredProgress = (float) ($course->completion_min_progress_percent ?? 100.0);
        $progressSatisfied = $currentProgress >= $requiredProgress;

        $currentGrade = (float) ($gradeData['overall_percent'] ?? 0.0);
        $requiredGrade = $course->completion_min_grade_percent !== null ? (float) $course->completion_min_grade_percent : null;
        $gradeSatisfied = $requiredGrade === null || $currentGrade >= $requiredGrade;

        $missingRequirements = [];
        if (! $progressSatisfied) {
            $missingRequirements[] = "Required learning progress not met ({$currentProgress}% / {$requiredProgress}%).";
        }
        if (! $gradeSatisfied) {
            $missingRequirements[] = "Minimum overall grade not met ({$currentGrade}% / {$requiredGrade}%).";
        }

        $isEligible = $progressSatisfied && $gradeSatisfied;

        return [
            'is_eligible' => $isEligible,
            'progress_percent' => $currentProgress,
            'required_progress_percent' => $requiredProgress,
            'grade_percent' => $currentGrade,
            'required_grade_percent' => $requiredGrade,
            'letter_grade' => $gradeData['letter_grade'] ?? 'F',
            'progress_satisfied' => $progressSatisfied,
            'grade_satisfied' => $gradeSatisfied,
            'missing_requirements' => $missingRequirements,
        ];
    }

    public function completeCourse(Course $course, User $student): CourseCompletion
    {
        $existing = CourseCompletion::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $isEnrolled = $course->hasActiveEnrollment($student);
        if (! $isEnrolled) {
            abort(403, 'Student is not enrolled in this course.');
        }

        $eligibility = $this->checkEligibility($course, $student);
        if (! $eligibility['is_eligible']) {
            abort(422, 'Student does not meet course completion requirements: '.implode(' ', $eligibility['missing_requirements']));
        }

        return DB::transaction(function () use ($course, $student, $eligibility) {
            $completion = CourseCompletion::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'completed_at' => now(),
                'final_grade_percent' => $eligibility['grade_percent'],
                'final_letter_grade' => $eligibility['letter_grade'],
                'requirements_snapshot' => $eligibility,
            ]);

            $course->students()->updateExistingPivot($student->id, [
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            if ($course->certificate_enabled) {
                $this->issueCertificate($completion);
            }

            $this->activityLogService->log(
                $student,
                'course_completed',
                "Completed course '{$course->name}' with grade {$eligibility['letter_grade']} ({$eligibility['grade_percent']}%)",
                $completion
            );

            return $completion;
        });
    }

    public function issueCertificate(CourseCompletion $completion): Certificate
    {
        $existing = Certificate::where('completion_id', $completion->id)->first();
        if ($existing) {
            return $existing;
        }

        $student = $completion->student;
        $course = $completion->course;

        $certNumber = 'CERT-'.date('Y').'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));

        $certificate = Certificate::create([
            'certificate_number' => $certNumber,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'completion_id' => $completion->id,
            'student_name_snapshot' => $student->name,
            'course_name_snapshot' => $course->name,
            'issued_at' => now(),
            'status' => 'active',
        ]);

        $completion->update(['certificate_id' => $certificate->id]);

        $this->activityLogService->log(
            $student,
            'certificate_issued',
            "Issued certificate {$certificate->certificate_number} for course '{$course->name}'",
            $certificate
        );

        return $certificate;
    }
}
