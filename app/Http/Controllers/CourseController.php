<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            $courses = Course::with('teacher')
                ->withCount(['students', 'assignments', 'topics'])
                ->latest()
                ->get();

            return view('dashboard.teacher.courses', compact('courses'));
        }

        if ($user->hasRole('teacher')) {
            $courses = Course::where('teacher_id', $user->id)
                ->withCount(['students', 'assignments', 'topics'])
                ->latest()
                ->get();

            return view('dashboard.teacher.my-courses', compact('courses'));
        }

        $courses = $user->enrolledCourses()
            ->withCount(['assignments', 'topics'])
            ->with('teacher')
            ->get();

        return view('dashboard.student.courses', compact('courses'));
    }

    public function create()
    {
        $this->authorize('create', Course::class);

        $courses = Course::with('teacher')
            ->withCount(['students', 'assignments', 'topics'])
            ->latest()
            ->get();

        return view('dashboard.teacher.courses', compact('courses'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Course::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ai_grading_mode' => 'required|string|in:review_required,auto_release',
        ]);

        $validated['teacher_id'] = $request->user()->id;

        $course = Course::create($validated);

        return redirect()->route('courses.show', $course);
    }

    public function show(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $course->load([
            'topics' => fn ($q) => $q->withCount('questions'),
            'assignments' => fn ($q) => $q->withCount('questions', 'submissions'),
            'students',
        ])->loadCount(['students', 'topics', 'assignments']);

        return view('dashboard.teacher.course-detail', compact('course'));
    }

    public function edit(Course $course)
    {
        $this->authorize('update', $course);

        $courses = Course::with('teacher')
            ->withCount(['students', 'assignments', 'topics'])
            ->latest()
            ->get();

        return view('dashboard.teacher.courses', compact('courses'));
    }

    public function update(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'ai_grading_mode' => 'required|string|in:review_required,auto_release',
        ]);

        $course->update($validated);

        return redirect()->route('courses.show', $course);
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);

        $course->delete();

        return redirect()->route('courses.index');
    }
}
