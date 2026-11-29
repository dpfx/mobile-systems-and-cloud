<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'location',
    'description',
    'reporter_name',
    'reporter_email',
    'priority',
    'ai_priority',
    'ai_reason',
])]
class FaultReport extends Model
{
    /**
     * The allowed priority values, used for validation and in the form.
     */
    public const PRIORITIES = ['high', 'medium', 'low'];
}
