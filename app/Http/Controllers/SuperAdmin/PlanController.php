<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    protected function rules(): array
    {
        return ['name' => 'required|string|max:100', 'price' => 'required|numeric|min:0', 'duration_days' => 'required|integer|min:1', 'max_students' => 'required|integer|min:0',
            'max_branches' => 'required|integer|min:0', 'sms_bonus' => 'nullable|integer|min:0', 'features' => 'nullable|string|max:2000', 'is_active' => 'nullable|boolean'];
    }

    public function index() { return view('superadmin.plans.index', ['rows' => Plan::orderBy('price')->get()]); }
    public function create() { return view('superadmin.plans.form', ['row' => null]); }
    public function edit(Plan $plan) { return view('superadmin.plans.form', ['row' => $plan]); }

    public function store(Request $request)
    {
        Plan::create($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active')]);
        return redirect()->route('sa.plans.index')->with('success', __('Saved.'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update(array_merge($request->validate($this->rules()), ['is_active' => $request->boolean('is_active')]));
        return redirect()->route('sa.plans.index')->with('success', __('Saved.'));
    }

    public function destroy(Plan $plan)
    {
        if (\App\Models\Institute::where('plan_id', $plan->id)->exists()) {
            return back()->with('error', __('Plan is in use.'));
        }
        $plan->delete();
        return back()->with('success', __('Deleted successfully.'));
    }
}
