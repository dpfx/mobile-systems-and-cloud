<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

/**
 * Admin task: switches the AI priority suggestion off (kill switch, decision
 * 5c), e.g. when costs rise or the AI service misbehaves. The form keeps
 * working; people choose the priority themselves.
 */
class AiOff extends Command
{
    protected $signature = 'ai:off';

    protected $description = 'Switch the AI priority suggestion off';

    public function handle(): int
    {
        Setting::setAiEnabled(false);
        $this->info('AI suggestions are off.');

        return self::SUCCESS;
    }
}
