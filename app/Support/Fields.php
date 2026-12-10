<?php

namespace App\Support;

use App\Models\Record;

/** Helpers for the generic CRUD engine: options, formatting, validation rules. */
class Fields
{
    public static function kind(array $field): string
    {
        return explode(':', $field['type'])[0];
    }

    public static function relTable(array $field): ?string
    {
        $p = explode(':', $field['type']);
        return $p[0] === 'rel' ? $p[1] : null;
    }

    public static function relLabel(array $field): string
    {
        $p = explode(':', $field['type']);
        return $p[2] ?? 'name';
    }

    public static function has(array $field, string $flag): bool
    {
        return in_array($flag, $field['flags'] ?? [], true);
    }

    /** Options for select / rel / fo fields. For rel fields with "depends" also returns parent ids. */
    public static function options(array $field, string $name): array
    {
        $p = explode(':', $field['type']);
        switch ($p[0]) {
            case 'select':
                return array_map(fn ($v) => ['label' => __($v)], Enums::get($p[1]));
            case 'fo':
                return collect(Record::for('front_office_setups')->where('type', $p[1])->orderBy('name')->pluck('name'))
                    ->mapWithKeys(fn ($n) => [$n => ['label' => $n]])->all();
            case 'rel':
                if (! empty($field['ajax'])) {
                    return [];
                }
                $label = $p[2] ?? 'name';
                $q = Record::for($p[1]);
                if (! empty($field['scope'])) {
                    ($field['scope'])($q);
                }
                $parentCol = $field['parent_column'] ?? ($field['depends'] ?? null);
                $cols = array_filter(['id', $label, $parentCol, in_array('name_bn', array_keys(SchemaSpec::columns($p[1])), true) ? 'name_bn' : null]);
                $out = [];
                foreach ($q->orderBy($label)->limit(2000)->get($cols) as $r) {
                    $text = app()->getLocale() === 'bn' && ! empty($r->name_bn) ? $r->name_bn : $r->{$label};
                    $out[$r->id] = ['label' => $text, 'parent' => $parentCol ? $r->{$parentCol} : null];
                }
                return $out;
        }
        return [];
    }

    /** id => label maps for all rel columns of the given rows (one query per relation). */
    public static function relationMaps(array $fields, $rows): array
    {
        $maps = [];
        foreach ($fields as $name => $f) {
            $table = static::relTable($f);
            if (! $table) {
                continue;
            }
            $ids = collect($rows)->pluck($name)->filter()->unique()->values();
            if ($ids->isEmpty()) {
                $maps[$name] = [];
                continue;
            }
            $label = static::relLabel($f);
            $cols = ['id', $label];
            if ($table === 'students') {
                $cols[] = 'sid';
            }
            if ($table === 'employees') {
                $cols[] = 'emp_id';
            }
            $maps[$name] = Record::for($table)->whereIn('id', $ids)->get($cols)->mapWithKeys(function ($r) use ($label, $table) {
                $extra = $table === 'students' ? ' ('.$r->sid.')' : ($table === 'employees' ? ' ('.$r->emp_id.')' : '');
                return [$r->id => $r->{$label}.$extra];
            })->all();
        }
        return $maps;
    }

    /** Plain-text cell value (used by exports). */
    public static function text(array $f, $value, array $maps, string $name): string
    {
        $k = static::kind($f);
        if ($value === null || $value === '') {
            return '';
        }
        return match ($k) {
            'rel' => (string) ($maps[$name][$value] ?? ''),
            'select' => __(Enums::get(explode(':', $f['type'])[1])[$value] ?? $value),
            'bool' => $value ? __('Yes') : __('No'),
            'decimal' => number_format((float) $value, 2),
            'date' => fmt_date($value, 'd-m-Y'),
            'datetime' => fmt_date($value, 'd-m-Y h:i A'),
            'time' => \Carbon\Carbon::parse($value)->format('h:i A'),
            'image', 'file' => upload_url($value),
            'month' => month_label($value),
            default => (string) $value,
        };
    }

    /** HTML cell value for the list table. */
    public static function html(array $f, $value, array $maps, string $name): string
    {
        $k = static::kind($f);
        if ($value === null || $value === '') {
            return '<span class="text-slate-300">—</span>';
        }
        return match ($k) {
            'bool' => $value ? '<span class="badge-green">'.e(__('Yes')).'</span>' : '<span class="badge-gray">'.e(__('No')).'</span>',
            'image' => '<img src="'.e(upload_url($value)).'" class="h-10 w-10 rounded object-cover border" alt="">',
            'file' => '<a href="'.e(upload_url($value)).'" target="_blank" class="text-primary underline">'.e(__('Download')).'</a>',
            'color' => '<span class="inline-flex items-center gap-1"><span class="w-4 h-4 rounded border" style="background:'.e($value).'"></span>'.e($value).'</span>',
            'url' => '<a href="'.e($value).'" target="_blank" class="text-primary underline">'.e(__('Open')).'</a>',
            'select' => static::badge($name, $value, static::text($f, $value, $maps, $name)),
            'textarea' => e(\Illuminate\Support\Str::limit(strip_tags((string) $value), 60)),
            default => e(static::text($f, $value, $maps, $name)),
        };
    }

    protected static function badge(string $name, $value, string $text): string
    {
        $colors = [
            'active' => 'green', 'approved' => 'green', 'paid' => 'green', 'returned' => 'green', 'resolved' => 'green', 'completed' => 'green', 'won' => 'green',
            'inactive' => 'red', 'rejected' => 'red', 'unpaid' => 'red', 'lost' => 'red', 'cancelled' => 'red',
            'pending' => 'yellow', 'partial' => 'yellow', 'issued' => 'yellow', 'in_progress' => 'yellow', 'scheduled' => 'blue', 'live' => 'red',
        ];
        $c = $colors[$value] ?? 'gray';
        return in_array($name, ['status', 'enrollment_status'], true) || isset($colors[$value]) ? '<span class="badge-'.$c.'">'.e($text).'</span>' : e($text);
    }

    /** Validation rules for create/update. */
    public static function rules(array $def, bool $isUpdate): array
    {
        $rules = [];
        foreach ($def['fields'] as $name => $f) {
            if (static::has($f, $isUpdate ? 'noedit' : 'nocreate')) {
                continue;
            }
            $r = array_filter(explode('|', $f['rules'] ?? 'nullable'));
            if ($isUpdate) {
                $r = array_map(fn ($x) => str_starts_with($x, 'required_without:id') ? 'nullable' : $x, $r);
            }
            $k = static::kind($f);
            if ($k === 'rel') {
                $table = static::relTable($f);
                $r[] = \Illuminate\Validation\Rule::exists($table, 'id')->where('institute_id', tid());
            }
            if ($k === 'select') {
                $r[] = \Illuminate\Validation\Rule::in(array_keys(Enums::get(explode(':', $f['type'])[1])));
            }
            if ($k === 'bool') {
                $r = ['nullable', 'boolean'];
            }
            if ($k === 'image' && ! in_array('image', $r, true)) {
                $r[] = 'image';
            }
            if ($k === 'image') {
                $r[] = 'mimes:jpg,jpeg,png,gif,webp';
            }
            if ($k === 'file') {
                $r[] = 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,ppt,pptx,txt,zip,mp4,mp3';
            }
            if ($k === 'month') {
                $r[] = 'date_format:Y-m';
            }
            $rules[$name] = array_values(array_unique($r, SORT_REGULAR));
        }
        return $rules;
    }
}
