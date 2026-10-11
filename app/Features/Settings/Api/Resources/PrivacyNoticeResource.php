<?php

declare(strict_types=1);

namespace App\Features\Settings\Api\Resources;

use App\Features\Settings\DTOs\PrivacyNoticeData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PrivacyNoticeResource extends JsonResource
{
    /**
     * @var string|null
     */
    public static $wrap;

    public function __construct(private readonly PrivacyNoticeData $notice)
    {
        parent::__construct($notice);
    }

    /**
     * @return array{notice: string}
     */
    public function toArray(Request $request): array
    {
        return ['notice' => $this->notice->text];
    }
}
