<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum AttachmentKind: string
{
    case ScoreSheet = 'score_sheet';
    case LateEvidence = 'late_evidence';
    case ForfeitPhoto = 'forfeit_photo';
}
