<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Course;
use App\Notifications\NewAnnouncementNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request, Course $course): JsonResponse
    {
        $this->authorize('viewAny', [Announcement::class, $course]);

        $query = Announcement::where('course_id', $course->id)->with('author');

        $user = $request->user();
        if ($user && $user->hasRole('student')) {
            $query->withExists(['reads as is_read' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);
        }

        if ($user->hasRole('student')) {
            $query->where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                });
        }

        $announcements = $query->latest()->paginate(15);

        return AnnouncementResource::collection($announcements)->response();
    }

    public function store(StoreAnnouncementRequest $request, Course $course): JsonResponse
    {
        $this->authorize('create', [Announcement::class, $course]);

        $data = $request->validated();
        $data['course_id'] = $course->id;
        $data['author_id'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'published';
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $announcement = Announcement::create($data);

        $user = $request->user();
        $announcement->load('author');
        if ($user && $user->hasRole('student')) {
            $announcement->loadExists(['reads as is_read' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);
        }

        // Notify enrolled students if published
        if ($announcement->status === 'published') {
            foreach ($course->students as $student) {
                $student->notify(new NewAnnouncementNotification($announcement));
            }
        }

        return response()->json([
            'data' => new AnnouncementResource($announcement),
            'message' => 'Announcement created successfully.',
        ], 201);
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('view', $announcement);

        $user = $request->user();
        $announcement->load('author');
        if ($user && $user->hasRole('student')) {
            $announcement->loadExists(['reads as is_read' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);
        }

        return response()->json([
            'data' => new AnnouncementResource($announcement),
        ]);
    }

    public function update(StoreAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('update', $announcement);

        $announcement->update($request->validated());

        $user = $request->user();
        $announcement->load('author');
        if ($user && $user->hasRole('student')) {
            $announcement->loadExists(['reads as is_read' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);
        }

        return response()->json([
            'data' => new AnnouncementResource($announcement),
            'message' => 'Announcement updated successfully.',
        ]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $this->authorize('delete', $announcement);

        $announcement->delete();

        return response()->json(null, 204);
    }

    public function markAsRead(Request $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('view', $announcement);

        $user = $request->user();
        AnnouncementRead::firstOrCreate([
            'announcement_id' => $announcement->id,
            'student_id' => $user->id,
        ], [
            'read_at' => now(),
        ]);

        return response()->json([
            'message' => 'Announcement marked as read.',
        ]);
    }
}
