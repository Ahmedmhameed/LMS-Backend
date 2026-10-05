<?php

namespace App\Services;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SettingsService
{
    /**
     * Update the authenticated user's general profile and optional profile fields.
     */
    public function updateProfile(User $user, UpdateProfileRequest $request): void
    {
        DB::transaction(function () use ($user, $request): void {
            $user->forceFill($request->safe()->only(['name', 'email']))->save();

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                $request->safe()->only(['avatar', 'institution', 'department', 'bio'])
            );
        });
    }

    /**
     * Update the authenticated user's password after verifying the current one.
     */
    public function updatePassword(User $user, UpdatePasswordRequest $request): void
    {
        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();
    }

    /**
     * Permanently delete the user's account after re-verifying their password.
     */
    public function deleteAccount(User $user): void
    {
        Auth::guard('web')->logout();

        DB::transaction(function () use ($user): void {
            $user->delete();
        });
    }
}
