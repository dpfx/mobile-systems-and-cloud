<?php

namespace App\Policies;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see a report (finding S1). Laravel finds this policy by its name.
 */
class FaultReportPolicy
{
    /**
     * The facility team sees every report, a reporter only their own. For
     * anyone else the report answers 404, as if it didn't exist, so guessing
     * IDs reveals nothing (AI review finding S3).
     */
    public function view(User $user, FaultReport $report): Response
    {
        if ($user->isFacility() || $report->user_id === $user->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
