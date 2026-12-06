<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An account. Firebase Authentication checks the password; this row only holds
 * the Firebase user ID, the email (and whether Firebase verified it), the role
 * and the approval status.
 *
 * role, status and email_verified are not fillable, so no request can set
 * them; only the sign-in (email_verified), the artisan commands and the
 * approval workflow change them.
 */
#[Fillable(['firebase_uid', 'email'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * New accounts are reporters waiting for approval: anyone can register,
     * but only approved accounts can use the app.
     */
    protected $attributes = [
        'role' => UserRole::Reporter->value,
        'status' => UserStatus::Pending->value,
        'email_verified' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'email_verified' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FaultReport, $this>
     */
    public function faultReports(): HasMany
    {
        return $this->hasMany(FaultReport::class);
    }

    public function isFacility(): bool
    {
        return $this->role === UserRole::Facility;
    }

    public function isApproved(): bool
    {
        return $this->status === UserStatus::Approved;
    }

    /**
     * Registrations the facility team decides in the app: pending reporters,
     * used as User::awaitingApproval(). A pending facility-team account is the
     * operator's matter (artisan), so it is left out (review R1).
     *
     * @param  Builder<User>  $query
     */
    public function scopeAwaitingApproval(Builder $query): void
    {
        $query->where('status', UserStatus::Pending)->where('role', UserRole::Reporter);
    }
}
