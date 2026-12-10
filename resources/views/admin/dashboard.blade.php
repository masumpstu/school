@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
@php
    $cards = [
        ['label' => __('Active Students'), 'value' => number_format($activeStudents), 'icon' => 'users', 'color' => 'bg-blue-500', 'href' => t_url('students')],
        ['label' => __('Employees'), 'value' => number_format($employees), 'sub' => __('Teachers').': '.$teachers, 'icon' => 'briefcase', 'color' => 'bg-violet-500', 'href' => t_url('r/employees')],
        ['label' => __('Active Branches'), 'value' => $branches->count(), 'icon' => 'map', 'color' => 'bg-cyan-500', 'href' => t_url('r/branches')],
        ['label' => __("Today's Attendance"), 'value' => $attPct.'%', 'sub' => (int) $todayAtt->present.' / '.$activeStudents, 'icon' => 'check', 'color' => 'bg-emerald-500', 'href' => t_url('attendance/students')],
        ['label' => __('Collection This Month'), 'value' => money($monthCollection), 'sub' => __('Collection rate').': '.$collectionRate.'%', 'icon' => 'cash', 'color' => 'bg-green-600', 'href' => t_url('fees/payments')],
        ['label' => __('Due Fees'), 'value' => money($dues), 'icon' => 'wallet', 'color' => 'bg-red-500', 'href' => t_url('fees/due-list')],
        ['label' => __('Upcoming Exams'), 'value' => $upcomingExams->count(), 'icon' => 'document', 'color' => 'bg-amber-500', 'href' => t_url('r/exams')],
        ['label' => __('Operational Health'), 'value' => $healthScore.'%', 'icon' => 'heart', 'color' => $healthScore >= 70 ? 'bg-emerald-600' : ($healthScore >= 40 ? 'bg-amber-500' : 'bg-red-600'), 'href' => '#health'],
    ];
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach ($cards as $c)
        <a href="{{ $c['href'] }}" class="stat hover:shadow-md transition">
            <div class="w-12 h-12 rounded-xl {{ $c['color'] }} text-white flex items-center justify-center shrink-0"><x-icon :name="$c['icon']" class="w-6 h-6"/></div>
            <div class="min-w-0">
                <div class="text-xs text-slate-500">{{ $c['label'] }}</div>
                <div class="text-xl font-bold truncate">{{ $c['value'] }}</div>
                @isset($c['sub'])<div class="text-xs text-slate-400">{{ $c['sub'] }}</div>@endisset
            </div>
        </a>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mt-4">
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Collection vs Expense (last 6 months)') }}</h3></div>
        <div class="card-b"><canvas id="incomeChart" height="110"></canvas></div>
    </div>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Attendance trend (last 7 days)') }}</h3></div>
        <div class="card-b"><canvas id="attChart" height="190"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mt-4">
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Recent Fee Payments') }}</h3><a href="{{ t_url('fees/payments') }}" class="text-sm text-primary">{{ __('View all') }}</a></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Receipt No') }}</th><th>{{ __('Student') }}</th><th>{{ __('Branch') }}</th><th>{{ __('Date') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead>
                <tbody>
                @forelse ($recentPayments as $p)
                    <tr>
                        <td><a href="{{ t_url('fees/receipt/'.$p->id) }}" class="text-primary">{{ $p->receipt_no }}</a></td>
                        <td>{{ $p->student?->name }}</td><td>{{ $p->branch?->name }}</td><td>{{ fmt_date($p->paid_at) }}</td>
                        <td class="text-right font-semibold">{{ money($p->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-400 py-6">{{ __('No data found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card" id="health">
        <div class="card-h"><h3 class="font-semibold">{{ __('Operational Health') }}</h3><span class="badge-blue">{{ $healthScore }}%</span></div>
        <div class="card-b space-y-2">
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $healthScore >= 70 ? 'bg-emerald-500' : ($healthScore >= 40 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $healthScore }}%"></div></div>
            @foreach ($health as $h)
                <div class="flex items-center gap-2 text-sm">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-white text-xs {{ $h['ok'] ? 'bg-emerald-500' : 'bg-red-400' }}">{{ $h['ok'] ? '✓' : '!' }}</span>{{ $h['label'] }}
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mt-4">
    <div class="card xl:col-span-2">
        <div class="card-h"><h3 class="font-semibold">{{ __('Branch Overview') }}</h3></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>{{ __('Branch') }}</th><th>{{ __('Students') }}</th><th>{{ __('Employees') }}</th><th>{{ __("Today's Attendance") }}</th><th class="text-right">{{ __('Collection This Month') }}</th><th class="text-right">{{ __('Due') }}</th></tr></thead>
                <tbody>
                @foreach ($branchStats as $b)
                    <tr><td class="font-medium">{{ $b['name'] }}</td><td>{{ $b['students'] }}</td><td>{{ $b['employees'] }}</td><td>{{ $b['attendance'] }}%</td><td class="text-right">{{ money($b['collection']) }}</td><td class="text-right text-red-600">{{ money($b['due']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-h"><h3 class="font-semibold">{{ __('Upcoming Events & Exams') }}</h3></div>
        <div class="card-b space-y-3">
            @foreach ($upcomingExams as $e)
                <div class="flex gap-3"><div class="w-12 text-center rounded-lg bg-amber-100 text-amber-700 py-1 shrink-0"><div class="text-lg font-bold leading-none">{{ \Carbon\Carbon::parse($e->start_date)->format('d') }}</div><div class="text-[10px]">{{ \Carbon\Carbon::parse($e->start_date)->translatedFormat('M') }}</div></div><div><div class="font-medium text-sm">{{ $e->name }}</div><div class="text-xs text-slate-500">{{ __('Exam') }}</div></div></div>
            @endforeach
            @foreach ($events as $e)
                <div class="flex gap-3"><div class="w-12 text-center rounded-lg bg-primary/10 text-primary py-1 shrink-0"><div class="text-lg font-bold leading-none">{{ \Carbon\Carbon::parse($e->start_date)->format('d') }}</div><div class="text-[10px]">{{ \Carbon\Carbon::parse($e->start_date)->translatedFormat('M') }}</div></div><div><div class="font-medium text-sm">{{ $e->title }}</div><div class="text-xs text-slate-500">{{ $e->eventType?->name }}</div></div></div>
            @endforeach
            @if ($upcomingExams->isEmpty() && $events->isEmpty())<p class="text-sm text-slate-400">{{ __('No upcoming events.') }}</p>@endif
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const primary = getComputedStyle(document.documentElement).getPropertyValue('--c-primary').trim().split(' ').join(',');
    new Chart(document.getElementById('incomeChart'), {
        type: 'bar',
        data: { labels: @json($chart['labels']), datasets: [
            { label: @json(__('Collection')), data: @json($chart['income']), backgroundColor: `rgba(${primary},0.85)`, borderRadius: 6 },
            { label: @json(__('Expense')), data: @json($chart['expense']), backgroundColor: 'rgba(239,68,68,0.75)', borderRadius: 6 },
        ] },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });
    new Chart(document.getElementById('attChart'), {
        type: 'line',
        data: { labels: @json($att['labels']), datasets: [{ label: '%', data: @json($att['pct']), borderColor: `rgb(${primary})`, backgroundColor: `rgba(${primary},0.15)`, fill: true, tension: .35 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
    });
});
</script>
@endpush
