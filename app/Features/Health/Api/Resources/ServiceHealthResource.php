<?php

declare(strict_types=1);

namespace App\Features\Health\Api\Resources;

use App\Features\Health\DTOs\ServiceHealthData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ServiceHealthResource extends JsonResource
{
    /**
     * @var string|null
     */
    public static $wrap;

    public function __construct(private readonly ServiceHealthData $health)
    {
        parent::__construct($health);
    }

    /**
     * @return array{status: string}
     */
    public function toArray(Request $request): array
    {
        return ['status' => $this->health->status->value];
    }

    public function withResponse(Request $request, JsonResponse $response): void
    {
        $response->setStatusCode($this->health->status->httpStatus());
        $response->headers->set('Cache-Control', 'no-store');
    }
}
