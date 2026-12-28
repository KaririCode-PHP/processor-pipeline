<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\NotFound;

/**
 * A processor was requested with `get()` under a name its context does not
 * hold. `ProcessorRegistry::find()` is the nullable alternative (Spec V4.3.3
 * §8.1); the builder uses `get()` because a specification that names an
 * unregistered processor is a configuration bug.
 *
 * The application's code or setup names the processor, so only a change of
 * that setup fixes the failure: it implements `Configuration` (Specification
 * 4.8.1 §8.4, E-076), and keeps `NotFound`, its family in 4.0, until 5.0.0;
 * `Category::of()` of kariricode/exception reads `Configuration` first
 * (ADR-010).
 *
 * Preconditions: Use forNameInContext for the absent registration, preserving the requested name and context.
 *
 * Thread-safety: Each exception pertains to a single lookup; no registry state changes.
 *
 * Side effects: Does not register or load a processor; diagnostic identifiers are available to the caller.
 *
 * References: ADR-002; ADR-010; Specification §8.4
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Exception\Configuration;
 *
 * try {
 *     $registry->get('validator', 'emial');
 * } catch (Configuration $e) {
 *     assert($e->processorName === 'emial' && $e->contextName === 'validator');
 * }
 * ```
 *
 * @api
 */
final class ProcessorNotFoundException extends ProcessorPipelineException implements Configuration, NotFound
{
    public const int NOT_REGISTERED = 8501;

    /** The name the caller asked for. */
    public private(set) string $processorName = '';

    /** The context the registry searched. */
    public private(set) string $contextName = '';

    public static function forNameInContext(string $processorName, string $context): self
    {
        $missing = new self(
            code: self::NOT_REGISTERED,
            text: 'No processor is registered under the requested name in this context.',
            context: ['processor' => $processorName, 'context' => $context],
        );
        $missing->processorName = $processorName;
        $missing->contextName = $context;

        return $missing;
    }
}
