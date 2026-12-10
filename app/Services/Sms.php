<?php

namespace App\Services;

use App\Jobs\SendMessageJob;
use App\Models\MessageLog;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * SMS & Email sending.
 * The SMS gateway is a generic HTTP API configured by the Super Admin, so any Bangladeshi provider
 * (BulkSMSBD, SSL Wireless, Alpha SMS, MiMSMS ...) can be used.
 */
class Sms
{
    public static function credits(string $message): int
    {
        $unicode = preg_match('/[^\x00-\x7F]/', $message);
        $len = mb_strlen($message);
        $per = $unicode ? 70 : 160;
        $multi = $unicode ? 67 : 153;
        return $len <= $per ? 1 : (int) ceil($len / $multi);
    }

    public static function normalize(?string $phone): ?string
    {
        $p = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($p, '880')) {
            $p = substr($p, 2);
        }
        if (strlen($p) === 10 && str_starts_with($p, '1')) {
            $p = '0'.$p;
        }
        return preg_match('/^01[3-9]\d{8}$/', $p) ? $p : null;
    }

    /**
     * Queue SMS to many recipients. $recipients = [['phone'=>..., 'name'=>..., 'message'=>...], ...]
     * Returns [queued, skipped]. Balance is reserved immediately.
     */
    public static function queue(array $recipients, ?int $campaignId = null, string $purpose = 'general'): array
    {
        $inst = tenant();
        $queued = 0;
        $skipped = 0;
        foreach ($recipients as $r) {
            $phone = static::normalize($r['phone'] ?? null);
            if (! $phone) {
                $skipped++;
                continue;
            }
            $credits = static::credits($r['message']);
            $inst->refresh();
            if ($inst->sms_balance < $credits) {
                MessageLog::create(['campaign_id' => $campaignId, 'channel' => 'sms', 'recipient' => $phone, 'name' => $r['name'] ?? null,
                    'message' => $r['message'], 'status' => 'failed', 'credits' => 0, 'response' => 'Insufficient SMS balance', 'purpose' => $purpose]);
                $skipped++;
                continue;
            }
            $inst->decrement('sms_balance', $credits);
            $log = MessageLog::create(['campaign_id' => $campaignId, 'channel' => 'sms', 'recipient' => $phone, 'name' => $r['name'] ?? null,
                'message' => $r['message'], 'status' => 'queued', 'credits' => $credits, 'purpose' => $purpose]);
            SendMessageJob::dispatch($log->id, $inst->id);
            $queued++;
        }
        return [$queued, $skipped];
    }

    public static function queueEmail(array $recipients, string $subject, ?int $campaignId = null, string $purpose = 'general'): array
    {
        $queued = 0;
        $skipped = 0;
        foreach ($recipients as $r) {
            if (! filter_var($r['email'] ?? null, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }
            $log = MessageLog::create(['campaign_id' => $campaignId, 'channel' => 'email', 'recipient' => $r['email'], 'name' => $r['name'] ?? null,
                'message' => $subject."\n\n".$r['message'], 'status' => 'queued', 'purpose' => $purpose]);
            SendMessageJob::dispatch($log->id, tid());
            $queued++;
        }
        return [$queued, $skipped];
    }

    /** Actually deliver one queued message (runs inside the queue worker). */
    public static function deliver(MessageLog $log): void
    {
        try {
            $log->channel === 'email' ? static::deliverEmail($log) : static::deliverSms($log);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 500)]);
        }
        if ($log->status === 'failed' && $log->channel === 'sms' && $log->credits > 0) {
            \App\Models\Institute::whereKey($log->institute_id)->increment('sms_balance', $log->credits);
            $log->update(['credits' => 0]);
        }
        if ($log->campaign_id) {
            $c = \App\Models\Campaign::withoutGlobalScopes()->find($log->campaign_id);
            if ($c) {
                $sent = MessageLog::withoutGlobalScopes()->where('campaign_id', $c->id)->where('status', 'sent')->count();
                $failed = MessageLog::withoutGlobalScopes()->where('campaign_id', $c->id)->where('status', 'failed')->count();
                $c->update(['sent' => $sent, 'failed' => $failed, 'status' => ($sent + $failed) >= $c->total ? 'completed' : 'sending']);
            }
        }
    }

    protected static function deliverSms(MessageLog $log): void
    {
        $url = PlatformSetting::get('sms_url');
        if (! $url) {
            $log->update(['status' => 'sent', 'sent_at' => now(), 'response' => 'LOG MODE (gateway not configured)']);
            return;
        }
        $params = [];
        parse_str((string) PlatformSetting::get('sms_params', ''), $params);
        $numberKey = PlatformSetting::get('sms_number_param', 'number');
        $messageKey = PlatformSetting::get('sms_message_param', 'message');
        $params[$numberKey] = '88'.$log->recipient;
        $params[$messageKey] = $log->message;
        $method = strtoupper(PlatformSetting::get('sms_method', 'POST'));
        $res = $method === 'GET' ? Http::timeout(20)->get($url, $params) : Http::timeout(20)->asForm()->post($url, $params);
        $body = mb_substr($res->body(), 0, 500);
        $success = PlatformSetting::get('sms_success', '');
        $ok = $res->successful() && ($success === '' || str_contains($body, $success));
        $log->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => now(), 'response' => $body]);
    }

    protected static function deliverEmail(MessageLog $log): void
    {
        $inst = \App\Models\Institute::find($log->institute_id);
        $smtp = $inst?->setting('smtp', []) ?? [];
        [$subject, $body] = array_pad(explode("\n\n", $log->message, 2), 2, '');
        $from = $smtp['from'] ?? config('mail.from.address');
        $send = function ($mailer) use ($log, $subject, $body, $from, $inst) {
            $mailer->raw($body, function ($m) use ($log, $subject, $from, $inst) {
                $m->to($log->recipient)->subject($subject)->from($from, $inst?->name ?? config('app.name'));
            });
        };
        if (! empty($smtp['host'])) {
            $mailer = Mail::build([
                'transport' => 'smtp', 'host' => $smtp['host'], 'port' => (int) ($smtp['port'] ?? 587),
                'encryption' => $smtp['encryption'] ?? 'tls', 'username' => $smtp['username'] ?? null,
                'password' => $smtp['password'] ?? null, 'timeout' => 20,
            ]);
            $send($mailer);
        } else {
            $send(Mail::mailer());
        }
        $log->update(['status' => 'sent', 'sent_at' => now(), 'response' => 'OK']);
    }

    public static function fill(string $template, array $vars): string
    {
        $vars += ['institute' => tenant()?->name, 'date' => now()->format('d-m-Y')];
        foreach ($vars as $k => $v) {
            $template = str_replace('{'.$k.'}', (string) $v, $template);
        }
        return $template;
    }
}
