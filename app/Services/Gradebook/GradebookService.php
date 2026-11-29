<?php

namespace App\Services\Gradebook;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\GradeCategory;
use App\Models\GradeItem;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentGrade;
use App\Models\Submission;
use App\Models\User;

class GradebookService
{
    public function syncAssignmentGrade(Submission $submission): StudentGrade
    {
        $assignment = $submission->assignment;
        $maxPoints = $assignment->questions->sum(function ($q) {
            return $q->pivot->points_override ?? $q->points;
        }) ?: 100;

        $gradeItem = GradeItem::firstOrCreate(
            [
                'course_id' => $assignment->course_id,
                'item_type' => 'assignment',
                'item_id' => $assignment->id,
            ],
            [
                'title' => $assignment->title,
                'max_points' => $maxPoints,
                'is_hidden' => false,
            ]
        );

        $gradeItem->update(['title' => $assignment->title, 'max_points' => $maxPoints]);

        $isReleased = $submission->status === SubmissionStatus::Released;

        // Determine effective score according to grading policy
        if ($submission->answers()->exists()) {
            $score = (float) $submission->answers()->sum('final_score');
            if ($submission->total_score !== $score) {
                $submission->update(['total_score' => $score]);
            }
        } else {
            $score = $submission->total_score ?? 0.0;
        }
        if ($assignment->grading_policy === 'highest_grade') {
            $highestScore = Submission::where('assignment_id', $assignment->id)
                ->where(function ($q) use ($submission) {
                    if ($submission->group_id) {
                        $q->where('group_id', $submission->group_id);
                    } else {
                        $q->where('student_id', $submission->student_id);
                    }
                })
                ->max('total_score');

            if ($highestScore !== null) {
                $score = max($score, (float) $highestScore);
            }
        }

        // If group submission, sync grade to all group members using immutable snapshot if present
        if ($submission->group_id) {
            $snapshot = $submission->group_members_snapshot;
            if (is_array($snapshot) && isset($snapshot['member_ids']) && is_array($snapshot['member_ids'])) {
                $memberIds = $snapshot['member_ids'];
            } elseif ($submission->group) {
                $memberIds = $submission->group->members()->pluck('users.id')->toArray();
            } else {
                $memberIds = [$submission->student_id];
            }

            $lastGrade = null;
            foreach ($memberIds as $studentId) {
                $lastGrade = StudentGrade::updateOrCreate(
                    [
                        'grade_item_id' => $gradeItem->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'calculated_score' => $score,
                        'is_released' => $isReleased,
                    ]
                );
            }
            return $lastGrade ?? StudentGrade::updateOrCreate(
                ['grade_item_id' => $gradeItem->id, 'student_id' => $submission->student_id],
                ['calculated_score' => $score, 'is_released' => $isReleased]
            );
        }

        return StudentGrade::updateOrCreate(
            [
                'grade_item_id' => $gradeItem->id,
                'student_id' => $submission->student_id,
            ],
            [
                'calculated_score' => $score,
                'is_released' => $isReleased,
            ]
        );
    }

    public function syncQuizGrade(QuizAttempt $attempt): StudentGrade
    {
        $quiz = $attempt->quiz;
        $maxPoints = $quiz->questions->sum(function ($q) {
            return $q->pivot->points_override ?? $q->points;
        }) ?: 100;

        $gradeItem = GradeItem::firstOrCreate(
            [
                'course_id' => $quiz->course_id,
                'item_type' => 'quiz',
                'item_id' => $quiz->id,
            ],
            [
                'title' => $quiz->title,
                'max_points' => $maxPoints,
                'is_hidden' => false,
            ]
        );

        $gradeItem->update(['title' => $quiz->title, 'max_points' => $maxPoints]);

        $isReleased = $attempt->status === 'released';

        return StudentGrade::updateOrCreate(
            [
                'grade_item_id' => $attempt->quiz->course_id ? $gradeItem->id : $gradeItem->id,
                'student_id' => $attempt->student_id,
            ],
            [
                'calculated_score' => $attempt->total_score,
                'is_released' => $isReleased,
            ]
        );
    }

    public function calculateStudentCourseGrade(Course $course, User $student): array
    {
        $gradeItems = $course->gradeItems()->with(['category', 'studentGrades' => function ($q) use ($student) {
            $q->where('student_id', $student->id);
        }])->get();

        $totalEarnedPoints = 0.0;
        $totalMaxPoints = 0.0;
        $itemScores = [];

        foreach ($gradeItems as $item) {
            $studentGrade = $item->studentGrades->first();
            if (! $studentGrade) {
                continue;
            }

            $score = $this->publishedScore($item, $studentGrade, $student);
            if ($score === null) {
                continue;
            }

            $maxPoints = $item->max_points ?: 100;

            $totalEarnedPoints += $score;
            $totalMaxPoints += $maxPoints;

            $itemScores[] = [
                'grade_item_id' => $item->id,
                'title' => $item->title,
                'item_type' => $item->item_type,
                'category_name' => $item->category?->name ?? 'Uncategorized',
                'score' => $score,
                'max_points' => $maxPoints,
                'percentage' => round(($score / $maxPoints) * 100, 2),
                'is_override' => $studentGrade->override_score !== null,
            ];
        }

        $overallPercent = $totalMaxPoints > 0 ? round(($totalEarnedPoints / $totalMaxPoints) * 100, 2) : 0.0;
        $totalPossibleCoursePoints = (float) $gradeItems->sum(fn ($i) => $i->max_points ?: 100);
        $courseCompletionPercent = $totalPossibleCoursePoints > 0 ? round(($totalEarnedPoints / $totalPossibleCoursePoints) * 100, 2) : 0.0;
        $letterGrade = $this->getLetterGrade($overallPercent);

        return [
            'earned_points' => round($totalEarnedPoints, 2),
            'max_points' => round($totalMaxPoints, 2),
            'total_possible_course_points' => round($totalPossibleCoursePoints, 2),
            'overall_percent' => $overallPercent,
            'course_completion_percent' => $courseCompletionPercent,
            'letter_grade' => $letterGrade,
            'items' => $itemScores,
        ];
    }

