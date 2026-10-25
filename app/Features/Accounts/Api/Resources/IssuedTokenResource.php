<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Resources;

use App\Features\Accounts\DTOs\IssuedTokenData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class IssuedTokenResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly IssuedTokenData $token)
    {
        parent::__construct($token);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->token->plainTextToken,
            'expires_at' => $this->token->expiresAt->setTimezone($this->timezone())->toIso8601String(),
            'abilities' => $this->token->profile->abilities,
            'user' => ProfileResource::payload($this->token->profile),
        ];
    }

    private function timezone(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) ? $timezone : 'Asia/Manila';
    }
}
