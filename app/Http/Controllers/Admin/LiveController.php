<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use Illuminate\Http\Request;

class LiveController extends Controller
{
    public function report(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $u = $request->user();
        $rows = LiveClass::with('schoolClass', 'section', 'subject', 'employee')
            ->whereDate('start_at', '>=', $from)->whereDate('start_at', '<=', $to)
            ->when($u->role === 'teacher', fn ($q) => $q->where('employee_id', $u->employee?->id))
            ->orderByDesc('start_at')->get();
        $byTeacher = $rows->groupBy(fn ($r) => $r->employee?->name ?? __('Unknown'))->map->count();
        $byStatus = $rows->groupBy('status')->map->count();
        return view('admin.live.report', compact('rows', 'from', 'to', 'byTeacher', 'byStatus'));
    }
}
