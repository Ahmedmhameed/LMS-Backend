<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreTopicRequest;
use App\Http\Controllers\FormRequests\UpdateTopicRequest;
use App\Http\Resources\TopicResource;
use App\Models\Course;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function index(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $topics = $course->topics()
            ->withCount('questions')
            ->latest()
            ->get();

        return TopicResource::collection($topics);
    }

    public function store(StoreTopicRequest $request, Course $course)
    {
        $this->authorize('create', [Topic::class, $course]);

        $topic = $course->topics()->create($request->validated());

        return (new TopicResource($topic))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Topic $topic)
    {
        $this->authorize('view', $topic);

        $topic->load(['course', 'questions' => fn ($q) => $q->latest()]);

        return new TopicResource($topic);
    }

    public function update(UpdateTopicRequest $request, Topic $topic)
    {
        $this->authorize('update', $topic);

        $topic->update($request->validated());

        return new TopicResource($topic);
    }

    public function destroy(Topic $topic)
    {
        $this->authorize('delete', $topic);

        $hasAssignmentAnswers = $topic->questions()->whereHas('answers')->exists();
        $hasQuizAnswers = $topic->questions()->whereHas('quizAttemptAnswers')->exists();

        if ($hasAssignmentAnswers || $hasQuizAnswers) {
            return response()->json([
                'message' => "Can't delete a topic with existing student answers. Archive it instead.",
            ], 409);
        }

        $topic->delete();

        return response()->noContent();
    }
}
