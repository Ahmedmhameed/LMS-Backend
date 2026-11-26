<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    /**
     * Apply the role / status / date-range filters shared by index() and
     * export() so both read from the same filtered result set.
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

        if ($request->query('from')) {
            $query->whereDate('created_at', '>=', $request->query('from'));
        }

        if ($request->query('to')) {
            $query->whereDate('created_at', '<=', $request->query('to'));
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = $this->filteredUsers($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Real header stats — derived from the database, not hardcoded.
        $activeUsers = User::whereNotNull('email_verified_at')->count();
        $teacherCount = User::role('teacher')->count();

        // Real monthly registration counts for the last 7 months.
        $growth = $this->monthlyGrowth();

        $roleStyles = [
            'admin' => 'bg-primary-container/10 text-primary border-primary-container/20',
            'teacher' => 'bg-tertiary-container/10 text-tertiary border-tertiary-container/20',
            'student' => 'bg-secondary-container/10 text-secondary border-secondary-container/20',
        ];

        return view('dashboard.admin.user-managment', compact(
            'users', 'activeUsers', 'teacherCount', 'growth', 'roleStyles'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        $users = $this->filteredUsers($request)
            ->matchingNameOrEmail($search)
            ->with('roles')
            ->orderBy('name')
            ->get();

        $fileName = 'users-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Name', 'Email', 'Roles', 'Status', 'Joined']);

            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->name,
                    $user->email,
                    $user->roles->pluck('name')->implode(', '),
                    $user->email_verified_at ? 'Verified' : 'Unverified',
                    $user->created_at->format('Y-m-d'),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function monthlyGrowth(): array
    {
        $start = Carbon::now()->subMonths(6)->startOfMonth();

        $counts = User::query()
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->groupBy(fn (User $user) => $user->created_at->format('Y-m'))
            ->map->count();

        return collect(range(6, 0))
            ->map(fn ($i) => Carbon::now()->subMonths($i)->startOfMonth())
            ->map(function (Carbon $month) use ($counts) {
                $key = $month->format('Y-m');

                return [
                    'label' => $month->format('M'),
                    'count' => (int) ($counts->get($key, 0)),
                ];
            })
            ->all();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
        ]);

        $user->update($validated);

        return back()->with('status', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return redirect()->route('admin.users.index');
    }
}
