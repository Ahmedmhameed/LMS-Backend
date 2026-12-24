<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'last_activity'])]
#[Hidden(['password', 'remember_token'])]
/**
 * @property-read UserProfile|null $profile
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @param Builder<User> $query */
    #[Scope]
    protected function matchingNameOrEmail(Builder $query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $query) => $query
            ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]));
    }

    /**
     * @param  Builder<User>  $query
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filterAdminDirectory(Builder $query, array $filters): void
    {
        $role = $filters['role'] ?? null;
        if (in_array($role, ['admin', 'teacher', 'student'], true)) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        if (($filters['status'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['status'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        if ($from = $filters['from'] ?? null) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $filters['to'] ?? null) {
            $query->whereDate('created_at', '<=', $to);
        }
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    /** @return BelongsToMany<Course, $this> */
    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_user');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class, 'student_id');
    }

    public function reviewedAnswers()
    {
        return $this->hasMany(Answer::class, 'reviewed_by');
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')->withTimestamps();
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function blocks()
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blockedBy()
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }
}
