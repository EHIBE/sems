<?php

declare(strict_types=1);

namespace App\Shared\Core\Problems;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final readonly class ProblemJsonRenderer
{
    public function __construct(private Repository $config) {}

    public function render(Throwable $exception, Request $request): JsonResponse
    {
        $problem = $this->toProblem($exception, $request);

        $response = new JsonResponse(
            $problem->toArray(),
            $problem->status,
            [...$problem->headers, 'Content-Type' => 'application/problem+json'],
        );

        return $response->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function toProblem(Throwable $exception, Request $request): ProblemDetails
    {
        return match (true) {
            $exception instanceof ProvidesProblem => $this->make(
                $exception->problemType(),
                $exception->problemDetail(),
                $exception->problemExtensions(),
            ),
            $exception instanceof AuthenticationException => $this->make(
                ProblemType::Unauthenticated,
                'Authentication is required.',
            ),
            $exception instanceof AuthorizationException => $this->fromAuthorization($exception),
            $exception instanceof ModelNotFoundException => $this->make(
                ProblemType::NotFound,
                'The requested record was not found.',
            ),
            $exception instanceof ValidationException => $this->make(
                ProblemType::ValidationFailed,
                'The given data was invalid.',
                ['errors' => $exception->errors()],
            ),
            $exception instanceof ThrottleRequestsException => $this->fromThrottle($exception),
            $exception instanceof PostTooLargeException => $this->make(
                ProblemType::PayloadTooLarge,
                'The upload is too large.',
            ),
            $exception instanceof HttpExceptionInterface => $this->fromHttp($exception, $request),
            default => $this->serverError($request),
        };
    }

    private function fromAuthorization(AuthorizationException $exception): ProblemDetails
    {
        if ($exception->status() === 404) {
            return $this->make(ProblemType::NotFound, 'The requested record was not found.');
        }

        return $this->make(ProblemType::Forbidden, 'This action is not allowed.');
    }

    private function fromThrottle(ThrottleRequestsException $exception): ProblemDetails
    {
        $retryAfter = $this->headerValue($exception->getHeaders(), 'Retry-After');
        $seconds = is_numeric($retryAfter) ? (int) $retryAfter : 0;

        return $this->make(
            ProblemType::RateLimited,
            'Too many attempts. Try again later.',
            $seconds > 0 ? ['retry_after' => $seconds] : [],
            headers: $seconds > 0 ? ['Retry-After' => (string) $seconds] : [],
        );
    }

    private function fromHttp(HttpExceptionInterface $exception, Request $request): ProblemDetails
    {
        $status = $exception->getStatusCode();

        return match (true) {
            $status === 401 => $this->make(ProblemType::Unauthenticated, 'Authentication is required.'),
            $status === 403 => $this->make(ProblemType::Forbidden, 'This action is not allowed.'),
            $status === 404 => $this->make(ProblemType::NotFound, 'The requested record was not found.'),
            $status === 413 => $this->make(ProblemType::PayloadTooLarge, 'The upload is too large.'),
            $status === 415 => $this->make(ProblemType::UnsupportedMediaType, 'The media type is not supported.'),
            $status === 429 => $this->make(ProblemType::RateLimited, 'Too many attempts. Try again later.'),
            $status >= 500 => $this->serverError($request, $status, $this->headerValue($exception->getHeaders(), 'Retry-After')),
            default => $this->make(
                ProblemType::ValidationFailed,
                'The request could not be processed.',
                status: $status,
            ),
        };
    }

    private function serverError(Request $request, int $status = 500, ?string $retryAfter = null): ProblemDetails
    {
        return $this->make(
            ProblemType::ServerError,
            'An unexpected error occurred.',
            ['request_id' => $this->requestId($request)],
            $status,
            $retryAfter === null ? [] : ['Retry-After' => $retryAfter],
        );
    }

    /**
     * @param  array<mixed>  $headers
     */
    private function headerValue(array $headers, string $name): ?string
    {
        $value = $headers[$name] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, string>  $headers
     */
    private function make(
        ProblemType $type,
        string $detail,
        array $extensions = [],
        ?int $status = null,
        array $headers = [],
    ): ProblemDetails {
        return new ProblemDetails(
            type: rtrim($this->baseUrl(), '/').'/'.$type->value,
            title: $type->title(),
            status: $status ?? $type->status(),
            detail: $detail,
            extensions: $extensions,
            headers: $headers,
        );
    }

    private function baseUrl(): string
    {
        $baseUrl = $this->config->get('sems.problem_base_url');

        return is_string($baseUrl) ? $baseUrl : '';
    }

    private function requestId(Request $request): ?string
    {
        $requestId = $request->attributes->get('request_id');

        return is_string($requestId) ? $requestId : null;
    }
}
