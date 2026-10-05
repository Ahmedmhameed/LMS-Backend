<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubmissionResource;
use App\Models\Submission;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('admin');

        $query = Submission::with(['student', 'assignment.course'])
            ->withCount('answers');

        if ($search = $request->query('search')) {
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($courseId = $request->query('course')) {
            $query->whereHas('assignment', function ($q) use ($courseId) {
                $q->where('course_id', $courseId);
            });
        }
        if ($assignmentId = $request->query('assignment')) {
            $query->where('assignment_id', $assignmentId);
        }

        $sort = $request->query('sort', 'submitted_at');
        $dir = $request->query('dir', 'desc');
        $allowedSorts = ['submitted_at', 'status', 'total_score', 'student_name'];
        
        if (in_array($sort, $allowedSorts)) {
            if ($sort === 'student_name') {
                $query->join('users', 'submissions.student_id', '=', 'users.id')
                      ->orderBy('users.name', $dir === 'asc' ? 'asc' : 'desc')
                      ->select('submissions.*');
            } else {
                $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
            }
        } else {
            $query->latest('submitted_at');
        }

        if ($request->has('page')) {
            return SubmissionResource::collection($query->paginate($request->query('per_page', 15)));
        }

        return SubmissionResource::collection($query->get());
    }

    public function bulkRelease(Request $request)
    {
        $this->authorize('admin');

        $validated = $request->validate([
            'submission_ids' => ['required', 'array'],
            'submission_ids.*' => ['integer', 'exists:submissions,id'],
        ]);

        Submission::whereIn('id', $validated['submission_ids'])
            ->where('status', 'graded')
            ->update(['status' => 'released']);

        return response()->json([
            'message' => 'Submissions released successfully.',
        ]);
    }
}
