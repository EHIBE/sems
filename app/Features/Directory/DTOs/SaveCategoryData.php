<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

use Illuminate\Support\Arr;
use InvalidArgumentException;

final readonly class SaveCategoryData
{
    public function __construct(
        public ?int $id,
        public string $slug,
        public string $name,
        public string $colorToken,
        public int $sort,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        $sort = Arr::get($data, 'sort');

        if (is_string($sort) && ctype_digit($sort)) {
            $sort = (int) $sort;
        }

        if (! is_int($sort)) {
            throw new InvalidArgumentException('The sort value must be a whole number.');
        }

        return new self(
            id: $id,
            slug: Arr::string($data, 'slug'),
            name: Arr::string($data, 'name'),
            colorToken: Arr::string($data, 'color_token'),
            sort: $sort,
        );
    }
}
