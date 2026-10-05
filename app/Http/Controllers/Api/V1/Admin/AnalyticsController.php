<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminAnalyticsResource;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(protected AnalyticsService $analyticsService) {}

    public function index(Request $request)
    {
        $this->authorize('admin');

        $payload = $this->analyticsService->build($request->query());

        return (new AdminAnalyticsResource($payload))
            ->additional([
                'courses' => $payload['courses'],
            ]);
    }
}
