<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\UpdateAiSettingsRequest;
use App\Models\Setting;
use App\Services\AI\AIGatewayService;
use Illuminate\Support\Facades\Cache;

class AiSettingsController extends Controller
{
    public function show(AIGatewayService $aiGateway)
    {
        $this->authorize('admin');

        $health = Cache::remember('ai_gateway_health', 60, fn () => $aiGateway->healthCheck());

        $values = [
            'primary_model' => Setting::get('ai.primary_model', config('ai.defaults.primary_model')),
            'fallback_model' => Setting::get('ai.fallback_model', config('ai.defaults.fallback_model')),
            'timeout_ms' => Setting::get('ai.timeout_ms', config('ai.defaults.timeout_ms')),
            'max_retries' => Setting::get('ai.max_retries', config('ai.defaults.max_retries')),
            'token_limit' => Setting::get('ai.token_limit', config('ai.defaults.token_limit')),
            'temperature' => Setting::get('ai.temperature', config('ai.defaults.temperature')),
            'grading_mode' => Setting::get('ai.grading_mode', config('ai.defaults.grading_mode')),
        ];

        return response()->json([
            'data' => $values,
            'models' => config('ai.models'),
            'health' => $health,
        ]);
    }

    public function update(UpdateAiSettingsRequest $request, AIGatewayService $aiGateway)
    {
        $this->authorize('admin');

        $validated = $request->validated();

        $gradingMode = $request->boolean('auto_release') ? 'auto_release' : 'review_required';

        Setting::set('ai.primary_model', $validated['primary_model']);
        Setting::set('ai.fallback_model', $validated['fallback_model']);
        Setting::set('ai.timeout_ms', $validated['timeout_ms']);
        Setting::set('ai.max_retries', $validated['max_retries']);
        Setting::set('ai.token_limit', $validated['token_limit']);
        Setting::set('ai.temperature', $validated['temperature']);
        Setting::set('ai.grading_mode', $gradingMode);

        // The gateway is a singleton bound from settings, so clear the
        // resolved instance so subsequent requests pick up new values.
        app()->forgetInstance(AIGatewayService::class);

        // Refresh the cached health snapshot against the new configuration.
        Cache::forget('ai_gateway_health');

        return response()->json([
            'message' => 'AI configuration deployed successfully.',
            'data' => [
                'primary_model' => $validated['primary_model'],
                'fallback_model' => $validated['fallback_model'],
                'grading_mode' => $gradingMode,
            ],
        ]);
    }
}
