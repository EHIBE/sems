<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Submissions\DTOs\VolunteerResultsPageData;
use App\Features\Submissions\DTOs\VolunteerResultsQueryData;
use App\Features\Submissions\Models\Queries\VolunteerResultQueries;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(SubmissionAbilities::VIEW_OWN_RESULTS)]
final readonly class ListVolunteerResultsAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private VolunteerResultQueries $queries,
    ) {}

    public function execute(ActorData $actor, VolunteerResultsQueryData $query): VolunteerResultsPageData
    {
        $this->authorizer->authorize($actor, 'viewOwn', ResultVersion::class, AuditSubject::ResultVersion, SubmissionAbilities::VIEW_OWN_RESULTS);

        return $this->queries->history((int) $actor->id, $query);
    }
}
