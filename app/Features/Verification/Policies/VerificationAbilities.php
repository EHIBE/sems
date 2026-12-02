<?php

declare(strict_types=1);

namespace App\Features\Verification\Policies;

final class VerificationAbilities
{
    public const string OPEN = 'verification.open';

    public const string RELEASE = 'verification.release';

    public const string APPROVE = 'verification.approve';

    public const string CORRECT = 'verification.correct';

    public const string REJECT = 'verification.reject';

    public const string LOCK = 'verification.lock';

    public const string REOPEN = 'verification.reopen';

    public const string OPEN_TIEBREAKER = 'verification.open_tiebreaker';

    public const string DISCARD = 'verification.discard';

    public const string WAIVE_PHOTOS = 'verification.waive_photos';

    public const string NOTE = 'verification.note';

    public const string EXPIRE_CLAIMS = 'verification.expire_claims';

    public const string RECORD_SUPERSEDED = 'verification.record_superseded';

    public const string CHECK_QUEUE_AGE = 'verification.check_queue_age';
}
