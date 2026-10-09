<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models;

use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $result_version_id
 * @property int|null $forfeit_report_id
 * @property AttachmentKind $kind
 * @property string $disk
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property string $sha256
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\AttachmentFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['result_version_id', 'forfeit_report_id', 'kind', 'disk', 'path', 'mime', 'size', 'sha256'])]
final class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected static function newFactory(): AttachmentFactory
    {
        return AttachmentFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('An attachment');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('An attachment');
        });
    }

    public function toData(): AttachmentData
    {
        return new AttachmentData(
            id: $this->id,
            resultVersionId: $this->result_version_id,
            forfeitReportId: $this->forfeit_report_id,
            kind: $this->kind,
            mime: $this->mime,
            size: $this->size,
            createdAt: $this->created_at,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result_version_id' => 'integer',
            'forfeit_report_id' => 'integer',
            'kind' => AttachmentKind::class,
            'size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
