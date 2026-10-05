<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use App\Http\Requests\StoreCourseEventRequest;
use App\Http\Requests\UpdateCourseEventRequest;

class CourseEventController extends Controller
{
    public function store(StoreCourseEventRequest $request, Course $course): JsonResponse
    {
        $this->authorize('create', [CourseEvent::class, $course]);

        $validated = $request->validated();

        $validated['course_id'] = $course->id;
        $validated['created_by'] = $request->user()->id;

        $event = CourseEvent::create($validated);

        return response()->json([
            'data' => $event,
            'message' => 'Course event created successfully.',
        ], 201);
    }

    public function update(UpdateCourseEventRequest $request, CourseEvent $event): JsonResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validated();

        $event->update($validated);

        return response()->json([
            'data' => $event,
            'message' => 'Course event updated.',
        ]);
    }

    public function destroy(CourseEvent $event): JsonResponse
    {
        $this->authorize('delete', $event);

        $event->delete();

        return response()->json(null, 204);
    }
}
