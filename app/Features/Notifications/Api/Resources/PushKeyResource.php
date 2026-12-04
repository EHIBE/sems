<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PushKeyResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly ?string $publicKey)
    {
        parent::__construct($publicKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['public_key' => $this->publicKey];
    }
}
