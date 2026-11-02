<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\CategoryData;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class SaveCategoryAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private DirectoryChangeFollowUp $followUp,
    ) {}

    public function execute(ActorData $actor, SaveCategoryData $input): CategoryData
    {
        $this->access->authorizeManagement($actor, AuditSubject::Category, $input->id);

        try {
            return $this->database->transaction(fn (): CategoryData => $this->save($actor, $input));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw DuplicateRecordException::for('category', 'slug', $uniqueConstraintViolationException);
        }
    }

    private function save(ActorData $actor, SaveCategoryData $input): CategoryData
    {
        $category = $input->id === null
            ? new Category
            : Category::query()->lockForUpdate()->findOrFail($input->id);

        $original = $category->getAttributes();

        $category->fill([
            'slug' => $input->slug,
            'name' => $input->name,
            'color_token' => $input->colorToken,
            'sort' => $input->sort,
        ]);

        $changes = $category->getDirty();

        if ($changes === []) {
            return $category->toData();
        }

        $category->save();

        /** @var array<string, mixed> $before */
        $before = Arr::only($original, array_keys($changes));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Category,
            subjectId: $category->id,
            before: $input->id === null ? null : $before,
            after: $changes,
        ));

        if ($input->id !== null && array_key_exists('name', $changes)) {
            $this->followUp->afterCategoryChange();
        }

        return $category->toData();
    }
}
