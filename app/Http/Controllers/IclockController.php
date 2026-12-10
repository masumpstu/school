<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Institute;
use App\Services\Zkteco;
use Illuminate\Http\Request;

/** ZKTeco ADMS ("iclock") push protocol endpoints. The device identifies itself by serial number (SN). */
class IclockController extends Controller
{
    protected function device(Request $request): ?Device
    {
        $sn = (string) $request->query('SN');
        if ($sn === '') {
            return null;
        }
        $device = Device::withoutGlobalScopes()->where('serial', $sn)->where('is_active', true)->first();
        if ($device) {
            app(\App\Support\Tenant::class)->set(Institute::find($device->institute_id));
            $device->forceFill(['last_connected_at' => now()])->saveQuietly();
        }
        return $device;
    }

    protected function text(string $body)
    {
        return response($body, 200)->header('Content-Type', 'text/plain');
    }

    public function cdata(Request $request)
    {
        $device = $this->device($request);
        if (! $device) {
            return $this->text('OK');
        }
        if ($request->isMethod('get')) {
            $tz = (int) round(now($device->timezone ?: 'Asia/Dhaka')->utcOffset() / 60);
            return $this->text(implode("\n", [
                'GET OPTION FROM: '.$device->serial,
                'ATTLOGStamp=None', 'OPERLOGStamp=9999', 'ATTPHOTOStamp=None',
                'ErrorDelay=30', 'Delay=10', 'TransTimes=00:00;14:05', 'TransInterval=1',
                "TransFlag=TransData AttLog\tOpLog\tEnrollUser", 'TimeZone='.$tz, 'Realtime=1', 'Encrypt=None',
            ]));
        }
        $table = strtoupper((string) $request->query('table'));
        if ($table === 'ATTLOG') {
            $n = Zkteco::ingest($device, $request->getContent());
            return $this->text('OK: '.$n);
        }
        return $this->text('OK');
    }

    public function getrequest(Request $request)
    {
        $device = $this->device($request);
        if (! $device) {
            return $this->text('OK');
        }
        $cmds = DeviceCommand::where('device_id', $device->id)->where('status', 'pending')->orderBy('id')->limit(30)->get();
        if ($cmds->isEmpty()) {
            return $this->text('OK');
        }
        foreach ($cmds as $c) {
            $c->update(['status' => 'sent', 'sent_at' => now()]);
        }
        return $this->text($cmds->map(fn ($c) => 'C:'.$c->id.':'.$c->command)->implode("\n"));
    }

    public function devicecmd(Request $request)
    {
        $device = $this->device($request);
        if ($device) {
            foreach (preg_split('/\r\n|\n/', trim($request->getContent())) as $line) {
                parse_str(str_replace('&', '&', $line), $r);
                if (! empty($r['ID'])) {
                    DeviceCommand::where('device_id', $device->id)->whereKey((int) $r['ID'])->update(['status' => ($r['Return'] ?? '0') === '0' ? 'done' : 'failed']);
                }
            }
        }
        return $this->text('OK');
    }
}
