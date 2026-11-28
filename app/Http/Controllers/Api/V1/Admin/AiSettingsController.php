<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\UpdateAiSettingsRequest;
use App\Models\Setting;
use App\Services\AI\AiCredentials;
use App\Services\AI\AIGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AiSettingsController extends Controller
{
    private const SETTINGS = ['primary_model', 'fallback_model', 'timeout_ms', 'max_retries', 'token_limit', 'temperature', 'grading_mode'];

    public function show(AiCredentials $credentials)
    {
        $this->authorize('admin');

        $values = $this->settings();
        $provider = config("ai.models.{$values['primary_model']}.provider", 'openai');

        return response()->json([
            'data' => $values + ['credentials' => $credentials->status($provider)],
            'models' => config('ai.models'),
            'health' => Cache::get('ai_gateway_health'),
        ]);
    }

    public function update(UpdateAiSettingsRequest $request, AiCredentials $credentials)
    {
        $this->authorize('admin');

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request, $credentials): void {
            foreach (self::SETTINGS as $setting) {
                if (array_key_exists($setting, $validated)) {
                    Setting::set('ai.'.$setting, $validated[$setting]);
                }
            }
            if (isset($validated['auto_release']) || isset($validated['review_required'])) {
                $autoRelease = $validated['auto_release'] ?? ! $validated['review_required'];
                Setting::set('ai.grading_mode', $autoRelease ? 'auto_release' : 'review_required');
            }
            foreach (['api_key', 'base_url'] as $field) {
                if (isset($validated[$field]) && $validated[$field] !== '') {
                    $credentials->store($field, $validated[$field], $request->user());
                }
            }
        });

        app()->forgetInstance(AIGatewayService::class);
        Cache::forget('ai_gateway_health');

        return response()->json([
            'message' => 'AI configuration deployed successfully.',
            'data' => $this->settings(),
        ]);
    }

    public function deleteCredential(Request $request, AiCredentials $credentials, string $credential)
    {
        $this->authorize('admin');
        $credentials->delete(str_replace('-', '_', $credential), $request->user());
        Cache::forget('ai_gateway_health');

        return response()->noContent();
    }

    public function testConnection(AIGatewayService $gateway)
    {
        $this->authorize('admin');
        $result = $gateway->testConnection();
        Cache::put('ai_gateway_health', [
            'healthy' => $result['ok'],
            'latency_ms' => $result['latency_ms'],
            'error' => $result['ok'] ? null : ($result['status'] === 412 ? AiCredentials::NOT_CONFIGURED : 'The AI service is temporarily unavailable.'),
        ], 60);

        return response()->json($result);
    }

    private function settings(): array
    {
        $values = [];
        foreach (self::SETTINGS as $setting) {
            $values[$setting] = Setting::get('ai.'.$setting, config('ai.defaults.'.$setting));
        }

        return $values;
    }
}
