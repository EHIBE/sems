<?php

declare(strict_types=1);

namespace App\Features\Settings\Api\Controllers;

use App\Shared\Settings\MaintenanceBanner;
use Illuminate\Http\JsonResponse;

final class ShowMaintenanceBannerController
{
    public function __invoke(MaintenanceBanner $banner): JsonResponse
    {
        return new JsonResponse(['banner' => $banner->text()]);
    }
}
