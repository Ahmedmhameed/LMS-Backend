<?php

namespace App\Services\Messaging;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Validation\ValidationException;

class BlockService
{
    /**
     * Block a user.
     *
     * @param User $blocker
     * @param User $blocked
     * @return UserBlock
     */
    public function blockUser(User $blocker, User $blocked): UserBlock
    {
        if ($blocker->id === $blocked->id) {
            throw ValidationException::withMessages([
                'blocked_id' => 'You cannot block yourself.',
            ]);
        }

        return UserBlock::firstOrCreate([
            'blocker_id' => $blocker->id,
            'blocked_id' => $blocked->id,
        ]);
    }

    /**
     * Unblock a user.
     *
     * @param User $blocker
     * @param User $blocked
     * @return void
     */
    public function unblockUser(User $blocker, User $blocked): void
    {
        UserBlock::where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->delete();
    }

    /**
     * Check if one user has blocked another.
     *
     * @param User $blocker
     * @param User $blocked
     * @return bool
     */
    public function isBlocked(User $blocker, User $blocked): bool
    {
        return UserBlock::where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->exists();
    }

    /**
     * Check if a block relationship exists in either direction between two users.
     */
    public function isBlockedEitherWay(User $userA, User $userB): bool
    {
        return UserBlock::where(function ($q) use ($userA, $userB) {
            $q->where('blocker_id', $userA->id)
              ->where('blocked_id', $userB->id);
        })->orWhere(function ($q) use ($userA, $userB) {
            $q->where('blocker_id', $userB->id)
              ->where('blocked_id', $userA->id);
        })->exists();
    }
}
