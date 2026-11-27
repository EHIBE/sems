<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Exceptions\InvalidSlideException;
use App\Features\PublicRanking\Exceptions\SlideUploadThrottledException;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\StoredPhoto;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Connection;
use Psr\Log\LoggerInterface;
use Throwable;

#[RequiresAbility(PublicRankingAccess::MANAGE_SLIDES_ABILITY)]
final readonly class SaveSlideAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private PhotoStore $images,
        private RateLimiter $limiter,
        private LoggerInterface $logger,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, SlideData $input, ?int $slideId = null): Slide
    {
        $this->authorizer->authorizeSlides($actor, $slideId);
        $this->validate($input);

        if ($slideId === null) {
            $this->validateImage($input);
        }

        $stored = $input->image === null ? null : $this->store($actor, $input->image);

        try {
            return $this->database->transaction(fn (): Slide => $slideId === null
                ? $this->create($actor, $input, $stored)
                : $this->update($actor, $input, $slideId, $stored));
        } catch (Throwable $throwable) {
            if ($stored instanceof StoredPhoto) {
                $this->images->delete($stored->disk, $stored->path);
            }

            throw $throwable;
        }
    }

    private function create(ActorData $actor, SlideData $input, ?StoredPhoto $stored): Slide
    {
        $customCount = Slide::query()->where('kind', SlideKind::Image)->lockForUpdate()->count();

        if ($customCount >= SlideData::MAX_CUSTOM_SLIDES) {
            throw InvalidSlideException::tooMany();
        }

        $slide = new Slide([
            'image_path' => $stored?->path,
            'image_alt' => $input->imageAlt,
            'duration_seconds' => $input->durationSeconds,
            'position' => (Slide::query()->orderByDesc('position')->first()->position ?? 0) + 1,
            'is_active' => true,
        ]);
        $slide->kind = SlideKind::Image;
        $slide->save();

        $this->record($actor, $slide, null);

        return $slide;
    }

    private function update(ActorData $actor, SlideData $input, int $slideId, ?StoredPhoto $stored): Slide
    {
        $slide = Slide::query()->lockForUpdate()->findOrFail($slideId);

        if ($slide->kind->isBuiltIn() && ($input->imageAlt !== null || $stored instanceof StoredPhoto)) {
            throw InvalidSlideException::builtInContent();
        }

        $before = $slide->auditValues();
        $previousPath = $slide->image_path;

        $slide->fill(['duration_seconds' => $input->durationSeconds]);

        if (! $slide->kind->isBuiltIn()) {
            $this->requireAltText($input);
            $slide->fill(['image_alt' => $input->imageAlt, 'image_path' => $stored->path ?? $previousPath]);
        }

        if (! $slide->isDirty()) {
            return $slide;
        }

        $slide->save();
        $this->record($actor, $slide, $before);

        if ($stored instanceof StoredPhoto && $previousPath !== null) {
            $this->database->afterCommit(fn () => $this->images->delete(SlideData::DISK, $previousPath));
        }

        return $slide;
    }

    private function store(ActorData $actor, string $image): StoredPhoto
    {
        $key = 'slide-image:'.$actor->id;

        if ($this->limiter->tooManyAttempts($key, SlideData::UPLOADS_PER_MINUTE)) {
            $this->logger->warning('Slide image upload limit reached.', ['actor_id' => $actor->id]);

            throw SlideUploadThrottledException::make();
        }

        $this->limiter->hit($key);

        return $this->images->store($image, SlideData::DIRECTORY);
    }

    /**
     * @param  array<string, mixed>|null  $before
     */
    private function record(ActorData $actor, Slide $slide, ?array $before): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::SlideshowUpdated,
            actor: $actor,
            subject: AuditSubject::Slide,
            subjectId: $slide->id,
            before: $before,
            after: [...$slide->auditValues(), 'image_replaced' => $before !== null && $slide->wasChanged('image_path')],
        ));
    }

    private function validateImage(SlideData $input): void
    {
        if ($input->image === null) {
            throw InvalidSlideException::imageRequired();
        }

        $this->requireAltText($input);
    }

    private function requireAltText(SlideData $input): void
    {
        if ($input->imageAlt === null) {
            throw InvalidSlideException::altText();
        }
    }

    private function validate(SlideData $input): void
    {
        if ($input->durationSeconds !== null
            && ($input->durationSeconds < SlideData::MIN_SECONDS || $input->durationSeconds > SlideData::MAX_SECONDS)) {
            throw InvalidSlideException::duration();
        }

        if ($input->imageAlt !== null
            && (mb_strlen($input->imageAlt) > SlideData::ALT_MAX_LENGTH || preg_match('/\p{Cc}/u', $input->imageAlt) !== 0)) {
            throw InvalidSlideException::altText();
        }
    }
}
