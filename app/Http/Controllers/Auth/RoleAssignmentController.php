<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleAssignmentController
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = Auth::user();
        $user->syncRoles($request->role);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLogName('USER')
            ->withProperties(['role' => $request->role])
            ->log('role_assigned');

        return redirect()->route('dashboard');
    }
}
