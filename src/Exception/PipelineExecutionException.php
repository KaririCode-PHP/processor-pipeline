<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Exception;

use KaririCode\Contract\Exception\Runtime;

/**
 * A stage threw while the pipeline was running.
 *
 * The stage's throwable is `getPrevious()`, never part of the message: a
 * processor's message can carry the rejected input. The message names the
 * stage index and the stage's class, which are code identifiers, and both
 * are typed properties. A failure raised by a nested pipeline stays chained,
 * so outer and inner stages are both recoverable (ADR-006).
 *
 * The pipeline cannot tell who can fix a stage's failure, so the class keeps
 * `Runtime`, answered as a server fault; an edge that answers with the
 * family of the cause reads `getPrevious()` (ADR-010).
 *
 * Preconditions: Pass the actual zero-based stage position, innermost processor identifier and caught cause.
 *
 * Thread-safety: Each failure owns its diagnostic context; nested causes remain inspectable.
 *
 * Side effects: Constructs a wrapper without copying the cause message into its public message.
 *
 * References: ADR-006; ADR-010; Specification §8.4
 *
 * Example:
 *
 * ```php
 * use KaririCode\ProcessorPipeline\Exception\PipelineExecutionException;
 *
 * try {
 *     $builder->buildPipeline('validator', ['email'])->process('nope');
 * } catch (PipelineExecutionException $e) {
 *     assert($e->stageIndex === 0);
 *     assert($e->getPrevious()?->getMessage() === 'Invalid email.');
 * }
 * ```
 *
 * @api
 */
final class PipelineExecutionException extends ProcessorPipelineException implements Runtime
{
    public const int STAGE_FAILED = 8520;

    /** The class of the stage's processor, or of the decorated processor (ADR-006). */
    public private(set) string $processorName = '';

    /** The position of the stage in the pipeline, from 0. */
    public private(set) int $stageIndex = 0;

    public static function atStage(string $processorName, int $stageIndex, \Throwable $cause): self
    {
        $failed = new self(
            code: self::STAGE_FAILED,
            text: \sprintf('Pipeline failed at stage %d (processor: %s).', $stageIndex, $processorName),
            context: ['processor' => $processorName, 'stage' => $stageIndex, 'causeClass' => $cause::class],
            previous: $cause,
        );
        $failed->processorName = $processorName;
        $failed->stageIndex = $stageIndex;

        return $failed;
    }
}
