<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Core\Handler;

use KaririCode\Contract\Processor\Processor;

/**
 * A processor that wraps another processor.
 *
 * Decorators add cross-cutting behaviour (error collection, retries, timing)
 * around a wrapped processor. Exposing the wrapped instance lets the pipeline
 * attribute a stage to the processor doing the real work instead of the
 * wrapper — a failure inside {@see ProcessorHandler} is reported as the
 * wrapped class, not as `ProcessorHandler`.
 *
 * ARFA 1.3 Compliance
 * ===================
 *
 * P5 (Continuous Observability):
 *   Traces, metrics and exception context name the innermost processor of a
 *   decorator chain, so every operation remains identifiable.
 *
 * Usage
 * =====
 *
 * Preconditions: innerProcessor must identify the actual delegated stage; do not create cyclic decorator chains.
 *
 * Thread-safety: Sharing follows the semantics of the enclosed processor and decorator state.
 *
 * Side effects: The interface itself has no effect; implementations expose their own processing effects.
 *
 * References: ADR-006; ADR-008; ARFA 1.3 P5
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Processor\Processor;
 * use KaririCode\ProcessorPipeline\Core\Handler\ProcessorDecorator;
 * use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;
 *
 * final readonly class RetryingProcessor implements ProcessorDecorator
 * {
 *     public function __construct(private Processor $inner, private int $attempts = 2)
 *     {
 *     }
 *
 *     public function innerProcessor(): Processor
 *     {
 *         return $this->inner;
 *     }
 *
 *     public function process(mixed $input): mixed
 *     {
 *         for ($attempt = 1; ; ++$attempt) {
 *             try {
 *                 return $this->inner->process($input);
 *             } catch (\RuntimeException $e) {
 *                 if ($attempt >= $this->attempts) {
 *                     throw $e;
 *                 }
 *             }
 *         }
 *     }
 * }
 *
 * $log = new StageLog();
 * new Pipeline([new RetryingProcessor(new TrimProcessor())], $log)->process(' a ');
 *
 * assert($log->lines === ['#0 TrimProcessor ok']); // named after the inner processor
 * ```
 *
 * @since     3.0.0
 *
 * @see \KaririCode\ProcessorPipeline\Core\Handler\ProcessorHandler Reference decorator
 * @see \KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline        Stage attribution
 *
 * @api
 */
interface ProcessorDecorator extends Processor
{
    /**
     * The processor this decorator delegates to.
     */
    public function innerProcessor(): Processor;
}
