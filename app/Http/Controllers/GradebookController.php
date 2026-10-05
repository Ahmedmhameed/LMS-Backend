<?php

namespace App\Http\Controllers;

use App\Models\Assignment;

class GradebookController extends Controller
{
    public function index(Assignment $assignment)
    {
        $this->authorize('viewAllForAssignment', $assignment);

        $submissions = $assignment->submissions()->with('student')->get();

        return view('dashboard.teacher.submissions', compact('assignment', 'submissions'));
    }
}
