<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Exception;

use KaririCode\Contract\Resilience\CallNotPermittedException;

/**
 * A rate-limited stage was not run because its limiter denied the call.
 *
 * Implements the contract's CallNotPermittedException, a `Runtime` fault:
 * a RetryPolicy and an edge read the wait from `$retryAfterSeconds` the same
 * way they read an open circuit's. The limiter key stays out of the message
 * and the context, because keys are often IP addresses or tenant ids.
 *
 * Preconditions: Construct through forStage with the actual stage identifier and limiter-provided retry wait in seconds.
 *
 * Thread-safety: The completed exception can be inspected independently; do not share an exception for unrelated failed calls.
 *
 * Side effects: Construction does not call the limiter and does not include its key.
 *
 * References: ADR-008; ADR-010; Specification §8.4
 *
 * Example:
 *
 * ```php
 * // illustrative — at an HTTP edge
 * use KaririCode\Contract\Resilience\CallNotPermittedException;
 *
 * if ($e->getPrevious() instanceof CallNotPermittedException) {
 *     $response = $response->withStatus(503)->withHeader('Retry-After', (string) $e->getPrevious()->retryAfterSeconds);
 * }
 * ```
 *
 * The following example runs without application infrastructure:
 *
 * ```php
 * use KaririCode\ProcessorPipeline\Exception\RateLimitExceededException;
 * $failure = RateLimitExceededException::forStage('GeocodeProcessor', 30);
 * assert($failure->retryAfterSeconds === 30 && $failure->getCode() === RateLimitExceededException::LIMIT_REACHED);
 * ```
 *
 * @api
 */
final class RateLimitExceededException extends ProcessorPipelineException implements CallNotPermittedException
{
    public const int LIMIT_REACHED = 8530;

    /** Whole seconds until the limiter admits the call again. */
    public private(set) ?int $retryAfterSeconds = null;

    /** The class of the rate-limited stage's processor. */
    public private(set) string $processorName = '';

    public static function forStage(string $stageName, int $retryAfterSeconds): self
    {
        $denied = new self(
            code: self::LIMIT_REACHED,
            text: \sprintf('The rate limit of stage %s was reached.', $stageName),
            context: ['processor' => $stageName, 'retryAfterSeconds' => $retryAfterSeconds],
        );
        $denied->processorName = $stageName;
        $denied->retryAfterSeconds = $retryAfterSeconds;

        return $denied;
    }
}
