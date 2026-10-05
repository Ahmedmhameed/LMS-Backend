<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use App\Services\Enrollment\EnrollmentService;
use Illuminate\Http\Request;

class CourseEnrollmentController extends Controller
{
    public function __construct(protected EnrollmentService $enrollmentService) {}

    public function store(Request $request, Course $course)
    {
        $this->authorize('manageEnrollment', $course);

        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $student = User::findOrFail($request->user_id);

        $this->enrollmentService->enroll($course, $student);

        return back()->with('status', 'Student enrolled successfully.');
    }

    public function destroy(Request $request, Course $course, User $user)
    {
        $this->authorize('manageEnrollment', $course);

        $this->enrollmentService->unenroll($course, $user);

        return back()->with('status', 'Student unenrolled successfully.');
    }
}
