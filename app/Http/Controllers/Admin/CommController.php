<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Employee;
use App\Models\MessageLog;
use App\Models\SmsPackage;
use App\Models\SmsRecharge;
use App\Models\Student;
use App\Services\Sms;
use App\Support\StudentQuery;
use App\Support\Xlsx;
use Illuminate\Http\Request;

class CommController extends Controller
{
    public function balance()
    {
        $packages = SmsPackage::where('is_active', true)->orderBy('price')->get();
        $recharges = SmsRecharge::where('institute_id', tid())->with('package')->orderByDesc('id')->get();
        $used = MessageLog::where('channel', 'sms')->where('status', 'sent')->whereMonth('created_at', now()->month)->sum('credits');
        $payInfo = \App\Models\PlatformSetting::get('payment_instructions', 'bKash/Nagad: 01XXXXXXXXX (Personal). Send money and submit the transaction ID.');
        return view('admin.comm.balance', compact('packages', 'recharges', 'used', 'payInfo'));
    }

    public function recharge(Request $request)
    {
        $data = $request->validate([
            'sms_package_id' => 'required|exists:sms_packages,id',
            'payment_method' => 'required|in:bkash,nagad,rocket,bank',
            'payment_ref' => 'required|string|max:100',
        ]);
        $p = SmsPackage::findOrFail($data['sms_package_id']);
        SmsRecharge::create($data + ['institute_id' => tid(), 'credits' => $p->credits, 'amount' => $p->price, 'status' => 'pending']);
        return back()->with('success', __('Recharge request submitted. SMS will be added after approval.'));
    }

    public function send(Request $request)
    {
        $opt = StudentQuery::filterOptions();
        $smsTemplates = \App\Models\SmsTemplate::orderBy('name')->get();
        $emailTemplates = \App\Models\EmailTemplate::orderBy('name')->get();
        $campaigns = Campaign::orderByDesc('id')->limit(10)->get();
        return view('admin.comm.send', compact('opt', 'smsTemplates', 'emailTemplates', 'campaigns'));
    }

