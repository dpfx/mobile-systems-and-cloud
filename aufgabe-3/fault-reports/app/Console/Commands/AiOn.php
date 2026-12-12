<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

/**
 * Admin task: switches the AI priority suggestion on (kill switch, decision 5c).
 */
class AiOn extends Command
{
    protected $signature = 'ai:on';

    protected $description = 'Switch the AI priority suggestion on';

    public function handle(): int
    {
        Setting::setAiEnabled(true);
        $this->info('AI suggestions are on.');

        return self::SUCCESS;
    }
}
