<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records the user's last activity timestamp so the admin "Active Admins"
 * stat can reflect who is genuinely online. Only touches the row at
 * most once per minute to avoid hammering the database on every request.
 */
class TrackLastActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() instanceof User) {
            $user = $request->user();

            if (
                $user->last_activity === null
                || $user->last_activity < (time() - 60)
            ) {
                $user->last_activity = time();
                $user->saveQuietly();
            }
        }

        return $next($request);
    }
}
