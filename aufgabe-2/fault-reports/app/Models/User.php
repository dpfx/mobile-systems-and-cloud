<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An account. Firebase Authentication checks the password; this row only holds
 * the Firebase user ID, the email, the role and the approval status.
 *
 * role and status are not fillable, so no request can set them; only the
 * artisan commands and the approval workflow change them.
 */
#[Fillable(['firebase_uid', 'email'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * New accounts are reporters waiting for approval (decision 3a).
     */
    protected $attributes = [
        'role' => UserRole::Reporter->value,
        'status' => UserStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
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
}
