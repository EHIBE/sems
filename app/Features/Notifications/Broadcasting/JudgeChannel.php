<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Features\Judging\Contracts\JudgeSeats;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Authorization\TokenBearer;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class JudgeChannel
{
    public const string PATTERN = ChannelName::JUDGE_PATTERN;

    public function __construct(private JudgeSeats $seats) {}

    public function join(?object $user, int|string $assignment): bool
    {
        $assignmentId = ChannelName::id($assignment);

        if ($assignmentId === null || ! $user instanceof Actor || ! $user instanceof TokenBearer) {
            return false;
        }

        $actor = $user->toActorData();

        if ($actor->kind !== ActorKind::Judge || $actor->id === null) {
            return false;
        }

        $eventId = $this->seats->eventIdOf($actor->id, $assignmentId);

        if ($eventId === null) {
            return false;
        }

        return $this->holds($user, TokenAbilities::judgeEvent($eventId));
    }

    private function holds(TokenBearer $bearer, string $ability): bool
    {
        $token = $bearer->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return false;
        }

        $abilities = $token->getAttribute('abilities');

        return is_array($abilities) && in_array($ability, $abilities, true);
    }
}
