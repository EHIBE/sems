<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\PageantAwardData;

interface PageantAwards
{
    /**
     * @return list<PageantAwardData> The open Best in awards of the pageant that link segments, by title
     */
    public function forPageant(int $pageantId): array;
}
