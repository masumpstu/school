<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Guardian;
use App\Models\User;
use App\Support\Perm;
use Illuminate\Http\Request;

/** Activate / deactivate logins of parents and employees. */
class LoginControlController extends Controller
{
    public function parents(Request $request)
    {
        $rows = Guardian::with('user', 'students')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('father_name', 'like', '%'.$request->q.'%')->orWhere('mother_name', 'like', '%'.$request->q.'%')->orWhere('father_phone', 'like', '%'.$request->q.'%')->orWhere('guardian_phone', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('login_active', $request->status === 'active'))
            ->orderBy('father_name')->paginate(25)->withQueryString();
        return view('admin.logins.index', ['rows' => $rows, 'type' => 'parents']);
    }

    public function employees(Request $request)
    {
        $rows = Employee::with('user', 'designation')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('phone', 'like', '%'.$request->q.'%')->orWhere('emp_id', $request->q)))
            ->when($request->filled('status'), fn ($q) => $q->where('login_active', $request->status === 'active'))
            ->orderBy('name')->paginate(25)->withQueryString();
        return view('admin.logins.index', ['rows' => $rows, 'type' => 'employees']);
    }

    public function toggle(Request $request, string $type, $id)
    {
        abort_unless(in_array($type, ['parents', 'employees'], true), 404);
        abort_unless(Perm::allows($request->user(), $type === 'parents' ? 'parent_login' : 'employee_login', 'edit'), 403);
        $row = $type === 'parents' ? Guardian::findOrFail($id) : Employee::findOrFail($id);
        $row->update(['login_active' => ! $row->login_active]);
        if ($row->user_id) {
            User::where('institute_id', tid())->whereKey($row->user_id)->update(['is_active' => $row->login_active]);
        } elseif ($row->login_active) {
            $type === 'parents' ? \App\Services\UserAccounts::syncGuardian($row) : \App\Services\UserAccounts::syncEmployee($row);
        }
        return back()->with('success', $row->login_active ? __('Login activated.') : __('Login deactivated.'));
    }
}
