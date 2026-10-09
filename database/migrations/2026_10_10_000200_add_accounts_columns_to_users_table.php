<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('role')->default('volunteer')->index()->after('password');
            $table->foreignId('department_id')->nullable()->after('role')->constrained('departments');
            $table->boolean('active')->default(true)->after('department_id');
            $table->boolean('must_change_password')->default(true)->after('active');
            $table->softDeletes();
        });

        foreach (DB::table('users')->whereNull('username')->pluck('id') as $id) {
            if (is_int($id) || is_string($id)) {
                DB::table('users')->where('id', $id)->update(['username' => 'user'.$id]);
            }
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->nullable(false)->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['department_id']);
            $table->dropSoftDeletes();
            $table->dropColumn(['department_id', 'active', 'must_change_password']);
            $table->dropIndex(['role']);
            $table->dropColumn('role');
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
