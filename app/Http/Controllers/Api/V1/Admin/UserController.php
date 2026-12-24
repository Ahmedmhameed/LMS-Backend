<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FormRequests\UpdateUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\Admin\Exports\UsersCsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    /**
     * Apply the role / status filters shared by the index listing.
     */
    private function filteredUsers(Request $request): Builder
    {
        $query = User::query()->with('roles');

        if (in_array($request->query('role'), ['admin', 'teacher', 'student'], true)) {
            $role = $request->query('role');
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        if ($request->query('status') === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif ($request->query('status') === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        $users = $this->filteredUsers($request)
            ->matchingNameOrEmail($search)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return AdminUserResource::collection($users);
    }

    public function show(Request $request, User $user)
    {
        $this->authorize('viewAny', User::class);

        return new AdminUserResource($user->load('roles'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $this->authorize('update', $user);

        $user->update($request->validated());

        return (new AdminUserResource($user->load('roles')))
            ->additional(['message' => 'User updated successfully.']);
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $user->delete();

        return response()->noContent();
    }

    public function export(Request $request, UsersCsvExport $export): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return $export->export($request->query(), $search);
    }
}
