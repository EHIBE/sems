<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Middleware;

use App\Features\Judging\Models\Judge;
use App\Features\Judging\Support\JudgeToken;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\Actor;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureJudgeToken
{
    public const string NOT_A_JUDGE_TOKEN = 'judging.not_a_judge_token';

    public function __construct(private JudgingAuthorizer $authorizer) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user(JudgeToken::GUARD);

        if ($user instanceof Judge && JudgeToken::eventId($user) !== null) {
            return $next($request);
        }

        if ($user instanceof Actor) {
            $this->authorizer->deny($user->toActorData(), self::NOT_A_JUDGE_TOKEN, AuditSubject::Event, null, null);
        }

        throw new AuthorizationException;
    }
}
