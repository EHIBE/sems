<?php

declare(strict_types=1);

namespace Tests\Architecture;

final class FeatureMap
{
    private const array DEPENDENCIES = [
        'Accounts' => ['Directory'],
        'Settings' => [],
        'Audit' => [],
        'Directory' => [],
        'Editions' => ['Settings'],
        'Events' => ['Accounts', 'Editions', 'Directory', 'Audit'],
        'Scoring' => ['Events'],
        'Submissions' => ['Events', 'Accounts', 'Audit', 'Scoring'],
        'Judging' => ['Events', 'Scoring', 'Submissions', 'Accounts', 'Audit'],
        'Verification' => ['Submissions', 'Events', 'Scoring', 'Editions', 'Standings', 'Settings', 'Audit', 'Accounts'],
        'Standings' => ['Submissions', 'Events', 'Editions', 'Scoring'],
        'PublicRanking' => ['Standings', 'Submissions', 'Editions', 'Directory', 'Settings', 'Audit', 'Events'],
        'Notifications' => ['Accounts', 'Settings', 'Editions', 'Events', 'Judging'],
        'Reporting' => ['Editions'],
        'Health' => ['Submissions', 'Editions'],
        'Telegram' => [],
        'Coverage' => ['Editions', 'Events', 'Scoring'],
    ];

    private const array EVENT_LISTENERS = ['Notifications', 'Health', 'Telegram'];

    private const array READ_SIDE = ['Reporting', 'Telegram'];

    private const array INTERNAL_NAMESPACES = ['Api', 'Listeners', 'Models', 'Policies', 'Providers'];

    private const array PUBLIC_NAMESPACES = ['Actions', 'Contracts', 'DTOs', 'Enums', 'Events', 'Exceptions'];

    /**
     * @return array<int, string>
     */
    public static function features(): array
    {
        return array_keys(self::DEPENDENCIES);
    }

    /**
     * @return array<int, string>
     */
    public static function allowedDependencies(string $feature): array
    {
        return self::DEPENDENCIES[$feature];
    }

    /**
     * @return array<int, string>
     */
    public static function forbiddenNamespaces(string $feature): array
    {
        $forbidden = [];

        foreach (self::features() as $other) {
            if ($other === $feature) {
                continue;
            }

            foreach (self::forbiddenSubNamespaces($feature, $other) as $subNamespace) {
                $forbidden[] = 'App\\Features\\'.$other.'\\'.$subNamespace;
            }
        }

        return $forbidden;
    }

    /**
     * @return array<int, string>
     */
    private static function forbiddenSubNamespaces(string $feature, string $other): array
    {
        if (in_array($feature, self::READ_SIDE, true)) {
            return self::INTERNAL_NAMESPACES;
        }

        if (in_array($other, self::allowedDependencies($feature), true)) {
            return self::INTERNAL_NAMESPACES;
        }

        $forbidden = [...self::INTERNAL_NAMESPACES, ...self::PUBLIC_NAMESPACES];

        if (in_array($feature, self::EVENT_LISTENERS, true)) {
            return array_values(array_diff($forbidden, ['Events']));
        }

        return $forbidden;
    }
}
