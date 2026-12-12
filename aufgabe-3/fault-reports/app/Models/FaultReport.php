<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\ReportStatus;
use Database\Factories\FaultReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * user_id is not fillable: a report is always created through the signed-in
 * user's relation ($user->faultReports()->make(...)), never from form input.
 * priority and status are not fillable either: only the facility team's update
 * action sets them (finding Q2). Nor are the AI fields: store() sets them from
 * the suggestion kept in the session, never from form input (AI-S7).
 */
#[Fillable([
    'title',
    'location',
    'description',
    'reported_priority',
])]
class FaultReport extends Model
{
    /** @use HasFactory<FaultReportFactory> */
    use HasFactory;

    /**
     * The longest texts a report may have, in characters (decision 4a):
     * enough to describe a fault, and they keep each AI request small (finding
     * S2). Used by the validation and by the form.
     */
    public const MAX_TITLE_LENGTH = 100;

    public const MAX_LOCATION_LENGTH = 100;

    public const MAX_DESCRIPTION_LENGTH = 1000;

    /**
     * Reports per page in the list (finding A5); Laravel's paginate() uses it.
     */
    protected $perPage = 25;

    /**
     * New reports are open, as the database default says too.
     */
    protected $attributes = [
        'status' => ReportStatus::Open->value,
    ];

    /**
     * The priorities and the status are read as enums (finding Q3).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reported_priority' => Priority::class,
            'ai_priority' => Priority::class,
            'priority' => Priority::class,
            'status' => ReportStatus::class,
        ];
    }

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
