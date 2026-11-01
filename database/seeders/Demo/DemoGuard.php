<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Directory\Models\Department;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Models\Edition;
use Illuminate\Contracts\Config\Repository;

final readonly class DemoGuard
{
    private const array ENVIRONMENTS = ['local', 'testing'];

    public function __construct(private Repository $config) {}

    public function refusalToSeed(): ?string
    {
        return $this->refusalForEnvironment()
            ?? $this->refusalForReferenceData()
            ?? $this->refusalForEditions()
            ?? $this->refusalForAccounts();
    }

    public function refusalForEnvironment(): ?string
    {
        return in_array($this->config->get('app.env'), self::ENVIRONMENTS, true)
            ? null
            : 'The demo data runs only when APP_ENV is local or testing. Nothing was changed.';
    }

    public static function demoEdition(): ?Edition
    {
        return Edition::query()
            ->where('kind', EditionKind::Real)
            ->where('name', DemoScenario::EDITION_NAME)
            ->orderByDesc('id')
            ->first();
    }

    private function refusalForReferenceData(): ?string
    {
        return Department::query()->exists()
            ? null
            : 'Run php artisan db:seed first: the departments, categories and venues are missing. Nothing was changed.';
    }

    private function refusalForEditions(): ?string
    {
        $real = Edition::query()->where('kind', EditionKind::Real)->first(['id', 'name']);

        return $real instanceof Edition
            ? 'A real edition already exists ("'.$real->name.'"). The demo needs the only real edition, so it was not seeded. Nothing was changed.'
            : null;
    }

    private function refusalForAccounts(): ?string
    {
        return DemoAccounts::anyExists()
            ? 'A demo.* account already exists. Use a fresh local database for a new demo. Nothing was changed.'
            : null;
    }
}
