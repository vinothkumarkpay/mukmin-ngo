<?php

namespace App\Console\Commands;

use App\Models\ReachingStarsSetting;
use App\Services\Welfare\ReachingStarsSync;
use App\Services\Welfare\ReachingStarsSyncException;
use Illuminate\Console\Command;

class SyncReachingStars extends Command
{
    protected $signature = 'reaching-stars:sync';

    protected $description = 'Download Reaching For The Stars Google Form responses into the admin dashboard';

    public function handle(ReachingStarsSync $sync): int
    {
        $setting = ReachingStarsSetting::current();

        if (! filled($setting->resolvedSpreadsheetId())) {
            $this->info('No Reaching For The Stars response spreadsheet is configured.');

            return 0;
        }

        try {
            $this->info($sync->pullFromGoogle()->summary());

            return 0;
        } catch (ReachingStarsSyncException $e) {
            $this->error($e->getMessage());

            return 1;
        }
    }
}
