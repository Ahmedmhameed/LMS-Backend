<?php

namespace App\Services\Assignment;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class AssignmentService
{
    public function create(Course $course, array $data, User $teacher): Assignment
    {
        return Assignment::create(array_merge($data, [
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
        ]));
    }

    public function update(Assignment $assignment, array $data): Assignment
    {
        $assignment->update($data);
        return $assignment;
    }

    public function publish(Assignment $assignment): Assignment
    {
        $questionCount = $assignment->questions()->count();

        if ($questionCount === 0) {
            throw ValidationException::withMessages([
                'assignment' => ['Cannot publish an assignment with no questions.'],
            ]);
        }

        $assignment->update([
            'status' => AssignmentStatus::Published->value,
        ]);

        return $assignment;
    }

    public function attachQuestion(Assignment $assignment, int $questionId, ?float $pointsOverride): void
    {
        $question = Question::with('topic')->find($questionId);

        if ($question && $question->topic && $question->topic->course_id !== $assignment->course_id) {
            throw ValidationException::withMessages([
                'question_id' => ['Question does not belong to this course.'],
            ]);
        }

        if ($assignment->questions()->where('question_id', $questionId)->exists()) {
            throw ValidationException::withMessages([
                'question_id' => ['Question already attached.'],
            ]);
        }

        $order = (int) $assignment->questions()->max('assignment_question.order') + 1;

        $assignment->questions()->attach($questionId, [
            'order' => $order,
            'points_override' => $pointsOverride,
        ]);
    }

    public function detachQuestion(Assignment $assignment, Question $question): void
    {
        $assignment->questions()->detach($question->id);
    }

    public function delete(Assignment $assignment): void
    {
        $assignment->delete();
    }
}
