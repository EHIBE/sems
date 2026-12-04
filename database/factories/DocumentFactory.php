<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Accounts\Models\User;
use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
final class DocumentFactory extends Factory
{
    /**
     * @var class-string<Document>
     */
    protected $model = Document::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Official guidelines',
            'kind' => DocumentKind::Guideline,
            'panel' => null,
            'path' => Document::DIRECTORY.'/'.Str::random(40).'.pdf',
            'original_name' => 'guidelines.pdf',
            'size' => 1024,
            'uploaded_by' => User::factory()->organizer(),
        ];
    }

    public function manualFor(DocumentPanel $panel): static
    {
        return $this->state(fn (array $attributes): array => [
            'title' => 'Manual',
            'kind' => DocumentKind::Manual,
            'panel' => $panel,
            'uploaded_by' => User::factory()->admin(),
        ]);
    }
}
