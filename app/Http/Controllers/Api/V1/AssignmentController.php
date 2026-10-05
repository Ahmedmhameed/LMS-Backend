<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\AttachQuestionRequest;
use App\Http\Controllers\FormRequests\StoreAssignmentRequest;
use App\Http\Controllers\FormRequests\UpdateAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Services\Assignment\AssignmentService;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(protected AssignmentService $assignmentService) {}

    public function index(Request $request, Course $course)
    {
        $this->authorize('view', $course);

        $user = $request->user();
        
        $query = $course->assignments()
            ->withCount(['questions', 'submissions']);

        if (! $user->hasRole('teacher') && ! $user->hasRole('admin')) {
            $query->where('status', AssignmentStatus::Published->value);
        }

        if ($user->hasRole('admin')) {
            if ($search = $request->query('search')) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }
            if ($status = $request->query('status')) {
                $query->where('status', $status);
            }
            if ($releaseMode = $request->query('release_mode')) {
                $query->where('release_mode', $releaseMode);
            }

            $sort = $request->query('sort', 'created_at');
            $dir = $request->query('dir', 'desc');
            $allowedSorts = ['title', 'status', 'created_at', 'due_at', 'questions_count', 'submissions_count'];
            
            if (in_array($sort, $allowedSorts)) {
                $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
            } else {
                $query->latest();
            }

            if ($request->has('page')) {
                return AssignmentResource::collection($query->paginate($request->query('per_page', 15)));
            }
        } else {
            $query->latest();
        }

        return AssignmentResource::collection($query->get());
    }

    public function studentIndex(Request $request)
    {
        $user = $request->user();

        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->where('status', AssignmentStatus::Published->value)
            ->withCount(['questions', 'submissions'])
            ->latest()
            ->get();

        return AssignmentResource::collection($assignments);
    }

    public function teacherIndex(Request $request)
    {
        $user = $request->user();

        $query = Assignment::query()
            ->with(['course'])
            ->withCount(['questions', 'submissions']);

        if (! $user->hasRole('admin')) {
            $query->where('teacher_id', $user->id)
                  ->latest();
            return AssignmentResource::collection($query->get());
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($courseId = $request->query('course')) {
            $query->where('course_id', $courseId);
        }
        if ($releaseMode = $request->query('release_mode')) {
            $query->where('release_mode', $releaseMode);
        }
        if ($teacherId = $request->query('teacher')) {
            $query->whereHas('course', function ($q) use ($teacherId) {
                $q->where('teacher_id', $teacherId);
            });
        }
        
        $dueWindow = $request->query('due_window');
        if ($dueWindow === 'past') {
            $query->where('due_at', '<', now());
        } elseif ($dueWindow === 'upcoming') {
            $query->where('due_at', '>=', now());
        } elseif ($dueWindow === 'none') {
            $query->whereNull('due_at');
        }

        $sort = $request->query('sort', 'created_at');
        $dir = $request->query('dir', 'desc');
        $allowedSorts = ['title', 'status', 'created_at', 'due_at', 'questions_count', 'submissions_count'];
        
        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        if ($request->has('page')) {
            return AssignmentResource::collection($query->paginate($request->query('per_page', 15)));
        }

        return AssignmentResource::collection($query->get());
    }

    public function store(StoreAssignmentRequest $request, Course $course)
    {
        $this->authorize('create', [Assignment::class, $course]);

        $assignment = $this->assignmentService->create(
            $course,
            $request->validated(),
            $request->user()
        );

        return (new AssignmentResource($assignment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Assignment $assignment)
    {
        $this->authorize('view', $assignment);

        $assignment->load([
            'course',
            'questions.topic',
            'submissions' => fn ($q) => $q->with(['student', 'answers'])->latest(),
        ]);

        return new AssignmentResource($assignment);
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        $this->authorize('update', $assignment);

        $assignment = $this->assignmentService->update($assignment, $request->validated());

        return new AssignmentResource($assignment);
    }

    public function publish(Assignment $assignment)
    {
        $this->authorize('publish', $assignment);

        $this->assignmentService->publish($assignment);

        return (new AssignmentResource($assignment))
            ->additional(['message' => 'Assignment published successfully.']);
    }

    public function attachQuestion(AttachQuestionRequest $request, Assignment $assignment)
    {
        $validated = $request->validated();

        $this->assignmentService->attachQuestion(
            $assignment,
            $validated['question_id'],
            $validated['points_override'] ?? null
        );

        return (new AssignmentResource($assignment->load('questions')))
            ->additional(['message' => 'Question attached.']);
    }

    public function detachQuestion(Assignment $assignment, Question $question)
    {
        $this->authorize('update', $assignment);

        $this->assignmentService->detachQuestion($assignment, $question);

        return response()->noContent();
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorize('delete', $assignment);

        $this->assignmentService->delete($assignment);

        return response()->noContent();
    }
}
