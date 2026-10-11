<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Models\Category;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class DeleteCategoryAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $categoryId): void
    {
        $this->access->authorizeManagement($actor, AuditSubject::Category, $categoryId);

        try {
            $this->database->transaction(function () use ($actor, $categoryId): void {
                $this->delete($actor, $categoryId);
            });
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw RecordInUseException::for('category', $queryException);
        }
    }

    private function delete(ActorData $actor, int $categoryId): void
    {
        $category = Category::query()->lockForUpdate()->findOrFail($categoryId);
        /** @var array<string, mixed> $before */
        $before = Arr::except($category->getAttributes(), ['id', 'created_at', 'updated_at']);

        $category->delete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Category,
            subjectId: $categoryId,
            before: $before,
        ));
    }
}
