<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\StoreCourseRequest;
use App\Http\Controllers\FormRequests\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);

        $user = $request->user();

        if ($user->hasRole('admin')) {
            $query = Course::with('teacher')
                ->withCount(['students', 'assignments', 'topics']);

            if ($search = $request->query('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            if ($teacherId = $request->query('teacher')) {
                $query->where('teacher_id', $teacherId);
            }

            if ($request->has('no_teacher')) {
                $query->whereNull('teacher_id');
            }

            if ($releaseMode = $request->query('release_mode')) {
                $query->where('release_mode', $releaseMode);
            }

            if ($status = $request->query('status')) {
                $query->where('status', $status);
            }

            $sort = $request->query('sort', 'created_at');
            $dir = $request->query('dir', 'desc');
            $allowedSorts = ['name', 'status', 'created_at', 'students_count', 'assignments_count'];

            if (in_array($sort, $allowedSorts)) {
                $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
            } else {
                $query->latest();
            }

            if ($request->has('page')) {
                return CourseResource::collection($query->paginate($request->query('per_page', 15)));
            }

            return CourseResource::collection($query->get());
        } elseif ($user->hasRole('teacher')) {
            $courses = Course::where('teacher_id', $user->id)
                ->withCount(['students', 'assignments', 'topics'])
                ->latest()
                ->get();
        } else {
            // Students: return all public courses for discovery
            $courses = Course::where('visibility', 'public')
                ->select('courses.*')
                ->addSelect(['user_enrollment_status' => DB::table('course_user')
                    ->select('status')
                    ->whereColumn('course_id', 'courses.id')
                    ->where('user_id', $user->id)
                    ->limit(1),
                ])
                ->withCount(['assignments', 'topics'])
                ->with('teacher')
                ->get();
        }

        return CourseResource::collection($courses);
    }

    public function studentIndex(Request $request)
    {
        $user = $request->user();

        $this->authorize('viewAny', Course::class);

        $courses = $user->enrolledCourses()
            ->withPivot('status')
            ->withCount(['assignments', 'topics'])
            ->with('teacher')
            ->latest()
            ->get();

        return CourseResource::collection($courses);
    }

    public function teacherIndex(Request $request)
    {
        $user = $request->user();

        $this->authorize('viewAny', Course::class);

        $courses = Course::where('teacher_id', $user->id)
            ->withCount(['students', 'assignments', 'topics'])
            ->latest()
            ->get();

        return CourseResource::collection($courses);
    }

    public function store(StoreCourseRequest $request)
    {
        $this->authorize('create', Course::class);

        $validated = $request->validated();
        $teacherId = $validated['teacher_id'] ?? $request->user()->id;
        $this->authorize('assignTeacher', [Course::class, (int) $teacherId]);

        $course = Course::create(array_merge($validated, ['teacher_id' => $teacherId]));

        return (new CourseResource($course))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $course->load([
            'topics' => fn ($q) => $q->withCount('questions'),
            'assignments' => fn ($q) => $q->withCount('questions', 'submissions'),
            'students',
        ])->loadCount(['students', 'topics', 'assignments']);

        return new CourseResource($course);
    }

    public function update(UpdateCourseRequest $request, Course $course)
    {
        $this->authorize('update', $course);

        $validated = $request->validated();
        if (array_key_exists('teacher_id', $validated)) {
            $this->authorize('assignTeacher', [Course::class, (int) $validated['teacher_id']]);
        }

        $course->update($validated);

        return new CourseResource($course);
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);

        $hasAnswers = $course->topics()
            ->whereHas('questions.answers')
            ->exists();

        if ($hasAnswers) {
            return response()->json([
                'message' => "Can't delete a course with existing student answers. Archive it instead.",
            ], 409);
        }

        $course->delete();

        return response()->noContent();
    }

    public function publish(Course $course)
    {
        $this->authorize('update', $course);

        $course->update([
            'status' => 'published',
            'published_at' => $course->published_at ?? now(),
        ]);

        return new CourseResource($course);
    }

    public function unpublish(Course $course)
    {
        $this->authorize('update', $course);

        $course->update([
            'status' => 'draft',
        ]);

        return new CourseResource($course);
    }

    public function archive(Course $course)
    {
        $this->authorize('update', $course);

        $course->update([
            'status' => 'archived',
            'archived_at' => now(),
        ]);

        return new CourseResource($course);
    }

    public function restore(Course $course)
    {
        $this->authorize('update', $course);

        $course->update([
            'status' => 'published',
            'archived_at' => null,
        ]);

        return new CourseResource($course);
    }
}
