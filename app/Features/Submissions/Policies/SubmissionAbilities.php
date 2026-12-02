<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

final class SubmissionAbilities
{
    public const string SUBMIT = 'submissions.submit';

    public const string EDIT = 'submissions.edit';

    public const string TRANSITION = 'submissions.transition';

    public const string REVISE = 'submissions.revise';

    public const string MARK_PUBLISHED = 'submissions.mark_published';

    public const string ATTACH_PHOTO = 'submissions.attach_photo';

    public const string ENTER_SEGMENT_SCORES = 'submissions.enter_segment_scores';

    public const string REPORT_FORFEIT = 'submissions.report_forfeit';

    public const string ATTACH_FORFEIT_PHOTO = 'submissions.attach_forfeit_photo';

    public const string RESOLVE_FORFEIT = 'submissions.resolve_forfeit';

    public const string PRUNE_IDEMPOTENCY_KEYS = 'submissions.prune_idempotency_keys';

    public const string VIEW_OWN_RESULTS = 'submissions.view_own_results';

    public const string VIEW_EVENT = 'submissions.view_event';

    public const string VIEW_ATTACHMENT = 'submissions.view_attachment';
}
