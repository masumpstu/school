<?php

namespace App\Services;

use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class Fees
{
    /**
     * Generate invoices for a month. $students = collection from StudentQuery (has enrollment columns).
     * Returns number of invoices created.
     */
    public static function generate($students, string $month, array $feeTypeIds, ?string $dueDate, bool $transport = false, bool $hostel = false): int
    {
        $types = FeeType::whereIn('id', $feeTypeIds)->get();
        $structures = FeeStructure::whereIn('fee_type_id', $feeTypeIds)->get();
        $tuitionId = $types->firstWhere('frequency', 'monthly')?->id;
        $created = 0;
        foreach ($students as $s) {
            if ($s->fee_start_month ?? null) {
                // handled below via enrollment
            }
            $enr = \App\Models\Enrollment::find($s->enrollment_id);
            if ($enr && $enr->fee_start_month && $enr->fee_start_month > $month) {
                continue;
            }
            if (FeeInvoice::where('student_id', $s->id)->where('month', $month)->whereHas('items', fn ($q) => $q->whereIn('fee_type_id', $feeTypeIds))->exists()) {
                continue;
            }
            $items = [];
            foreach ($types as $t) {
                $st = $structures->first(fn ($x) => $x->fee_type_id === $t->id && $x->school_class_id === $s->school_class_id
                        && (! $x->study_group_id || $x->study_group_id === $s->study_group_id)
                        && (! $x->academic_session_id || $x->academic_session_id === $s->academic_session_id));
                $amount = (float) ($st->amount ?? $t->default_amount);
                if ($t->id === $tuitionId && (float) $s->monthly_fee > 0) {
                    $amount = (float) $s->monthly_fee;
                }
                if ($amount > 0) {
                    $items[] = ['fee_type_id' => $t->id, 'title' => app()->getLocale() === 'bn' && $t->name_bn ? $t->name_bn : $t->name, 'amount' => $amount];
                }
            }
            if ($transport && ($ta = \App\Models\TransportAssign::where('student_id', $s->id)->first()) && $ta->fare > 0) {
                $items[] = ['fee_type_id' => null, 'title' => __('Transport Fee'), 'amount' => (float) $ta->fare];
            }
            if ($hostel && ($ha = \App\Models\HostelAllocation::where('student_id', $s->id)->first()) && $ha->monthly_fee > 0) {
                $items[] = ['fee_type_id' => null, 'title' => __('Hostel Fee'), 'amount' => (float) $ha->monthly_fee];
            }
            if (! $items) {
                continue;
            }
            DB::transaction(function () use ($s, $month, $items, $dueDate, &$created) {
                $total = array_sum(array_column($items, 'amount'));
                $inv = FeeInvoice::create([
                    'invoice_no' => next_number('fee_invoices', 'invoice_no', 'INV-'), 'student_id' => $s->id, 'enrollment_id' => $s->enrollment_id,
                    'branch_id' => $s->branch_id, 'academic_session_id' => $s->academic_session_id, 'month' => $month,
                    'title' => __('Monthly Fees').' - '.month_label($month), 'total' => $total, 'due' => $total, 'status' => 'unpaid', 'due_date' => $dueDate,
                ]);
                foreach ($items as $it) {
                    $inv->items()->create($it);
                }
                $created++;
            });
        }
        return $created;
    }

    /** Collect a payment against invoices. $alloc = [invoice_id => amount]. */
    public static function collect(Student $student, array $alloc, array $meta): FeePayment
    {
        return DB::transaction(function () use ($student, $alloc, $meta) {
            $discount = (float) ($meta['discount'] ?? 0);
            $fine = (float) ($meta['fine'] ?? 0);
            $invoices = FeeInvoice::where('student_id', $student->id)->whereIn('id', array_keys($alloc))->lockForUpdate()->get()->keyBy('id');
            $enr = $student->enrollment;
            $payment = FeePayment::create([
                'receipt_no' => next_number('fee_payments', 'receipt_no', 'RCPT-'), 'student_id' => $student->id, 'branch_id' => $enr?->branch_id,
                'amount' => 0, 'discount' => $discount, 'fine' => $fine, 'method' => $meta['method'] ?? 'cash', 'reference' => $meta['reference'] ?? null,
                'account_id' => $meta['account_id'] ?? Accounting::defaultAccount($meta['method'] ?? 'cash')->id,
                'paid_at' => $meta['paid_at'] ?? now()->toDateString(), 'collected_by' => auth()->id(), 'note' => $meta['note'] ?? null,
            ]);
            $total = 0;
            $discLeft = $discount;
            $fineLeft = $fine;
            foreach ($alloc as $invId => $amount) {
                $inv = $invoices[$invId] ?? null;
                $amount = (float) $amount;
                if (! $inv || ($amount <= 0 && $discLeft <= 0 && $fineLeft <= 0)) {
                    continue;
                }
                // fine increases the bill, discount reduces it (applied to the first invoices)
                $f = $fineLeft;
                $fineLeft = 0;
                $inv->fine = (float) $inv->fine + $f;
                $dueBefore = (float) $inv->total - (float) $inv->discount + (float) $inv->fine - (float) $inv->paid;
                $d = min($discLeft, max(0, $dueBefore));
                $discLeft -= $d;
                $inv->discount = (float) $inv->discount + $d;
                $amount = min($amount, max(0, $dueBefore - $d));
                $inv->paid = (float) $inv->paid + $amount;
                $inv->recalc();
                $payment->items()->create(['fee_invoice_id' => $inv->id, 'amount' => $amount, 'discount' => $d, 'fine' => $f]);
                $total += $amount;
            }
            if ($total <= 0 && $discount <= 0) {
                throw new \RuntimeException(__('Enter an amount to collect.'));
            }
            $payment->update(['amount' => $total]);
            if ($total > 0) {
                Accounting::post('deposit', $total, 'Student Fees', 'fee_payment', $payment->id, $payment->account_id, $payment->paid_at, $student->name.' ('.$student->sid.')', $payment->branch_id, $payment->receipt_no);
            }
            return $payment;
        });
    }

    public static function reverse(FeePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            foreach ($payment->items as $it) {
                $inv = FeeInvoice::find($it->fee_invoice_id);
                if ($inv) {
                    $inv->paid = max(0, (float) $inv->paid - (float) $it->amount);
                    $inv->discount = max(0, (float) $inv->discount - (float) $it->discount);
                    $inv->fine = max(0, (float) $inv->fine - (float) $it->fine);
                    $inv->recalc();
                }
            }
            $payment->items()->delete();
            Accounting::removeSource('fee_payment', $payment->id);
            $payment->delete();
        });
    }
}
