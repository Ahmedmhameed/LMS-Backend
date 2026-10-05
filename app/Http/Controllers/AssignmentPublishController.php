<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Services\Assignment\AssignmentService;

class AssignmentPublishController extends Controller
{
    public function __construct(protected AssignmentService $assignmentService) {}

    public function store(Assignment $assignment)
    {
        $this->authorize('publish', $assignment);

        $this->assignmentService->publish($assignment);

        return back()->with('status', 'Assignment published successfully.');
    }
}
