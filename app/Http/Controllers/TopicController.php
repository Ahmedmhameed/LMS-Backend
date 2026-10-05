<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('view', $course);

        // The topic list is a tab within the course detail page.
        return redirect()->route('courses.show', $course);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('create', [Topic::class, $course]);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $topic = $course->topics()->create($validated);

        return redirect()->route('topics.show', $topic);
    }

    public function show(Topic $topic)
    {
        $this->authorize('view', $topic);

        $topic->load(['course', 'questions' => fn ($q) => $q->latest()]);

        return view('dashboard.teacher.topic-detail', compact('topic'));
    }

    public function update(Request $request, Topic $topic)
    {
        $this->authorize('update', $topic);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'curriculum_text' => 'nullable|string',
        ]);

        $topic->update($validated);

        return back()->with('status', 'Topic updated successfully.');
    }

    public function destroy(Topic $topic)
    {
        $this->authorize('delete', $topic);

        $topic->delete();

        return redirect()->route('courses.show', $topic->course);
    }
}
