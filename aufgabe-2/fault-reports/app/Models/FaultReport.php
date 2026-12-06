<?php

namespace App\Models;

use Database\Factories\FaultReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * user_id is not fillable: a report is always created through the signed-in
 * user's relation ($user->faultReports()->create(...)), never from form input.
 */
#[Fillable([
    'title',
    'location',
    'description',
    'priority',
    'ai_priority',
    'ai_reason',
])]
class FaultReport extends Model
{
    /** @use HasFactory<FaultReportFactory> */
    use HasFactory;

    /**
     * The allowed priority values, used for validation and in the form.
     */
    public const PRIORITIES = ['high', 'medium', 'low'];

    /**
     * The account that reported the fault.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
