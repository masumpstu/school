<?php

namespace App\Support;

use App\Models\Institute;

/** Holds the institute (tenant) for the current request. */
class Tenant
{
    protected ?Institute $institute = null;

    /** Per-request memo (cleared whenever the tenant changes). */
    public array $memo = [];

    public function set(?Institute $institute): void
    {
        $this->institute = $institute;
        $this->memo = [];
    }

    public function get(): ?Institute
    {
        return $this->institute;
    }

    public function id(): ?int
    {
        return $this->institute?->id;
    }

    public function check(): bool
    {
        return $this->institute !== null;
    }
}
