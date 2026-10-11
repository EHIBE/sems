<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Resources;

use App\Features\Judging\DTOs\IssuedJudgeTokenData;
use App\Features\Judging\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class JudgeTokenResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly IssuedJudgeTokenData $token)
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
            'expires_at' => DisplayTime::iso($this->token->expiresAt),
            'abilities' => $this->token->abilities,
            'judge' => [
                'handle' => $this->token->handle,
                'name' => $this->token->name,
                'assignment_id' => $this->token->assignmentId,
            ],
        ];
    }
}
