<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;

/**
 * ZKTeco integration using the ADMS / "iclock" push protocol.
 * The device (K40, MB20, SpeedFace, uFace etc. with ADMS/Cloud Server option) is pointed to
 *   Server address = your domain, Port = 80/443, and it pushes punches to /iclock/cdata.
 * This works on shared hosting because the device connects to the server (no inbound port needed).
 * PIN convention: students = 100000 + student id, employees = 900000 + employee id (or the PIN set manually).
 */
class Zkteco
{
    public static function studentPin(Student $s): string
    {
        return $s->device_pin ?: (string) (100000 + $s->id);
    }

    public static function employeePin(Employee $e): string
    {
        return $e->device_pin ?: (string) (900000 + $e->id);
    }

    public static function queueUsers(Device $device, string $type): string
    {
        $count = 0;
        if ($type === 'students') {
            foreach (Student::active()->get() as $s) {
                $pin = static::studentPin($s);
                if (! $s->device_pin) {
                    $s->forceFill(['device_pin' => $pin])->saveQuietly();
                }
                DeviceCommand::create(['device_id' => $device->id, 'command' => "DATA UPDATE USERINFO PIN={$pin}\tName=".static::clean($s->name)."\tPri=0"]);
                $count++;
            }
        } else {
            foreach (Employee::active()->get() as $e) {
                $pin = static::employeePin($e);
                if (! $e->device_pin) {
                    $e->forceFill(['device_pin' => $pin])->saveQuietly();
                }
                DeviceCommand::create(['device_id' => $device->id, 'command' => "DATA UPDATE USERINFO PIN={$pin}\tName=".static::clean($e->name)."\tPri=0"]);
                $count++;
            }
        }
        $device->update(['last_synced_at' => now()]);
        return __(':n users queued. They will be sent when the device connects.', ['n' => $count]);
    }

    protected static function clean(string $s): string
    {
        return mb_substr(preg_replace('/[\t\r\n]+/', ' ', $s), 0, 24);
    }

    /** Store raw ATTLOG lines pushed by the device and convert them to attendance. */
    public static function ingest(Device $device, string $body): int
    {
        $n = 0;
        foreach (preg_split('/\r\n|\n|\r/', trim($body)) as $line) {
            $parts = explode("\t", trim($line));
            if (count($parts) < 2 || ! is_numeric($parts[0])) {
                continue;
            }
            try {
                $time = Carbon::parse($parts[1], $device->timezone ?: 'Asia/Dhaka')->setTimezone(config('app.timezone'));
            } catch (\Throwable $e) {
                continue;
            }
            $log = DeviceLog::firstOrCreate(['device_id' => $device->id, 'pin' => $parts[0], 'punched_at' => $time], ['status' => $parts[2] ?? null]);
            if (! $log->processed) {
                static::process($log, $device);
                $n++;
            }
        }
        return $n;
    }

    public static function process(DeviceLog $log, Device $device): void
    {
        $pin = (string) $log->pin;
        $time = Carbon::parse($log->punched_at);
        $date = $time->toDateString();

        $student = Student::where('device_pin', $pin)->first()
            ?? ((int) $pin > 100000 && (int) $pin < 900000 ? Student::find((int) $pin - 100000) : null);
        if ($student) {
            $enr = $student->enrollment;
            $lateAfter = tsetting('attendance.student_late_after', '09:15');
            $status = $time->format('H:i') > $lateAfter ? 'L' : 'P';
            $att = StudentAttendance::firstOrNew(['student_id' => $student->id, 'date' => $date]);
            if (! $att->exists || $att->status === 'A') {
                $att->fill(['enrollment_id' => $enr?->id, 'branch_id' => $enr?->branch_id ?? $device->branch_id, 'school_class_id' => $enr?->school_class_id,
                    'section_id' => $enr?->section_id, 'status' => $status, 'in_time' => $time->format('H:i:s'), 'source' => 'device'])->save();
            }
        } else {
            $emp = Employee::where('device_pin', $pin)->first() ?? ((int) $pin > 900000 ? Employee::find((int) $pin - 900000) : null);
            if ($emp) {
                $att = EmployeeAttendance::firstOrNew(['employee_id' => $emp->id, 'date' => $date]);
                if (! $att->exists || ! $att->in_time) {
                    $shift = $emp->dutyShift;
                    $late = $shift ? $time->format('H:i:s') > Carbon::parse($shift->start_time)->addMinutes($shift->late_after)->format('H:i:s') : false;
                    $att->fill(['branch_id' => $emp->branch_id, 'status' => $late ? 'L' : 'P', 'in_time' => $time->format('H:i:s'), 'source' => 'device'])->save();
                } else {
                    $att->update(['out_time' => $time->format('H:i:s')]);
                }
            }
        }
        $log->update(['processed' => true]);
    }
}
