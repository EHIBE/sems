<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('departments', 'teams');

        Schema::table('teams', function (Blueprint $table): void {
            $table->renameColumn('team_name', 'squad_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('department_id', 'team_id');
        });

        Schema::table('event_entries', function (Blueprint $table): void {
            $table->renameColumn('department_id', 'team_id');
        });

        Schema::table('tie_decisions', function (Blueprint $table): void {
            $table->renameColumn('department_ids', 'team_ids');
        });
    }

    public function down(): void
    {
        Schema::table('tie_decisions', function (Blueprint $table): void {
            $table->renameColumn('team_ids', 'department_ids');
        });

        Schema::table('event_entries', function (Blueprint $table): void {
            $table->renameColumn('team_id', 'department_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('team_id', 'department_id');
        });

        Schema::table('teams', function (Blueprint $table): void {
            $table->renameColumn('squad_name', 'team_name');
        });

        Schema::rename('teams', 'departments');
    }
};
