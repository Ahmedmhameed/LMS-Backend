<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Calendar\CalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __construct(
        protected CalendarService $calendarService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $events = $this->calendarService->getEventsForUser(
            $request->user(),
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            isset($validated['course_id']) ? (int) $validated['course_id'] : null
        );

        return response()->json([
            'data' => $events,
        ]);
    }
}
