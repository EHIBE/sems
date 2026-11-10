<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\DTOs\TeamData;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DatabaseTeamList implements TeamList
{
    /**
     * @return array<int, TeamData>
     */
    public function all(): array
    {
        $teams = [];

        foreach (DB::table('teams')->orderBy('id')->get() as $row) {
            $teams[] = $this->toData($row);
        }

        return $teams;
    }

    public function find(int $id): ?TeamData
    {
        $row = DB::table('teams')->where('id', $id)->first();

        return $row instanceof stdClass ? $this->toData($row) : null;
    }

    public function exists(int $id): bool
    {
        return DB::table('teams')->where('id', $id)->exists();
    }

    private function toData(stdClass $row): TeamData
    {
        return new TeamData(
            $this->integer($row, 'id'),
            $this->string($row, 'code'),
            $this->string($row, 'name'),
            $this->string($row, 'squad_name'),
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
