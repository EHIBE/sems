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
        $names = array_column(array_filter(Schema::getForeignKeys('users'), static fn (array $foreignKey): bool => $foreignKey['columns'] === ['team_id']), 'name');

        Schema::table('users', function (Blueprint $table) use ($names): void {
            if (DB::getDriverName() === 'sqlite') {
                $table->dropForeign(['team_id']);

                return;
            }

            foreach ($names as $name) {
                if (is_string($name)) {
                    $table->dropForeign($name);
                }
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('team_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('team_id')->nullable()->after('role')->constrained('teams');
        });
    }
};
