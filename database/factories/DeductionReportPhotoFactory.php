<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Standings\Models\DeductionReportPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeductionReportPhoto>
 */
final class DeductionReportPhotoFactory extends Factory
{
    /**
     * @var class-string<DeductionReportPhoto>
     */
    protected $model = DeductionReportPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lexify('????????????????????????????????????????');

        return [
            'deduction_report_id' => DeductionReportFactory::new(),
            'disk' => 'local',
            'path' => 'deductions/evidence/'.$name.'.jpg',
            'mime' => 'image/jpeg',
            'size' => 1024,
            'sha256' => hash('sha256', $name),
        ];
    }
}
