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
        Schema::table('volunteer_assignments', function (Blueprint $table): void {
            $table->foreignId('round_id')->nullable()->after('event_id')->constrained('rounds');
            $scopeKey = $table->unsignedBigInteger('scope_key')->after('round_id');

            if (DB::getDriverName() === 'sqlite') {
                $scopeKey->virtualAs('coalesce(round_id, 0)');
            } else {
                $scopeKey->storedAs('coalesce(round_id, 0)');
            }
        });

        Schema::table('volunteer_assignments', function (Blueprint $table): void {
            $table->unique(['event_id', 'scope_key', 'user_id']);
            $table->unique(['event_id', 'scope_key', 'primary_slot']);
            $table->index(['user_id', 'round_id']);
            $table->dropUnique(['event_id', 'user_id']);
            $table->dropUnique(['event_id', 'primary_slot']);
        });
    }

    public function down(): void
    {
        $roundRows = DB::table('volunteer_assignments')->whereNotNull('round_id')->orderBy('id')->get(['id', 'event_id', 'user_id']);

        foreach ($roundRows as $row) {
            $hasWholeEventRow = DB::table('volunteer_assignments')
                ->where('event_id', $row->event_id)
                ->where('user_id', $row->user_id)
                ->whereNull('round_id')
                ->exists();

            if ($hasWholeEventRow) {
                DB::table('volunteer_assignments')->where('id', $row->id)->delete();

                continue;
            }

            DB::table('volunteer_assignments')->where('id', $row->id)->update(['round_id' => null, 'is_primary' => false]);
        }

        Schema::table('volunteer_assignments', function (Blueprint $table): void {
            $table->unique(['event_id', 'user_id']);
            $table->unique(['event_id', 'primary_slot']);
            $table->index('user_id');
            $table->dropIndex(['user_id', 'round_id']);
            $table->dropUnique(['event_id', 'scope_key', 'user_id']);
            $table->dropUnique(['event_id', 'scope_key', 'primary_slot']);
        });

        Schema::table('volunteer_assignments', function (Blueprint $table): void {
            $table->dropColumn('scope_key');
            $table->dropConstrainedForeignId('round_id');
        });
    }
};
