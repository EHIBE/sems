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
        Schema::table('events', function (Blueprint $table): void {
            $table->boolean('is_pageant')->default(false)->after('is_judged');
            $table->foreignId('parent_event_id')->nullable()->after('is_pageant')->constrained('events');
            $table->decimal('segment_weight', 5, 2)->nullable()->after('parent_event_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table events add constraint events_segment_shape check ('
                .'(parent_event_id is null and segment_weight is null) or '
                .'(parent_event_id is not null and is_pageant = 0 and segment_weight > 0 and segment_weight <= 100))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table events drop constraint events_segment_shape');
        }

        Schema::table('events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_event_id');
            $table->dropColumn(['is_pageant', 'segment_weight']);
        });
    }
};
