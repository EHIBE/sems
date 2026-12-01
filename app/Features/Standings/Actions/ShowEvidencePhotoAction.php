<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\EvidencePhotoFileData;
use App\Features\Standings\Exceptions\EvidencePhotoNotFoundException;
use App\Features\Standings\Models\DeductionReportPhoto;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(StandingsAccess::VIEW_DEDUCTION_REPORTS_ABILITY)]
final readonly class ShowEvidencePhotoAction
{
    public function __construct(private StandingsAuthorizer $authorizer) {}

    public function execute(ActorData $actor, int $photoId): EvidencePhotoFileData
    {
        $this->authorizer->authorizeDeductionReportView($actor);

        $photo = DeductionReportPhoto::query()->find($photoId, ['id', 'disk', 'path', 'mime']);

        if (! $photo instanceof DeductionReportPhoto) {
            throw EvidencePhotoNotFoundException::for($photoId);
        }

        return new EvidencePhotoFileData($photo->disk, $photo->path, $photo->mime);
    }
}
