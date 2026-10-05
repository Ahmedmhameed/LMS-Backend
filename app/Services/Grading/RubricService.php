<?php

namespace App\Services\Grading;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Rubric;
use App\Models\RubricCriterion;
use App\Models\RubricGrade;
use App\Models\RubricGradeItem;
use App\Models\RubricLevel;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RubricService
{
    /**
     * Create or update a rubric with criteria and levels.
     */
    public function saveRubric(Course $course, array $data, ?Assignment $assignment = null, ?Rubric $rubric = null): Rubric
    {
        return DB::transaction(function () use ($course, $data, $assignment, $rubric) {
            if (! $rubric) {
                $rubric = Rubric::create([
                    'course_id' => $course->id,
                    'assignment_id' => $assignment?->id,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                ]);
            } else {
                $rubric->update([
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'assignment_id' => $assignment?->id ?? $rubric->assignment_id,
                ]);
            }

            if (isset($data['criteria']) && is_array($data['criteria'])) {
                // Delete existing criteria to replace cleanly
                $rubric->criteria()->delete();

                foreach ($data['criteria'] as $cPos => $critData) {
                    $criterion = RubricCriterion::create([
                        'rubric_id' => $rubric->id,
                        'name' => $critData['name'],
                        'description' => $critData['description'] ?? null,
                        'weight' => $critData['weight'] ?? 1.0,
                        'position' => $cPos,
                    ]);

                    if (isset($critData['levels']) && is_array($critData['levels'])) {
                        foreach ($critData['levels'] as $lPos => $levelData) {
                            RubricLevel::create([
                                'criterion_id' => $criterion->id,
                                'name' => $levelData['name'],
                                'description' => $levelData['description'] ?? null,
                                'points' => $levelData['points'] ?? 0.0,
                                'position' => $lPos,
                            ]);
                        }
                    }
                }
            }

            return $rubric->load('criteria.levels');
        });
    }

    /**
     * Grade a submission version using a rubric and persist frozen item snapshots.
     *
     * @param  array<array{criterion_id: int, level_id: int, feedback?: string}>  $evaluations
     */
    public function gradeSubmissionWithRubric(
        Submission $submission,
        Rubric $rubric,
        User $teacher,
        array $evaluations
    ): RubricGrade {
        return DB::transaction(function () use ($submission, $rubric, $teacher, $evaluations) {
            $totalScore = 0.0;
            $itemsToCreate = [];

            foreach ($evaluations as $eval) {
                $criterion = RubricCriterion::find($eval['criterion_id']);
                $level = RubricLevel::find($eval['level_id']);

                if (! $criterion || ! $level) {
                    continue;
                }

                $awardedPoints = $level->points * ($criterion->weight ?? 1.0);
                $totalScore += $awardedPoints;

                $itemsToCreate[] = [
                    'criterion_id' => $criterion->id,
                    'level_id' => $level->id,
                    'criterion_name' => $criterion->name,
                    'level_name' => $level->name,
                    'criterion_weight' => $criterion->weight ?? 1.0,
                    'points_awarded' => $awardedPoints,
                    'feedback' => $eval['feedback'] ?? null,
                ];
            }

            // Deduct late penalty if active version exists and has late penalty applied
            $activeVersion = $submission->activeVersion;
            if ($activeVersion && $activeVersion->applied_penalty_points > 0) {
                $totalScore = max(0, $totalScore - $activeVersion->applied_penalty_points);
            }

            $rubricGrade = RubricGrade::updateOrCreate(
                [
                    'submission_id' => $submission->id,
                    'submission_version_id' => $activeVersion?->id,
                ],
                [
                    'rubric_id' => $rubric->id,
                    'total_score' => round($totalScore, 2),
                    'graded_by' => $teacher->id,
                    'graded_at' => now(),
                ]
            );

            // Replace items cleanly
            $rubricGrade->items()->delete();
            foreach ($itemsToCreate as $itemData) {
                $rubricGrade->items()->create($itemData);
            }

            // Update main submission total score
            $submission->update([
                'total_score' => round($totalScore, 2),
            ]);

            return $rubricGrade->load('items');
        });
    }
}
