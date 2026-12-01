<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
use Carbon\CarbonImmutable;

final readonly class CurtainRules
{
    public function validate(CurtainData $curtain, CarbonImmutable $now): void
    {
        $headlineLength = mb_strlen($curtain->headline);

        if ($curtain->headline !== trim($curtain->headline)
            || $headlineLength < CurtainData::HEADLINE_MIN_LENGTH
            || $headlineLength > CurtainData::HEADLINE_MAX_LENGTH
            || preg_match('/\p{Cc}/u', $curtain->headline) !== 0) {
            throw InvalidCurtainException::headline();
        }

        if ($curtain->message !== null
            && (mb_strlen($curtain->message) > CurtainData::MESSAGE_MAX_LENGTH || preg_match('/[^\P{Cc}\n]/u', $curtain->message) !== 0)) {
            throw InvalidCurtainException::message();
        }

        if ($curtain->revealAt instanceof CarbonImmutable && ! $curtain->revealAt->greaterThan($now)) {
            throw InvalidCurtainException::revealTime();
        }

        if ($curtain->followUrl !== null && ! $this->isFollowUrl($curtain->followUrl)) {
            throw InvalidCurtainException::followUrl();
        }
    }

    public function isFollowUrl(string $url): bool
    {
        if (mb_strlen($url) > CurtainData::FOLLOW_URL_MAX_LENGTH || preg_match('/[\s\p{Cc}]/u', $url) !== 0) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && in_array($parts['host'] ?? null, CurtainData::FOLLOW_URL_HOSTS, true)
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['port']);
    }
}
