<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Models\Attachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
final class AttachmentFactory extends Factory
{
    /**
     * @var class-string<Attachment>
     */
    protected $model = Attachment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'result_version_id' => ResultVersionFactory::new(),
            'forfeit_report_id' => null,
            'kind' => AttachmentKind::ScoreSheet,
            'disk' => 'local',
            'path' => 'results/0/0/'.fake()->unique()->sha1().'.jpg',
            'mime' => 'image/jpeg',
            'size' => 1024,
            'sha256' => hash('sha256', fake()->unique()->sha1()),
        ];
    }

    public function forVersion(int $versionId): static
    {
        return $this->state(fn (array $attributes): array => ['result_version_id' => $versionId, 'forfeit_report_id' => null]);
    }

    public function forForfeitReport(int $reportId): static
    {
        return $this->state(fn (array $attributes): array => [
            'result_version_id' => null,
            'forfeit_report_id' => $reportId,
            'kind' => AttachmentKind::ForfeitPhoto,
        ]);
    }

    public function lateEvidence(): static
    {
        return $this->state(fn (array $attributes): array => ['kind' => AttachmentKind::LateEvidence]);
    }

    public function storedAt(string $disk, string $path): static
    {
        return $this->state(fn (array $attributes): array => ['disk' => $disk, 'path' => $path]);
    }

    public function webp(): static
    {
        return $this->state(fn (array $attributes): array => ['mime' => 'image/webp']);
    }
}
