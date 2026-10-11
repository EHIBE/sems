<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

final class PasswordGenerator
{
    public const int LENGTH = 16;

    private const string LOWERCASE = 'abcdefghijkmnopqrstuvwxyz';

    private const string UPPERCASE = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const string DIGITS = '23456789';

    private const string SYMBOLS = '!#$%*+-=?@';

    public function generate(): string
    {
        $sets = [self::LOWERCASE, self::UPPERCASE, self::DIGITS, self::SYMBOLS];
        $pool = implode('', $sets);

        $characters = array_map($this->pick(...), $sets);

        while (count($characters) < self::LENGTH) {
            $characters[] = $this->pick($pool);
        }

        return implode('', $this->shuffle($characters));
    }

    private function pick(string $set): string
    {
        return $set[random_int(0, strlen($set) - 1)];
    }

    /**
     * @param  array<int, string>  $characters
     * @return array<int, string>
     */
    private function shuffle(array $characters): array
    {
        for ($index = count($characters) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);

            [$characters[$index], $characters[$swap]] = [$characters[$swap], $characters[$index]];
        }

        return $characters;
    }
}