    private function publishedScore(GradeItem $item, StudentGrade $grade, User $student): ?float
    {
        // Older gradebook rows may have a stale release flag. The assessment state is authoritative.
        if ($item->item_type === 'quiz') {
            $attempt = QuizAttempt::where('quiz_id', $item->item_id)
                ->where('student_id', $student->id)->latest('id')->first();

            return $attempt?->status === 'released'
                ? (float) ($grade->override_score ?? $attempt->total_score)
                : null;
        }

        if ($item->item_type === 'assignment') {
            $assignment = Assignment::where('course_id', $item->course_id)->find($item->item_id);
            if (! $assignment) {
                return null;
            }

            $submissions = $assignment->submissions()->where(function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->orWhereJsonContains('group_members_snapshot->member_ids', $student->id)
                    ->orWhere(function ($legacy) use ($student) {
                        $legacy->whereNull('group_members_snapshot->member_ids')
                            ->whereHas('group.members', fn ($members) => $members->whereKey($student->id));
                    });
            });
            $latest = (clone $submissions)->latest('id')->first();
            if ($latest?->status !== SubmissionStatus::Released) {
                return null;
            }

            $calculated = $assignment->grading_policy === 'highest_grade'
                ? $submissions->where('status', SubmissionStatus::Released->value)->max('total_score')
                : $latest->total_score;

            return (float) ($grade->override_score ?? $calculated);
        }

        return $grade->is_released ? (float) ($grade->effective_score ?? 0) : null;
    }

    public function getCourseGradebookMatrix(Course $course): array
    {
        $students = $course->students()->get();
        $gradeItems = $course->gradeItems()->with('category')->get();
        $categories = $course->gradeCategories;

        $studentGrades = StudentGrade::whereIn('grade_item_id', $gradeItems->pluck('id'))
            ->get()
            ->groupBy(['student_id', 'grade_item_id']);

        $studentsList = [];
        $matrixDict = [];
        $totalsDict = [];

        foreach ($students as $student) {
            $studentsList[] = [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ];

            $totalEarned = 0.0;
            $totalMax = 0.0;
            $matrixDict[$student->id] = [];

            foreach ($gradeItems as $item) {
                $studentGroup = $studentGrades->get($student->id) ?? $studentGrades->get((string) $student->id);
                $sg = $studentGroup ? ($studentGroup->get($item->id) ?? $studentGroup->get((string) $item->id))?->first() : null;
                $score = $sg ? $sg->effective_score : null;

                if ($score !== null) {
                    $totalEarned += $score;
                    $totalMax += $item->max_points;
                }

                $matrixDict[$student->id][$item->id] = [
                    'id' => $sg?->id ?? 0,
                    'grade_item_id' => $item->id,
                    'student_id' => $student->id,
                    'calculated_score' => $sg?->calculated_score ? (float) $sg->calculated_score : null,
                    'override_score' => $sg?->override_score ? (float) $sg->override_score : null,
                    'effective_score' => $score !== null ? (float) $score : null,
                    'is_released' => $sg?->is_released ?? true,
                    'is_override' => $sg?->override_score !== null,
                ];
            }

            $overallPercent = $totalMax > 0 ? round(($totalEarned / $totalMax) * 100, 2) : 0.0;
            $totalsDict[$student->id] = [
                'overall_percent' => $overallPercent,
                'letter_grade' => $this->getLetterGrade($overallPercent),
            ];
        }

        return [
            'students' => $studentsList,
            'categories' => $categories,
            'grade_items' => $gradeItems,
            'matrix' => $matrixDict,
            'totals' => $totalsDict,
        ];
    }

    public function overrideGrade(GradeItem $item, User $student, float $overrideScore, User $teacher, ?string $reason): StudentGrade
    {
        return StudentGrade::updateOrCreate(
            [
                'grade_item_id' => $item->id,
                'student_id' => $student->id,
            ],
            [
                'override_score' => $overrideScore,
                'override_by' => $teacher->id,
                'override_reason' => $reason,
                'override_at' => now(),
                ...($item->item_type === 'manual' ? ['is_released' => true] : []),
            ]
        );
    }

    public function getLetterGrade(float $percentage): string
    {
        if ($percentage >= 90) return 'A';
        if ($percentage >= 80) return 'B';
        if ($percentage >= 70) return 'C';
        if ($percentage >= 60) return 'D';
        return 'F';
    }
}
