<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Directory\DTOs\DepartmentData;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DatabaseDepartmentList implements DepartmentList
{
    /**
     * @return array<int, DepartmentData>
     */
    public function all(): array
    {
        $departments = [];

        foreach (DB::table('departments')->orderBy('id')->get() as $row) {
            $departments[] = $this->toData($row);
        }

        return $departments;
    }

    public function find(int $id): ?DepartmentData
    {
        $row = DB::table('departments')->where('id', $id)->first();

        return $row instanceof stdClass ? $this->toData($row) : null;
    }

    public function exists(int $id): bool
    {
        return DB::table('departments')->where('id', $id)->exists();
    }

    private function toData(stdClass $row): DepartmentData
    {
        return new DepartmentData(
            $this->integer($row, 'id'),
            $this->string($row, 'code'),
            $this->string($row, 'name'),
            $this->string($row, 'team_name'),
            $this->string($row, 'color_fill'),
            $this->string($row, 'color_text'),
            null,
            null,
        );
    }

    private function string(stdClass $row, string $column): string
    {
        $value = $row->{$column} ?? null;

        return is_string($value) ? $value : '';
    }

    private function integer(stdClass $row, string $column): int
    {
        $value = $row->{$column} ?? null;

        return is_numeric($value) ? (int) $value : 0;
    }
}
