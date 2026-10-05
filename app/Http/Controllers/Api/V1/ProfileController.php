<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load(['roles', 'profile']);

        return new UserResource($user);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'institution' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'string', 'max:1000'],
        ]);

        if (array_key_exists('name', $validated) && $validated['name']) {
            $user->update(['name' => $validated['name']]);
        }

        $profileKeys = ['institution', 'department', 'bio', 'avatar'];
        $hasProfileInput = false;
        foreach ($profileKeys as $key) {
            if (array_key_exists($key, $validated)) {
                $hasProfileInput = true;
                break;
            }
        }

        if ($hasProfileInput || $user->profile()->exists()) {
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'institution' => $validated['institution'] ?? $user->profile?->institution,
                    'department' => $validated['department'] ?? $user->profile?->department,
                    'bio' => $validated['bio'] ?? $user->profile?->bio,
                    'avatar' => $validated['avatar'] ?? $user->profile?->avatar,
                ]
            );
        }

        return new UserResource($user->fresh()->load(['roles', 'profile']));
    }
}
