<?php

declare(strict_types=1);

namespace App\Features\Audit\Providers;

use App\Features\Audit\Actions\RecordAuditAction;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Shared\Audit\AuditRecorder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AuditFeatureProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditRecorder::class, RecordAuditAction::class);
    }

    public function boot(): void
    {
        Gate::policy(AuditLogEntry::class, AuditLogEntryPolicy::class);
    }
}
