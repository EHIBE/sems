<?php

declare(strict_types=1);

namespace App\Features\Settings\Models;

use App\Features\Settings\Enums\DocumentKind;
use App\Features\Settings\Enums\DocumentPanel;
use App\Features\Settings\Models\Traits\Forms\DocumentFormTrait;
use App\Features\Settings\Models\Traits\Tables\DocumentTableTrait;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property DocumentKind $kind
 * @property DocumentPanel|null $panel
 * @property string $path
 * @property string $original_name
 * @property int $size
 * @property int $uploaded_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Database\Factories\DocumentFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['title', 'path', 'original_name', 'size', 'uploaded_by'])]
final class Document extends Model
{
    public const string DISK = 'local';

    public const string DIRECTORY = 'documents';

    public const string SHOW_ROUTE = 'staff.documents.show';

    use DocumentFormTrait;
    use DocumentTableTrait;

    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public static function visibleToQuery(Builder $query, ActorData $actor): Builder
    {
        if ($actor->hasRole(Role::Admin)) {
            return $query;
        }

        $panel = DocumentPanel::forRole($actor->role);

        return $query->where(static function (Builder $visible) use ($panel): void {
            $visible->where('kind', DocumentKind::Guideline);

            if ($panel instanceof DocumentPanel) {
                $visible->orWhere(static fn (Builder $manual): Builder => $manual->where('kind', DocumentKind::Manual)->where('panel', $panel));
            }
        });
    }

    /**
     * @return array{title: string, kind: string, panel: string|null, original_name: string, size: int}
     */
    public function auditValues(): array
    {
        return [
            'title' => $this->title,
            'kind' => $this->kind->value,
            'panel' => $this->panel?->value,
            'original_name' => $this->original_name,
            'size' => $this->size,
        ];
    }

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => DocumentKind::class,
            'panel' => DocumentPanel::class,
            'size' => 'integer',
            'uploaded_by' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
