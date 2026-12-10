<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\VoucherHead;

/** Office accounting: every money movement becomes a row in `transactions`. */
class Accounting
{
    public static function recalc(?int $accountId): void
    {
        if (! $accountId) {
            return;
        }
        $acc = Account::find($accountId);
        if (! $acc) {
            return;
        }
        $in = (float) Transaction::where('account_id', $accountId)->where('type', 'deposit')->sum('amount');
        $out = (float) Transaction::where('account_id', $accountId)->where('type', 'expense')->sum('amount');
        $acc->forceFill(['balance' => (float) $acc->opening_balance + $in - $out])->saveQuietly();
    }

    public static function defaultAccount(?string $method = 'cash'): Account
    {
        $type = in_array($method, ['bank', 'card'], true) ? 'bank' : (in_array($method, ['bkash', 'nagad', 'rocket'], true) ? 'mobile' : 'cash');
        return Account::where('type', $type)->where('is_active', true)->first()
            ?? Account::where('type', 'cash')->first()
            ?? Account::create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0, 'balance' => 0, 'is_active' => true]);
    }

    public static function head(string $name, string $type): VoucherHead
    {
        return VoucherHead::firstOrCreate(['name' => $name, 'type' => $type]);
    }

    /** Record an automatic transaction coming from another module (fees, salary, inventory). */
    public static function post(string $type, float $amount, string $headName, string $sourceType, int $sourceId, ?int $accountId = null, ?string $date = null, ?string $note = null, ?int $branchId = null, ?string $reference = null): Transaction
    {
        $accountId ??= static::defaultAccount()->id;
        $head = static::head($headName, $type === 'deposit' ? 'income' : 'expense');
        $t = Transaction::updateOrCreate(
            ['source_type' => $sourceType, 'source_id' => $sourceId],
            [
                'type' => $type, 'amount' => $amount, 'account_id' => $accountId, 'voucher_head_id' => $head->id,
                'date' => $date ?? now()->toDateString(), 'note' => $note, 'branch_id' => $branchId,
                'reference' => $reference, 'created_by' => auth()->id(),
            ]
        );
        static::recalc($accountId);
        return $t;
    }

    public static function removeSource(string $sourceType, int $sourceId): void
    {
        foreach (Transaction::where('source_type', $sourceType)->where('source_id', $sourceId)->get() as $t) {
            $acc = $t->account_id;
            $t->delete();
            static::recalc($acc);
        }
    }
}
