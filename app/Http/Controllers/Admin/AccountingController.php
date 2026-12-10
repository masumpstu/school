<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Support\Xlsx;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public function transactions(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $q = Transaction::with('account', 'voucherHead', 'branch')
            ->whereBetween('date', [$from, $to])
            ->when($request->filled('account_id'), fn ($w) => $w->where('account_id', $request->account_id))
            ->when($request->filled('type'), fn ($w) => $w->where('type', $request->type))
            ->when($request->filled('voucher_head_id'), fn ($w) => $w->where('voucher_head_id', $request->voucher_head_id))
            ->when($request->filled('branch_id'), fn ($w) => $w->where('branch_id', $request->branch_id))
            ->orderBy('date')->orderBy('id');
        $rows = $q->get();
        $opening = 0;
        if ($request->filled('account_id')) {
            $acc = \App\Models\Account::find($request->account_id);
            $opening = (float) $acc?->opening_balance
                + (float) Transaction::where('account_id', $request->account_id)->where('date', '<', $from)->where('type', 'deposit')->sum('amount')
                - (float) Transaction::where('account_id', $request->account_id)->where('date', '<', $from)->where('type', 'expense')->sum('amount');
        }
        if ($request->filled('export')) {
            $bal = $opening;
            $head = [__('Date'), __('Account'), __('Voucher Head'), __('Reference'), __('Note'), __('Deposit'), __('Expense'), __('Balance')];
            $data = $rows->map(function ($t) use (&$bal) {
                $bal += $t->type === 'deposit' ? $t->amount : -$t->amount;
                return [$t->date, $t->account?->name, $t->voucherHead?->name, $t->reference, $t->note, $t->type === 'deposit' ? (float) $t->amount : '', $t->type === 'expense' ? (float) $t->amount : '', round($bal, 2)];
            })->all();
            return $request->export === 'excel' ? Xlsx::download('transactions.xlsx', $head, $data) : view('admin.students.print', compact('head', 'data'));
        }
        $accounts = \App\Models\Account::orderBy('name')->get();
        $heads = options('voucher_heads');
        $branches = options('branches');
        return view('admin.accounting.transactions', compact('rows', 'from', 'to', 'opening', 'accounts', 'heads', 'branches'));
    }
}
