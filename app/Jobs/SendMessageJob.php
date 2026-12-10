<?php

namespace App\Jobs;

use App\Models\Institute;
use App\Models\MessageLog;
use App\Services\Sms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $logId, public int $instituteId)
    {
    }

    public function handle(): void
    {
        $inst = Institute::find($this->instituteId);
        app(\App\Support\Tenant::class)->set($inst);
        $log = MessageLog::find($this->logId);
        if ($log && $log->status === 'queued') {
            Sms::deliver($log);
        }
    }
}
