<?php

declare(strict_types=1);

namespace App\Features\Verification\Contracts;

use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;

interface PendingReviews
{
    /**
     * @return list<ReviewQueueRowData> The oldest waiting results of the current edition first
     */
    public function rows(ReviewQueueFilter $filter): array;
}
