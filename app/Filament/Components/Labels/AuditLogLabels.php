<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Settings\BrandingLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

final class AuditLogLabels
{
    public static function actor(AuditLogEntry $entry): string
    {
        if ($entry->actor_id === null) {
            return $entry->actor_type->value;
        }

        $actor = $entry->actor_type->value.' #'.$entry->actor_id;

        if ($entry->impersonator_id === null) {
            return $actor;
        }

        return ActorKind::User->value.' #'.$entry->impersonator_id.' as '.$actor;
    }

    public static function subject(AuditLogEntry $entry): ?string
    {
        if ($entry->subject_type === null) {
            return null;
        }

        if ($entry->subject_id === null) {
            return $entry->subject_type->value;
        }

        return $entry->subject_type->value.' #'.$entry->subject_id;
    }

    public static function edition(AuditLogEntry $entry): ?string
    {
        if ($entry->edition_id === null) {
            return null;
        }

        return 'Edition #'.$entry->edition_id;
    }

    public static function action(AuditAction $action): string
    {
        $words = str_replace(['.', '_'], ' ', $action->value);

        return preg_replace_callback('/\bcoa\b/', BrandingLabel::tabulator(...), ucfirst($words)) ?? ucfirst($words);
    }

    public static function actionGroup(AuditAction $action): string
    {
        return Str::before($action->value, '.');
    }

    public static function actionColor(AuditAction $action): string
    {
        return match ($action) {
            AuditAction::ResultApproved, AuditAction::ResultLocked, AuditAction::ResultPublished, AuditAction::ForfeitConfirmed => 'success',
            AuditAction::ResultRejected, AuditAction::EntryDisqualified, AuditAction::JudgeLockout, AuditAction::ForfeitDismissed => 'danger',
            default => self::groupColor(self::actionGroup($action)),
        };
    }

    public static function actionIcon(AuditAction $action): Heroicon
    {
        return match (self::actionGroup($action)) {
            'result' => Heroicon::OutlinedClipboardDocumentCheck,
            'forfeit', 'entry' => Heroicon::OutlinedFlag,
            'judge', 'judging' => Heroicon::OutlinedStar,
            'auth' => Heroicon::OutlinedShieldExclamation,
            'account' => Heroicon::OutlinedUserCircle,
            'event', 'round', 'points_table' => Heroicon::OutlinedCalendarDays,
            'settings', 'edition', 'directory' => Heroicon::OutlinedCog6Tooth,
            'standings', 'tie' => Heroicon::OutlinedTrophy,
            'deliberation', 'deduction' => Heroicon::OutlinedScale,
            'deduction_report' => Heroicon::OutlinedDocumentMagnifyingGlass,
            'addition' => Heroicon::OutlinedPlusCircle,
            'release' => Heroicon::OutlinedMegaphone,
            'rehearsal', 'demo' => Heroicon::OutlinedArrowPath,
            'backup' => Heroicon::OutlinedCloudArrowUp,
            'job' => Heroicon::OutlinedQueueList,
            default => Heroicon::OutlinedClipboardDocumentList,
        };
    }

    public static function actorKind(ActorKind $kind): string
    {
        return match ($kind) {
            ActorKind::User => 'User',
            ActorKind::Judge => 'Judge',
            ActorKind::System => 'System',
        };
    }

    public static function actorKindColor(ActorKind $kind): string
    {
        return match ($kind) {
            ActorKind::User => 'primary',
            ActorKind::Judge => 'info',
            ActorKind::System => 'gray',
        };
    }

    public static function actorKindIcon(ActorKind $kind): Heroicon
    {
        return match ($kind) {
            ActorKind::User => Heroicon::OutlinedUser,
            ActorKind::Judge => Heroicon::OutlinedStar,
            ActorKind::System => Heroicon::OutlinedCpuChip,
        };
    }

    public static function subjectType(AuditSubject $subject): string
    {
        if ($subject === AuditSubject::LegacyDepartment) {
            return 'Team';
        }

        return ucfirst(str_replace('_', ' ', $subject->value));
    }

    /**
     * @param  array<array-key, mixed>|null  $values
     * @return array<string, string>
     */
    public static function pairs(?array $values): array
    {
        if ($values === null) {
            return [];
        }

        $pairs = [];

        foreach ($values as $key => $value) {
            $role = $key === 'role' && is_string($value) ? Role::fromStored($value) : null;
            $pairs[(string) $key] = $role instanceof Role ? BrandingLabel::role($role) : self::text($value);
        }

        return $pairs;
    }

    private static function groupColor(string $group): string
    {
        return match ($group) {
            'result', 'forfeit', 'entry' => 'primary',
            'judge', 'judging' => 'info',
            'auth' => 'danger',
            'account', 'rehearsal', 'demo' => 'warning',
            'standings', 'tie', 'release', 'addition' => 'success',
            'deliberation', 'deduction', 'deduction_report' => 'warning',
            default => 'gray',
        };
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
