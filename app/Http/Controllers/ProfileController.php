<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyProfileRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function __construct(protected SettingsService $settingsService) {}

    public function edit()
    {
        $user = request()->user();
        $this->authorize('view', $user);

        $user->load('profile');

        return view('dashboard.settings', compact('user'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('view', $user);

        $this->settingsService->updateProfile($user, $request);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('view', $user);

        $this->settingsService->updatePassword($user, $request);

        return back()->with('status', 'Password updated successfully.');
    }

    public function destroy(DestroyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('view', $user);

        $this->settingsService->deleteAccount($user);

        return redirect('/')->with('status', 'Your account has been deleted.');
    }
}
