<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array TRIGGERS = [
        'audit_log_refuse_update' => 'UPDATE',
        'audit_log_refuse_delete' => 'DELETE',
    ];

    public function up(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        foreach (self::TRIGGERS as $name => $event) {
            DB::unprepared($isSqlite
                ? "CREATE TRIGGER {$name} BEFORE {$event} ON audit_log BEGIN SELECT RAISE(ABORT, 'audit_log is append only'); END"
                : "CREATE TRIGGER {$name} BEFORE {$event} ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log is append only'");
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TRIGGERS) as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }
    }
};
