<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function index(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $user = $request->user();

        $query = $course->assignments()
            ->withCount(['questions', 'submissions'])
            ->latest();

        if (! $user->hasRole('teacher') && ! $user->hasRole('admin')) {
            $query->where('status', 'published');
        }

        $assignments = $query->get();

        return view('dashboard.teacher.assignments', compact('course', 'assignments'));
    }

    public function create(Course $course)
    {
        $this->authorize('create', [Assignment::class, $course]);

        $questionBank = $this->questionBankFor($course);
        $assignment = null;

        return view('dashboard.teacher.assignment-builder', compact('course', 'assignment', 'questionBank'));
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('create', [Assignment::class, $course]);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_at' => 'nullable|date',
            'ai_grading_mode' => 'required|string|in:review_required,auto_release',
        ]);

        $validated['course_id'] = $course->id;
        $validated['teacher_id'] = $request->user()->id;

        $assignment = Assignment::create($validated);

        return redirect()->route('assignments.show', $assignment);
    }

    public function show(Request $request, Assignment $assignment)
    {
        $this->authorize('view', $assignment);

        $user = $request->user();

        $assignment->load([
            'course',
            'questions.topic',
            'submissions' => fn ($q) => $q->with(['student', 'answers'])->latest(),
        ]);

        if ($user->hasRole('student')) {
            return view('dashboard.student.take-Assignment', compact('assignment'));
        }

        return view('dashboard.teacher.submissions', compact('assignment'));
    }

    public function edit(Assignment $assignment)
    {
        $this->authorize('update', $assignment);

        $course = $assignment->course;
        $questionBank = $this->questionBankFor($course);
        $selectedQuestions = $assignment->questions()
            ->with(['topic', 'answers'])
            ->get();

        return view('dashboard.teacher.assignment-builder', compact('course', 'assignment', 'questionBank', 'selectedQuestions'));
    }

    protected function questionBankFor(Course $course)
    {
        return Question::query()
            ->whereHas('topic', fn ($q) => $q->where('course_id', $course->id))
            ->with(['topic', 'answers'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorize('update', $assignment);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_at' => 'nullable|date',
            'ai_grading_mode' => 'required|string|in:review_required,auto_release',
        ]);

        $assignment->update($validated);

        return back()->with('status', 'Assignment updated successfully.');
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorize('delete', $assignment);

        $assignment->delete();

        return redirect()->route('courses.show', $assignment->course);
    }
}
