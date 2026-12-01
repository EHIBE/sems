<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Actions\DeactivateAccountAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Models\User;
use App\Features\Editions\Actions\CloseEditionAction;
use App\Features\Editions\Models\Edition;
use App\Features\PublicRanking\Models\CurtainSchedule;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use ReflectionClass;

final readonly class DemoPurger
{
    public const string DEACTIVATION_REASON = 'The demo is over.';

    public function __construct(
        private Container $container,
        private CloseEditionAction $closeEdition,
        private DeactivateAccountAction $deactivateAccount,
        private UpdateSettingAction $updateSetting,
        private SettingsReader $settings,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function purge(Edition $edition): int
    {
        return $this->database->transaction(function () use ($edition): int {
            $system = ActorData::system();
            $cast = DemoAccounts::load();
            $purgers = $this->purgers();

            foreach ($purgers as $purger) {
                $purger->execute($edition->id);
            }

            StandingsCurtain::query()->where('edition_id', $edition->id)->delete();
            CurtainSchedule::query()->where('edition_id', $edition->id)->delete();
            $snapshots = PublishedSnapshot::query()->where('edition_id', $edition->id)->delete();
            $this->closeEdition->execute($cast->organizer, $edition->id);
            $this->clearPrivacyNotice($cast->organizer);
            $deactivated = $this->deactivateAccounts($cast->adminUser);

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::DemoPurged,
                actor: $system,
                subject: AuditSubject::Edition,
                subjectId: $edition->id,
                editionId: $edition->id,
                after: ['purgers' => count($purgers), 'published_snapshots' => $snapshots, 'accounts_deactivated' => $deactivated],
                reason: 'demo purge',
            ));

            return $deactivated;
        });
    }

    private function clearPrivacyNotice(ActorData $organizer): void
    {
        if ($this->settings->string(SettingKey::PrivacyNotice) !== DemoScenario::PRIVACY_NOTICE) {
            return;
        }

        $this->updateSetting->execute(new UpdateSettingData(SettingKey::PrivacyNotice, ''), $organizer);
    }

    private function deactivateAccounts(ActorData $adminUser): int
    {
        $users = User::query()->whereIn('username', DemoAccounts::usernames())->where('active', true)->whereKeyNot($adminUser->id)->get(['id']);

        foreach ($users as $user) {
            $this->deactivateAccount->execute($adminUser, new AccountTargetData($user->id, self::DEACTIVATION_REASON));
        }

        return $users->count();
    }

    /**
     * @return list<RehearsalPurger>
     */
    private function purgers(): array
    {
        $positioned = [];

        foreach ($this->container->tagged(RehearsalPurger::class) as $purger) {
            if (! $purger instanceof RehearsalPurger) {
                continue;
            }

            $attributes = new ReflectionClass($purger)->getAttributes(PurgeOrder::class);
            $positioned[] = [$attributes === [] ? PHP_INT_MAX : $attributes[0]->newInstance()->position, $purger];
        }

        usort($positioned, static fn (array $left, array $right): int => $left[0] <=> $right[0]);

        return array_map(static fn (array $pair): RehearsalPurger => $pair[1], $positioned);
    }
}
