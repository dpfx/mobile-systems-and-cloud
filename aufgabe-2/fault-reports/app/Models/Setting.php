<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * App-wide settings, one row per setting, kept in the database so they can be
 * changed without a new deployment (decision 5c). For now there is one: the
 * kill switch for the AI suggestion (php artisan ai:on / ai:off). A missing
 * row means "off", so a fresh copy of the app makes no AI calls.
 *
 * Upgrade path: if real feature flags are needed later (per person, or a
 * gradual rollout), Laravel Pennant is Laravel's official package for that.
 */
#[Fillable(['name', 'value'])]
class Setting extends Model
{
    // The setting's name is the key; there is no numeric ID.
    protected $primaryKey = 'name';

    public $incrementing = false;

    protected $keyType = 'string';

    private const AI_SUGGESTIONS = 'ai_suggestions';

    public static function aiEnabled(): bool
    {
        return self::find(self::AI_SUGGESTIONS)?->value === 'on';
    }

    public static function setAiEnabled(bool $enabled): void
    {
        self::updateOrCreate(['name' => self::AI_SUGGESTIONS], ['value' => $enabled ? 'on' : 'off']);

        Log::info('AI suggestions switched '.($enabled ? 'on' : 'off'));
    }
}
