<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Institute;
use App\Models\Student;
use App\Services\Sms;
use Illuminate\Console\Command;

class BirthdayWishes extends Command
{
    protected $signature = 'school:birthday-wishes';
    protected $description = 'Send automatic birthday SMS for every institute that enabled it';

    public function handle(): int
    {
        $total = 0;
        foreach (Institute::where('status', 'active')->get() as $inst) {
            $total += static::sendFor($inst);
        }
        $this->info("Queued {$total} birthday SMS.");
        return self::SUCCESS;
    }

    public static function sendFor(Institute $inst, bool $force = false): int
    {
        app(\App\Support\Tenant::class)->set($inst);
        $cfg = $inst->setting('birthday', []);
        if (! $force && empty($cfg['students']) && empty($cfg['staff'])) {
            return 0;
        }
        $md = now()->format('m-d');
        $tpl = $cfg['template'] ?? 'Happy Birthday {name}! Best wishes from {institute}.';
        $recipients = [];
        if (! empty($cfg['students'])) {
            foreach (Student::with('guardian')->where('status', 'active')->whereNotNull('dob')->get() as $s) {
                if (substr((string) $s->dob, 5, 5) === $md) {
                    $recipients[] = ['phone' => $s->phone ?: $s->guardian?->primaryPhone(), 'name' => $s->name, 'message' => Sms::fill($tpl, ['name' => $s->name])];
                }
            }
        }
        if (! empty($cfg['staff'])) {
            foreach (Employee::where('status', 'active')->whereNotNull('dob')->get() as $e) {
                if (substr((string) $e->dob, 5, 5) === $md) {
                    $recipients[] = ['phone' => $e->phone, 'name' => $e->name, 'message' => Sms::fill($tpl, ['name' => $e->name])];
                }
            }
        }
        if (! $recipients) {
            return 0;
        }
        // never send twice on the same day
        $already = \App\Models\MessageLog::where('purpose', 'birthday')->whereDate('created_at', now()->toDateString())->pluck('recipient')->all();
        $recipients = array_values(array_filter($recipients, fn ($r) => ! in_array(Sms::normalize($r['phone']), $already, true)));
        [$q] = Sms::queue($recipients, null, 'birthday');
        return $q;
    }
}
