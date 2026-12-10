<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public const KEYS = ['trial_days', 'trial_sms', 'payment_instructions', 'sms_url', 'sms_method', 'sms_params', 'sms_number_param', 'sms_message_param', 'sms_success', 'landing_title', 'landing_subtitle', 'support_phone'];

    public function edit()
    {
        $s = PlatformSetting::query()->pluck('value', 'key');
        return view('superadmin.settings', compact('s'));
    }

    public function update(Request $request)
    {
        $request->validate(['trial_days' => 'nullable|integer|min:0|max:365', 'trial_sms' => 'nullable|integer|min:0', 'sms_url' => 'nullable|url', 'sms_method' => 'nullable|in:GET,POST']);
        foreach (self::KEYS as $k) {
            PlatformSetting::put($k, $request->input($k));
        }
        return back()->with('success', __('Settings saved.'));
    }

    public function testSms(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string', 'institute_id' => 'nullable|exists:institutes,id']);
        $inst = \App\Models\Institute::find($data['institute_id'] ?? null) ?? \App\Models\Institute::first();
        abort_if(! $inst, 404);
        app(\App\Support\Tenant::class)->set($inst);
        $log = \App\Models\MessageLog::create(['channel' => 'sms', 'recipient' => \App\Services\Sms::normalize($data['phone']) ?? $data['phone'], 'message' => 'Test SMS from '.config('app.name'), 'status' => 'queued', 'credits' => 0, 'purpose' => 'test']);
        \App\Services\Sms::deliver($log);
        return back()->with($log->fresh()->status === 'sent' ? 'success' : 'error', __('Gateway response').': '.$log->fresh()->response);
    }

    /** Full database backup as SQL (INSERT statements) – no mysqldump needed. */
    public function backup()
    {
        $tables = array_map(fn ($t) => (array) $t, DB::select('SHOW TABLES'));
        $sql = "-- ".config('app.name')." backup ".now()."\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tables as $row) {
            $t = array_values($row)[0];
            $create = (array) DB::select("SHOW CREATE TABLE `{$t}`")[0];
            $sql .= "\nDROP TABLE IF EXISTS `{$t}`;\n".array_values($create)[1].";\n";
            foreach (DB::table($t)->cursor() as $r) {
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), (array) $r);
                $sql .= "INSERT INTO `{$t}` VALUES (".implode(',', $vals).");\n";
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return response($sql, 200, ['Content-Type' => 'application/sql', 'Content-Disposition' => 'attachment; filename="full-backup-'.date('Ymd-His').'.sql"']);
    }
}
