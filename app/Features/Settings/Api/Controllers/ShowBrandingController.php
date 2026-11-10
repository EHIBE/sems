<?php

declare(strict_types=1);

namespace App\Features\Settings\Api\Controllers;

use App\Shared\Settings\Branding;
use Illuminate\Http\JsonResponse;

final class ShowBrandingController
{
    public function __invoke(Branding $branding): JsonResponse
    {
        return new JsonResponse($branding->publicData());
    }
}
