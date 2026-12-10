<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (self::tables() as $table => $cols) {
            Schema::create($table, function (Blueprint $t) use ($cols) {
                $t->id();
                $t->unsignedBigInteger('institute_id')->index();
                foreach ($cols as $c) {
                    $col = match ($c['type']) {
                        's' => $t->string($c['name']),
                        't' => $t->text($c['name']),
                        'lt' => $t->longText($c['name']),
                        'i' => $t->integer($c['name']),
                        'u' => $t->unsignedInteger($c['name']),
                        'd' => $t->decimal($c['name'], 12, 2),
                        'dt' => $t->date($c['name']),
                        'tm' => $t->time($c['name']),
                        'ts' => $t->timestamp($c['name']),
                        'b' => $t->boolean($c['name']),
                        'fk' => $t->unsignedBigInteger($c['name']),
                    };
                    if ($c['type'] === 'fk') {
                        $t->index($c['name']);
                    }
                    if ($c['nullable']) {
                        $col->nullable();
                    }
                    if ($c['default'] !== null) {
                        $col->default($c['default']);
                    }
                }
                $t->timestamps();
            });
        }
    }

    public static function tables(): array
    {
        return \App\Support\SchemaSpec::all();
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::tables())) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
