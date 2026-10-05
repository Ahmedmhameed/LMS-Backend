<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\LegacyAnswer;
use App\Models\Submission;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Topic;

// Just run the same logic manually
$teacher = User::factory()->create();
$teacher->assignRole('teacher');
$course = Course::factory()->create(['teacher_id' => $teacher->id]);
$topic = Topic::factory()->for($course)->create();
$assignment = Assignment::factory()->for($course)->forTeacher($teacher)->published()->create();
$student = User::factory()->create();
$student->assignRole('student');
$submission = Submission::factory()->for($assignment)->forStudent($student)->submitted()->create();
$question = Question::factory()->for($topic)->approved()->create();
$answer = LegacyAnswer::factory()->for($submission)->forQuestion($question)->pendingAiReview()->create();

echo "User ID: {$teacher->id}\n";
echo "Assignment Teacher ID: " . $answer->submission->assignment->teacher_id . "\n";
echo "Are they equal? " . ($teacher->id === $answer->submission->assignment->teacher_id ? 'Yes' : 'No') . "\n";

