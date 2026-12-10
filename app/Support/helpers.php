<?php

use App\Models\Institute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

if (! function_exists('tenant')) {
    function tenant(): ?Institute
    {
        return app(\App\Support\Tenant::class)->get();
    }
}

if (! function_exists('tid')) {
    function tid(): ?int
    {
        return app(\App\Support\Tenant::class)->id();
    }
}

if (! function_exists('tsetting')) {
    /** Read a setting of the current institute. */
    function tsetting(string $key, $default = null)
    {
        return tenant()?->setting($key, $default) ?? $default;
    }
}

if (! function_exists('money')) {
    function money($amount, bool $symbol = true): string
    {
        $v = number_format((float) $amount, 2);
        return $symbol ? 'Tk '.$v : $v;
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $path): string
    {
        if (! $path) {
            return '';
        }
        if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            return $path;
        }
        return asset('uploads/'.ltrim($path, '/'));
    }
}

if (! function_exists('avatar_url')) {
    function avatar_url(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name)) ?: [];
        $ini = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
        $colors = ['#2563eb', '#7c3aed', '#db2777', '#059669', '#d97706', '#0891b2', '#4f46e5', '#dc2626'];
        $c = $colors[abs(crc32((string) $name)) % count($colors)];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"><rect width="96" height="96" rx="48" fill="'.$c.'"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="38" fill="#fff">'.e($ini).'</text></svg>';
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

if (! function_exists('store_upload')) {
    /**
     * Validate & store an uploaded file inside public/uploads/{institute}/{folder}.
     * Only whitelisted extensions are accepted; the file name is randomised.
     */
    function store_upload(?UploadedFile $file, string $folder = 'files', string $kind = 'any'): ?string
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }
        $images = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $docs = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt', 'zip', 'mp4', 'mp3'];
        $allowed = $kind === 'image' ? $images : array_merge($images, $docs);
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $allowed, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => __('This file type is not allowed.')]);
        }
        if ($kind === 'image' && ! @getimagesize($file->getRealPath())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => __('Invalid image file.')]);
        }
        $dir = (tid() ?: 'platform').'/'.trim($folder, '/');
        $name = Str::random(24).'.'.$ext;
        $file->storeAs($dir, $name, 'uploads');
        return $dir.'/'.$name;
    }
}

if (! function_exists('months')) {
    function months(): array
    {
        return [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    }
}

if (! function_exists('month_label')) {
    function month_label(?string $ym): string
    {
        if (! $ym) {
            return '';
        }
        try {
            return \Carbon\Carbon::createFromFormat('Y-m-d', $ym.'-01')->translatedFormat('F Y');
        } catch (\Throwable $e) {
            return $ym;
        }
    }
}

if (! function_exists('current_session')) {
    function current_session(): ?\App\Models\AcademicSession
    {
        $t = app(\App\Support\Tenant::class);
        if (! array_key_exists('session', $t->memo)) {
            $t->memo['session'] = \App\Models\AcademicSession::where('is_current', true)->first()
                ?? \App\Models\AcademicSession::latest('id')->first();
        }
        return $t->memo['session'];
    }
}

if (! function_exists('options')) {
    /** id => label map for a tenant table (used in filters and forms). */
    function options(string $table, string $label = 'name', ?callable $scope = null): array
    {
        $q = \App\Models\Record::for($table)->orderBy($label);
        if ($scope) {
            $scope($q);
        }
        return $q->pluck($label, 'id')->all();
    }
}

if (! function_exists('enum_options')) {
    function enum_options(string $key): array
    {
        return \App\Support\Enums::get($key);
    }
}

if (! function_exists('t_url')) {
    /** URL inside the current institute. */
    function t_url(string $path = ''): string
    {
        return url('/school/'.tenant()?->slug.'/'.ltrim($path, '/'));
    }
}

if (! function_exists('next_number')) {
    /** Sequential numbers per institute: e.g. next_number('fee_payments','receipt_no','RCPT-') */
    function next_number(string $table, string $column, string $prefix, int $pad = 6): string
    {
        $last = \App\Models\Record::for($table)->where($column, 'like', $prefix.'%')->orderByDesc('id')->value($column);
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix.str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('bn_digits')) {
    function bn_digits($v): string
    {
        return app()->getLocale() === 'bn' ? strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : (string) $v;
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($d, string $format = 'd M Y'): string
    {
        if (! $d) {
            return '';
        }
        try {
            return \Carbon\Carbon::parse($d)->translatedFormat($format);
        } catch (\Throwable $e) {
            return (string) $d;
        }
    }
}

if (! function_exists('activity')) {
    function activity(string $action, ?string $subject = null): void
    {
        try {
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
                'institute_id' => tid(), 'user_id' => auth()->id(), 'action' => mb_substr($action, 0, 250),
                'subject' => $subject, 'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
        }
    }
}
