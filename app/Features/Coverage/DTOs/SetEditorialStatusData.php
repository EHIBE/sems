<?php

declare(strict_types=1);

namespace App\Features\Coverage\DTOs;

use App\Features\Coverage\Enums\EditorialStatus;
use Illuminate\Support\Arr;

final readonly class SetEditorialStatusData
{
    public function __construct(
        public int $roundId,
        public EditorialStatus $status,
        public ?string $postUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(int $roundId, array $data): self
    {
        $status = Arr::get($data, 'status');
        $url = Arr::get($data, 'post_url');
        $trimmed = is_string($url) ? trim($url) : '';

        return new self(
            roundId: $roundId,
            status: $status instanceof EditorialStatus ? $status : EditorialStatus::from(Arr::string($data, 'status')),
            postUrl: $trimmed === '' ? null : $trimmed,
        );
    }
}
