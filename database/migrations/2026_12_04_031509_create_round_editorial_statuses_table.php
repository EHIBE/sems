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
        Schema::create('round_editorial_statuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->unique('round_editorial_statuses_round_unique')->constrained('rounds')->cascadeOnDelete();
            $table->string('status');
            $table->string('post_url', 2048)->nullable();
            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("alter table round_editorial_statuses add constraint round_editorial_statuses_status_known check (status in ('pending', 'pubmat_created', 'posted'))");
            DB::statement("alter table round_editorial_statuses add constraint round_editorial_statuses_post_url_https check (post_url is null or post_url like 'https://%')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('round_editorial_statuses');
    }
};
