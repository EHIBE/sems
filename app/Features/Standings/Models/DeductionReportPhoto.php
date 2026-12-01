<?php

declare(strict_types=1);

namespace App\Features\Standings\Models;

use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\DeductionReportPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $deduction_report_id
 * @property string $disk
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property string $sha256
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\DeductionReportPhotoFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['deduction_report_id', 'disk', 'path', 'mime', 'size', 'sha256'])]
final class DeductionReportPhoto extends Model
{
    /** @use HasFactory<DeductionReportPhotoFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'deduction_report_photos';

    protected static function newFactory(): DeductionReportPhotoFactory
    {
        return DeductionReportPhotoFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('An evidence photo');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deduction_report_id' => 'integer',
            'size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
