<?php

declare(strict_types=1);

namespace App\Features\Audit\Actions;

use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ImpersonationContext;
use App\Shared\Support\Clock;
use Illuminate\Http\Request;

final readonly class RecordAuditAction implements AuditRecorder
{
    private const array SECRET_KEYS = ['password', 'pin', 'pin_hash', 'token', 'remember_token', 'secret', 'api_key'];

    public function __construct(
        private Request $request,
        private Clock $clock,
        private ImpersonationContext $impersonation,
    ) {}

    public function execute(AuditEntryData $entry): void
    {
        AuditLogEntry::query()->create([
            'edition_id' => $entry->editionId,
            'occurred_at' => $this->clock->now(),
            'actor_type' => $entry->actor->kind,
            'actor_id' => $entry->actor->id,
            'impersonator_id' => $entry->actor->impersonatorId ?? $entry->actor->impersonatedBy($this->impersonation->impersonatorId())->impersonatorId,
            'action' => $entry->action,
            'subject_type' => $entry->subject,
            'subject_id' => $entry->subjectId,
            'before' => $this->redact($entry->before),
            'after' => $this->redact($entry->after),
            'reason' => $entry->reason,
            'ip' => $this->request->ip(),
            'user_agent' => $this->userAgent(),
        ]);
    }

    private function userAgent(): ?string
    {
        $userAgent = $this->request->userAgent();

        return $userAgent === null ? null : mb_substr($userAgent, 0, 512);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $redacted = [];

        foreach ($values as $key => $value) {
            if (in_array(strtolower($key), self::SECRET_KEYS, true)) {
                $redacted[$key] = '[redacted]';

                continue;
            }

            $redacted[$key] = is_array($value) ? $this->redactNested($value) : $value;
        }

        return $redacted;
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    private function redactNested(array $values): array
    {
        $redacted = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true)) {
                $redacted[$key] = '[redacted]';

                continue;
            }

            $redacted[$key] = is_array($value) ? $this->redactNested($value) : $value;
        }

        return $redacted;
    }
}
