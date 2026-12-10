<?php

namespace App\Models;

class SalaryTemplate extends TenantModel
{
    protected $table = 'salary_templates';

    protected $casts = ['allowances' => 'array', 'deductions' => 'array'];

    public function computeTotals(): void
    {
        $a = collect($this->allowances ?? [])->sum(fn ($r) => (float) ($r['amount'] ?? 0));
        $d = collect($this->deductions ?? [])->sum(fn ($r) => (float) ($r['amount'] ?? 0));
        $this->gross = (float) $this->basic + $a;
        $this->net = $this->gross - $d;
    }

    public function allowanceTotal(): float
    {
        return (float) collect($this->allowances ?? [])->sum(fn ($r) => (float) ($r['amount'] ?? 0));
    }

    public function deductionTotal(): float
    {
        return (float) collect($this->deductions ?? [])->sum(fn ($r) => (float) ($r['amount'] ?? 0));
    }
}
