<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final class DemoCredentials
{
    /**
     * @var list<array{string, string, string}>
     */
    private array $rows = [];

    public function add(string $account, string $login, string $secret): void
    {
        $this->rows[] = [$account, $login, $secret];
    }

    /**
     * @return list<array{string, string, string}>
     */
    public function rows(): array
    {
        return $this->rows;
    }
}
