<?php

namespace App\Policies;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see a report (finding S1) and who may triage it (finding Q2).
 * Laravel finds this policy by its name.
 */
class FaultReportPolicy
{
    /**
     * The facility team sees every report, a reporter only their own; anyone
     * else gets 404. The route binding in AppServiceProvider already looks
     * reports up only among those the person may see, so this policy is the
     * second line of defence, e.g. if a new route forgets that binding.
     */
    public function view(User $user, FaultReport $report): Response
    {
        if ($user->isFacility() || $report->user_id === $user->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Only the facility team sets the final priority and the status (finding
     * Q2). A reporter sees their own report but can't change these (403).
     */
    public function update(User $user, FaultReport $report): bool
    {
        return $user->isFacility();
    }
}
