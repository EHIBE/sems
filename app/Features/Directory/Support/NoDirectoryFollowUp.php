<?php

declare(strict_types=1);

namespace App\Features\Directory\Support;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;

final readonly class NoDirectoryFollowUp implements DirectoryChangeFollowUp
{
    public function afterDepartmentChange(): void {}

    public function afterCategoryChange(): void {}
}
