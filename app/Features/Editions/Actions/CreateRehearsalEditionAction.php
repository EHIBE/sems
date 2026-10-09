<?php

declare(strict_types=1);

namespace App\Features\Editions\Actions;

use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Support\EditionAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(EditionPolicy::MANAGE_ABILITY)]
final readonly class CreateRehearsalEditionAction
{
    public function __construct(
        private EditionAuthorizer $authorizer,
        private SaveEditionAction $saveEdition,
    ) {}

    public function execute(ActorData $actor, CreateRehearsalEditionData $input): EditionData
    {
        $this->authorizer->authorizeEdition($actor, 'createRehearsal');

        return $this->saveEdition->execute($actor, new SaveEditionData(
            id: null,
            name: $input->name,
            year: $input->year,
            startsOn: $input->startsOn,
            endsOn: $input->endsOn,
            releaseDelayMinutes: $input->releaseDelayMinutes,
            kind: EditionKind::Rehearsal,
        ));
    }
}
