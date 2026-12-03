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
        $names = array_column(array_filter(Schema::getForeignKeys('users'), static fn (array $foreignKey): bool => $foreignKey['columns'] === ['department_id']), 'name');

        Schema::table('users', function (Blueprint $table) use ($names): void {
            if (DB::getDriverName() === 'sqlite') {
                $table->dropForeign(['department_id']);
            } else {
                foreach ($names as $name) {
                    if (is_string($name)) {
                        $table->dropForeign($name);
                    }
                }
            }

            $table->dropSoftDeletes();
            $table->dropColumn(['department_id', 'active', 'must_change_password']);
            $table->dropIndex(['role']);
            $table->dropColumn('role');
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
