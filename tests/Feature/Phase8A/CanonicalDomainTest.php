<?php

namespace Tests\Feature\Phase8A;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Answer;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalDomainTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;
    protected User $student1;
    protected User $student2;
    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->teacher = User::factory()->create();
        $this->student1 = User::factory()->create();
        $this->student2 = User::factory()->create();
        
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        $this->course->students()->attach([$this->student1->id, $this->student2->id]);
    }

    public function test_student_result_visible_predicate_logic()
    {
        $assessment = Assessment::factory()->create(['course_id' => $this->course->id, 'status' => 'draft']);
        
        $attempt = Attempt::factory()->create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student1->id,
            'status' => 'submitted',
            'is_released' => false,
            'total_score' => null
        ]);

        // unpublished + unreleased + unscored -> hidden
        $this->assertFalse($attempt->isStudentResultVisible());

        // published + released + scored -> visible
        $assessment->update(['status' => 'published']);
        $attempt->update(['is_released' => true, 'total_score' => 90, 'status' => 'graded']);
        $attempt->refresh();
        $this->assertTrue($attempt->isStudentResultVisible());

        // published + unreleased + scored -> hidden
        $attempt->update(['is_released' => false]);
        $this->assertFalse($attempt->isStudentResultVisible());

        // unpublished + released + scored -> hidden
        $assessment->update(['status' => 'draft']);
        $attempt->update(['is_released' => true]);
        $attempt->refresh();
        $this->assertFalse($attempt->isStudentResultVisible());

        // published + released + unscored -> hidden
        $assessment->update(['status' => 'published']);
        $attempt->update(['total_score' => null, 'status' => 'submitted']);
        $this->assertFalse($attempt->isStudentResultVisible());
    }

    public function test_scored_attempt_predicate_ignores_pending_ai()
    {
        $assessment = Assessment::factory()->create(['course_id' => $this->course->id, 'status' => 'published']);
        
        $attempt = Attempt::factory()->create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student1->id,
            'status' => 'graded',
            'total_score' => 85, // Total score exists (e.g. from objective questions)
            'is_released' => true
        ]);

        // Attempt is scored initially
        $this->assertTrue($attempt->isScored());
        $this->assertEquals(1, Attempt::scored()->count());

        // Add a pending AI answer
        Answer::factory()->create([
            'attempt_id' => $attempt->id,
            'status' => 'pending_ai',
            'final_score' => null
        ]);

        // Now the attempt should NOT be considered scored
        $this->assertFalse($attempt->fresh()->isScored());
        $this->assertEquals(0, Attempt::scored()->count());
    }

    public function test_latest_attempt_semantics()
    {
        $assessment = Assessment::factory()->create(['course_id' => $this->course->id, 'status' => 'published']);
        
        // Base attempts setup
        $attempt1 = Attempt::factory()->create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student1->id,
            'attempt_number' => 1,
            'submitted_at' => now()->subDays(2),
            'status' => 'graded',
            'total_score' => 80
        ]);

        $attempt2 = Attempt::factory()->create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student1->id,
            'attempt_number' => 2,
            'submitted_at' => now()->subDays(1),
            'status' => 'graded',
            'total_score' => 90
        ]);

        // Case A: Scored latest (attempt2 is the latest scored attempt)
        $latest = Attempt::where('student_id', $this->student1->id)->latestAttempt()->first();
        $this->assertEquals($attempt2->id, $latest->id);

        // Case B: Newest attempt is unscored
        $attempt3 = Attempt::factory()->create([
            'assessment_id' => $assessment->id,
            'student_id' => $this->student1->id,
            'attempt_number' => 3,
            'submitted_at' => now(),
            'status' => 'submitted',
            'total_score' => null
        ]);
        
        // Latest scored should still be attempt2
        $latest = Attempt::where('student_id', $this->student1->id)->latestAttempt()->first();
        $this->assertEquals($attempt2->id, $latest->id);

        // Case C: Newest attempt has pending AI
        $attempt3->update(['status' => 'graded', 'total_score' => 100]); // Make it scored at the attempt level
        Answer::factory()->create([
            'attempt_id' => $attempt3->id,
            'status' => 'pending_ai',
            'final_score' => null
        ]);
        
        // Latest scored should still be attempt2 because attempt3 has a pending AI answer
        $latest = Attempt::where('student_id', $this->student1->id)->latestAttempt()->first();
        $this->assertEquals($attempt2->id, $latest->id);

        // Case D: Newest attempt has NULL answer score
        $attempt3->answers()->update(['status' => 'graded']); // No longer pending AI, but still null score
        
        // Latest scored should still be attempt2 because attempt3 has a NULL score answer
        $latest = Attempt::where('student_id', $this->student1->id)->latestAttempt()->first();
        $this->assertEquals($attempt2->id, $latest->id);

        // Case E: No ScoredAttempt
        $attempt1->update(['total_score' => null]);
        $attempt2->update(['total_score' => null]);
        
        $latest = Attempt::where('student_id', $this->student1->id)->latestAttempt()->first();
        $this->assertNull($latest);
    }
}
