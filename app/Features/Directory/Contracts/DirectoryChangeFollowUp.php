<?php

declare(strict_types=1);

namespace App\Features\Directory\Contracts;

interface DirectoryChangeFollowUp
{
    public function afterDepartmentChange(): void;

    public function afterCategoryChange(): void;
}
