<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array RENAMES = [
        'jpg_admin' => 'admin',
        'ssg_officer' => 'organizer',
        'coa_member' => 'tabulator',
        'tvp_staff' => 'publication',
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $old => $new) {
            DB::table('users')->where('role', $old)->update(['role' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::RENAMES as $old => $new) {
            DB::table('users')->where('role', $new)->update(['role' => $old]);
        }
    }
};
