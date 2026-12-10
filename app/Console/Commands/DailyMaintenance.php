<?php

namespace App\Console\Commands;

use App\Models\Institute;
use Illuminate\Console\Command;

class DailyMaintenance extends Command
{
    protected $signature = 'school:daily';
    protected $description = 'Daily housekeeping: close finished live classes, purge old logs';

    public function handle(): int
    {
        foreach (Institute::all() as $inst) {
            app(\App\Support\Tenant::class)->set($inst);
            \App\Models\LiveClass::where('status', 'scheduled')->where('start_at', '<', now()->subDay())->update(['status' => 'completed']);
        }
        \Illuminate\Support\Facades\DB::table('activity_logs')->where('created_at', '<', now()->subMonths(6))->delete();
        \Illuminate\Support\Facades\DB::table('device_commands')->where('status', '!=', 'pending')->where('created_at', '<', now()->subMonth())->delete();
        $this->info('Done');
        return self::SUCCESS;
    }
}
