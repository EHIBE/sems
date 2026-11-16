<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Features\Notifications\Enums\RecipientGroup;

final class ChannelName
{
    public const string TABULATOR_PATTERN = 'role.tabulator.{edition}';

    public const string ORGANIZER_PATTERN = 'role.organizer.{edition}';

    public const string PUBLICATION_PATTERN = 'role.publication.{edition}';

    public const string ADMIN_PATTERN = 'role.admin';

    public const string USER_PATTERN = 'user.{id}';

    public const string JUDGE_PATTERN = 'judge.{assignment}';

    public static function role(RecipientGroup $group, ?int $editionId): ?string
    {
        if ($group === RecipientGroup::Admin) {
            return self::ADMIN_PATTERN;
        }

        if ($editionId === null) {
            return null;
        }

        return match ($group) {
            RecipientGroup::Tabulator => 'role.tabulator.'.$editionId,
            RecipientGroup::Organizer => 'role.organizer.'.$editionId,
            RecipientGroup::Publication => 'role.publication.'.$editionId,
            RecipientGroup::Volunteer, RecipientGroup::AssignedVolunteers, RecipientGroup::Judge, RecipientGroup::AssignedJudges => null,
        };
    }

    public static function user(int $userId): string
    {
        return 'user.'.$userId;
    }

    public static function judge(int $assignmentId): string
    {
        return 'judge.'.$assignmentId;
    }

    public static function id(int|string $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (preg_match('/^[1-9]\d{0,17}$/', $value) !== 1) {
            return null;
        }

        return (int) $value;
    }
}
