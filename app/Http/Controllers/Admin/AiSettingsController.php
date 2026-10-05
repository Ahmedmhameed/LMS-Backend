<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGradingLog;
use App\Models\Setting;
use App\Services\AI\AIGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class AiSettingsController extends Controller
{
    public function edit(AIGatewayService $aiGateway)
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

        $logs = AiGradingLog::query()
            ->where('created_at', '>=', now()->subHours(24))
            ->get(['created_at', 'input_tokens', 'output_tokens']);

        $tokenTrend = collect(range(23, 0))
            ->map(fn ($i) => now()->subHours($i)->startOfHour())
            ->map(function (Carbon $hour) use ($logs) {
                $bucket = $logs->filter(
                    fn (AiGradingLog $log) => $log->created_at->format('Y-m-d H') === $hour->format('Y-m-d H')
                );

                return [
                    'label' => $hour->format('ga'),
                    'input' => (int) $bucket->sum('input_tokens'),
                    'output' => (int) $bucket->sum('output_tokens'),
                ];
            })
            ->all();

        return view('dashboard.admin.ai-settings', [
            'models' => config('ai.models'),
            'values' => $values,
            'health' => $health,
            'tokenTrend' => $tokenTrend,
        ]);
    }

    public function update(Request $request, AIGatewayService $aiGateway)
    {
        $this->authorize('admin');

        $modelKeys = implode(',', array_keys(config('ai.models')));

        $validated = $request->validate([
            'primary_model' => "required|string|in:$modelKeys",
            'fallback_model' => "required|string|in:$modelKeys",
            'timeout_ms' => 'required|integer|min:500|max:120000',
            'max_retries' => 'required|integer|min:1|max:10',
            'token_limit' => 'required|integer|min:1|max:128000',
            'temperature' => 'required|numeric|min:0|max:2',
            'auto_release' => 'nullable|boolean',
            'review_required' => 'nullable|boolean',
        ]);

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

        return redirect()->route('admin.ai-settings.edit')
            ->with('status', 'AI configuration deployed successfully.');
    }
}
