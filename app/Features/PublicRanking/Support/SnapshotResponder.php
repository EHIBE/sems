<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class SnapshotResponder
{
    public const int MAX_AGE_SECONDS = 15;

    public const int STALE_WHILE_REVALIDATE_SECONDS = 60;

    public function __construct(private SnapshotJson $json) {}

    public function respond(Request $request, int $version, string $body): Response
    {
        $response = new Response($body, Response::HTTP_OK, ['Content-Type' => 'application/json']);

        $response->setEtag($this->json->etag($version, $body));
        $this->cacheable($response);
        $response->isNotModified($request);

        return $response;
    }

    public function missing(): Response
    {
        $response = new Response(
            '{"message":"Standings will appear after the first verified result is released."}',
            Response::HTTP_NOT_FOUND,
            ['Content-Type' => 'application/json'],
        );

        $this->cacheable($response);

        return $response;
    }

    private function cacheable(Response $response): void
    {
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE_SECONDS);
        $response->headers->addCacheControlDirective('stale-while-revalidate', (string) self::STALE_WHILE_REVALIDATE_SECONDS);
    }
}
