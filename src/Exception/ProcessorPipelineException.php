<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Exception;

use KaririCode\Contract\Exception\ExceptionInterface;

/**
 * Root of every exception this component throws.
 *
 * Each concrete exception is a final class whose family of kariricode/contract
 * says who can fix it (Specification 4.8.1 §8.4, E-075, E-076): a
 * specification, a missing processor and options are the application's
 * configuration (`Exception\Configuration`), a stage that failed or a rate
 * limit that denied a call is `Exception\Runtime`. An edge maps it to a
 * response without knowing this component. Codes come from the block
 * registered to the component, 8500–8599, and every message starts with
 * `[PP_<code>]`.
 *
 * Messages never contain caller-supplied values. Processor names,
 * specification keys and option keys are typed properties of each exception,
 * and the caller decides what reaches a log (Spec V4.3.3 §20.3; OWASP Top
 * 10:2025 A09). `$context` repeats them as an array until 5.0.0 (ADR-010).
 *
 * Preconditions: Use the concrete named constructor of the failure, not the legacy caller-supplied text constructor.
 *
 * Thread-safety: Exceptions describe one failure and are not reused across execution contexts.
 *
 * Side effects: Construction records diagnostic properties and previous cause; callers decide whether to log them.
 *
 * References: ADR-007; ADR-010; Specification §8.4
 *
 * Example:
 *
 * ```php
 * use KaririCode\ProcessorPipeline\Exception\ProcessorPipelineException;
 *
 * try {
 *     $builder->buildPipeline('validator', ['emial']);
 * } catch (ProcessorPipelineException $e) {
 *     assert($e->getCode() >= 8500 && $e->getCode() <= 8599);
 *     assert(str_starts_with($e->getMessage(), '[PP_'));
 * }
 * ```
 *
 * @see \KaririCode\Contract\Exception\ExceptionInterface
 *
 * @api
 */
abstract class ProcessorPipelineException extends \RuntimeException implements ExceptionInterface
{
    /**
     * @param array<string, mixed> $context Structured details; may hold caller-supplied identifiers
     *
     * @deprecated 4.1.0 Replaced in 5.0.0 by a private constructor in each final exception that fixes its code (Specification 4.8.1 §8.4; ADR-010).
     */
    final protected function __construct(
        int $code,
        string $text,
        /**
         * @var array<string, mixed>
         *
         * @deprecated 4.1.0 Removed in 5.0.0: read the typed properties of each exception (Specification 4.8.1 §8.4; ADR-010).
         */
        public readonly array $context = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct(message: \sprintf('[PP_%d] %s', $code, $text), code: $code, previous: $previous);
    }
}
