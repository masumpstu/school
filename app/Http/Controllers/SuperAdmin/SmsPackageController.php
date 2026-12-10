<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SmsPackage;
use Illuminate\Http\Request;

class SmsPackageController extends Controller
{
    protected array $rules = ['name' => 'required|string|max:100', 'credits' => 'required|integer|min:1', 'price' => 'required|numeric|min:0'];

    public function index() { return view('superadmin.sms-packages.index', ['rows' => SmsPackage::orderBy('price')->get()]); }
    public function create() { return view('superadmin.sms-packages.form', ['row' => null]); }
    public function edit(SmsPackage $smsPackage) { return view('superadmin.sms-packages.form', ['row' => $smsPackage]); }

    public function store(Request $request)
    {
        SmsPackage::create($request->validate($this->rules) + ['is_active' => $request->boolean('is_active')]);
        return redirect()->route('sa.sms-packages.index')->with('success', __('Saved.'));
    }

    public function update(Request $request, SmsPackage $smsPackage)
    {
        $smsPackage->update($request->validate($this->rules) + ['is_active' => $request->boolean('is_active')]);
        return redirect()->route('sa.sms-packages.index')->with('success', __('Saved.'));
    }

    public function destroy(SmsPackage $smsPackage)
    {
        $smsPackage->update(['is_active' => false]);
        return back()->with('success', __('Package disabled.'));
    }
}
