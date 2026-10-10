<?php

declare(strict_types=1);

namespace App\Features\Judging\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class JudgingAccess
{
    public const string MANAGE_SETUP_ABILITY = 'judging.manage_setup';

    public const string REQUEST_UNLOCK_ABILITY = 'judging.request_unlock';

    public const string UNLOCK_ABILITY = 'judging.unlock';

    public const string ENTER_SCORES_ABILITY = 'judging.enter_scores';

    public const string ANSWER_REQUEST_ABILITY = 'judging.answer_request';

    public const string SCORE_ABILITY = 'judging.score';

    public const string TABULATE_ABILITY = 'judging.tabulate';

    public const string CREATE_SETUP_ABILITY = 'judging.create_setup';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canViewProgress(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff);
    }

    public function canViewJudgeRecords(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember);
    }

    public function canManageSetup(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer, Role::JpgAdmin);
    }

    public function canUseResetTools(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin);
    }

    public function canRequestUnlock(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer);
    }

    public function canUnlock(ActorData $actor): bool
    {
        return $actor->hasRole(Role::CoaMember);
    }

    public function canEnterScores(ActorData $actor): bool
    {
        return $actor->hasRole(Role::CoaMember);
    }

    public function canAnswerRequest(ActorData $actor): bool
    {
        return $actor->hasRole(Role::CoaMember);
    }

    public function canViewUnlockRequests(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer, Role::CoaMember);
    }

    public function canScore(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::Judge && $actor->id !== null;
    }

    public function isSystem(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }
}