    /** Build recipients list from the chosen audience. */
    protected function audience(Request $request): array
    {
        $out = [];
        $aud = $request->input('audience');
        $classes = options('school_classes');
        if (in_array($aud, ['students', 'guardians'], true)) {
            $rows = StudentQuery::make($request)->where('students.status', 'active')->with('guardian')->get();
            foreach ($rows as $s) {
                $out[] = [
                    'phone' => $aud === 'guardians' ? ($s->guardian?->primaryPhone() ?: $s->phone) : ($s->phone ?: $s->guardian?->primaryPhone()),
                    'email' => $aud === 'guardians' ? ($s->guardian?->email ?: $s->email) : $s->email,
                    'name' => $s->name, 'vars' => ['name' => $s->name, 'class' => $classes[$s->school_class_id] ?? '', 'roll' => $s->roll, 'due' => number_format($s->totalDue(), 2)],
                ];
            }
        } elseif (in_array($aud, ['employees', 'teachers'], true)) {
            $rows = Employee::where('status', 'active')->when($aud === 'teachers', fn ($q) => $q->where('is_teacher', true))
                ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))->get();
            foreach ($rows as $e) {
                $out[] = ['phone' => $e->phone, 'email' => $e->email, 'name' => $e->name, 'vars' => ['name' => $e->name]];
            }
        } elseif ($aud === 'custom') {
            foreach (preg_split('/[\s,;]+/', (string) $request->input('numbers')) as $n) {
                if (trim($n) !== '') {
                    $out[] = ['phone' => $n, 'email' => filter_var($n, FILTER_VALIDATE_EMAIL) ? $n : null, 'name' => null, 'vars' => []];
                }
            }
        }
        return $out;
    }

    public function sendStore(Request $request)
    {
        $data = $request->validate([
            'channel' => 'required|in:sms,email',
            'audience' => 'required|in:students,guardians,employees,teachers,custom',
            'title' => 'required|string|max:255',
            'subject' => 'nullable|required_if:channel,email|string|max:255',
            'message' => 'required|string|max:5000',
            'numbers' => 'nullable|required_if:audience,custom|string',
        ]);
        $people = $this->audience($request);
        if (! $people) {
            return back()->withInput()->with('error', __('No recipient found for the selected audience.'));
        }
        $campaign = Campaign::create([
            'channel' => $data['channel'], 'title' => $data['title'], 'subject' => $data['subject'] ?? null, 'message' => $data['message'],
            'audience' => $request->only(['audience', 'branch_id', 'school_class_id', 'section_id', 'study_group_id']),
            'total' => count($people), 'status' => 'queued', 'created_by' => auth()->id(),
        ]);
        $recipients = array_map(fn ($p) => ['phone' => $p['phone'], 'email' => $p['email'], 'name' => $p['name'], 'message' => Sms::fill($data['message'], $p['vars'])], $people);
        [$q, $skip] = $data['channel'] === 'sms'
            ? Sms::queue($recipients, $campaign->id, 'campaign')
            : Sms::queueEmail($recipients, Sms::fill($data['subject'], []), $campaign->id, 'campaign');
        $campaign->update(['total' => $q, 'failed' => $skip, 'status' => $q ? 'sending' : 'completed']);
        return redirect(t_url('sms/report?campaign_id='.$campaign->id))->with('success', __(':q messages queued, :s skipped.', ['q' => $q, 's' => $skip]));
    }

    public function report(Request $request)
    {
        $q = MessageLog::query()
            ->when($request->filled('campaign_id'), fn ($w) => $w->where('campaign_id', $request->campaign_id))
            ->when($request->filled('channel'), fn ($w) => $w->where('channel', $request->channel))
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->status))
            ->when($request->filled('q'), fn ($w) => $w->where(fn ($x) => $x->where('recipient', 'like', '%'.$request->q.'%')->orWhere('name', 'like', '%'.$request->q.'%')))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('created_at', '<=', $request->to))
            ->orderByDesc('id');
        if ($request->filled('export')) {
            $rows = $q->limit(10000)->get();
            $head = [__('Date'), __('Channel'), __('Recipient'), __('Name'), __('Message'), __('Credits'), __('Status'), __('Response')];
            $data = $rows->map(fn ($r) => [$r->created_at?->format('d-m-Y H:i'), strtoupper($r->channel), $r->recipient, $r->name, $r->message, $r->credits, __(ucfirst($r->status)), $r->response])->all();
            return $request->export === 'excel' ? Xlsx::download('delivery-report.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $summary = (clone $q)->reorder()->selectRaw('status, count(*) as c, sum(credits) as cr')->groupBy('status')->get()->keyBy('status');
        $logs = $q->paginate(50)->withQueryString();
        $campaigns = Campaign::orderByDesc('id')->limit(50)->pluck('title', 'id');
        return view('admin.comm.report', compact('logs', 'summary', 'campaigns'));
    }

    public function birthday()
    {
        $today = now()->format('m-d');
        $students = Student::where('status', 'active')->whereNotNull('dob')->get()->filter(fn ($s) => substr((string) $s->dob, 5, 5) === $today);
        $staff = Employee::where('status', 'active')->whereNotNull('dob')->get()->filter(fn ($s) => substr((string) $s->dob, 5, 5) === $today);
        return view('admin.comm.birthday', compact('students', 'staff'));
    }

    public function birthdayStore(Request $request)
    {
        $data = $request->validate(['students' => 'nullable|boolean', 'staff' => 'nullable|boolean', 'template' => 'required|string|max:500', 'send_now' => 'nullable|boolean']);
        tenant()->putSettings(['birthday' => ['students' => $request->boolean('students'), 'staff' => $request->boolean('staff'), 'template' => $data['template']]]);
        if ($request->boolean('send_now')) {
            $n = \App\Console\Commands\BirthdayWishes::sendFor(tenant(), true);
            return back()->with('success', __('Settings saved.').' '.__(':n birthday SMS queued.', ['n' => $n]));
        }
        return back()->with('success', __('Settings saved.'));
    }
}
