<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\Settings\MaintenanceBanner;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'maintenance' => fn (MaintenanceBanner $banner): string => $banner->text(),
        ];
    }
}
