<?php

declare(strict_types=1);

namespace App\Features\Directory\Tests\Support;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use RuntimeException;

final class RecordingDirectoryFollowUp implements DirectoryChangeFollowUp
{
    public int $departmentChanges = 0;

    public int $categoryChanges = 0;

    public function __construct(private readonly bool $fails = false) {}

    public function afterDepartmentChange(): void
    {
        $this->departmentChanges++;
        $this->failIfAsked();
    }

    public function afterCategoryChange(): void
    {
        $this->categoryChanges++;
        $this->failIfAsked();
    }

    private function failIfAsked(): void
    {
        if ($this->fails) {
            throw new RuntimeException('The standings could not be refreshed.');
        }
    }
}
