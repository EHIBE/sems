<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class RedirectToLandingPage
{
    public function __invoke(): RedirectResponse
    {
        $landing = PanelLanding::tryFrom(Filament::getCurrentOrDefaultPanel()?->getId() ?? '');

        if (! $landing instanceof PanelLanding) {
            throw new NotFoundHttpException;
        }

        return redirect()->to($landing->url());
    }
}
