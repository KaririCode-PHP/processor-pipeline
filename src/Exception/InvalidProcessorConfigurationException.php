<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Exception;

use KaririCode\Contract\Exception\Configuration;

/**
 * A processor specification was rejected while building a pipeline.
 *
 * The builder fails closed (ADR-003): every shape outside its grammar is
 * reported instead of skipped. The offending key, option key or processor
 * name is a typed property, never part of the message. The class carries
 * three codes until 5.0.0 gives each rule a class of its own (ADR-010).
 *
 * Preconditions: Choose the named constructor that matches the rejected entry, non-string option key or non-configurable processor.
 *
 * Thread-safety: Each instance describes its own failed build; no shared mutable state is consulted.
 *
 * Side effects: Records structured identifiers and a fixed diagnostic message; does not execute any rejected processor.
 *
 * References: ADR-003; ADR-010; Specification §8.4
 *
 * Example:
 *
 * ```php
 * use KaririCode\ProcessorPipeline\Exception\InvalidProcessorConfigurationException;
 *
 * try {
 *     $builder->buildPipeline('validator', ['required' => 'yes']);
 * } catch (InvalidProcessorConfigurationException $e) {
 *     assert($e->getCode() === InvalidProcessorConfigurationException::UNSUPPORTED_ENTRY);
 *     assert($e->valueType === 'string');
 * }
 * ```
 *
 * @api
 */
final class InvalidProcessorConfigurationException extends ProcessorPipelineException implements Configuration
{
    public const int UNSUPPORTED_ENTRY = 8510;
    public const int OPTION_KEY_NOT_A_NAME = 8511;
    public const int NOT_CONFIGURABLE = 8512;

    /** The key of the rejected specification entry (8510). */
    public private(set) int|string|null $specificationKey = null;

    /** The type of the rejected specification value, as get_debug_type() names it (8510). */
    public private(set) ?string $valueType = null;

    /** The processor whose options were rejected (8511, 8512). */
    public private(set) ?string $processorName = null;

    /** The integer that keyed an option (8511). */
    public private(set) ?int $optionKey = null;

    public static function forSpecificationEntry(int|string $key, mixed $value): self
    {
        $rejected = new self(
            code: self::UNSUPPORTED_ENTRY,
            text: 'Specification entry rejected: expected a name, name => bool, or name => array of options.',
            context: ['specKey' => $key, 'valueType' => get_debug_type($value)],
        );
        $rejected->specificationKey = $key;
        $rejected->valueType = get_debug_type($value);

        return $rejected;
    }

    public static function nonStringOptionKey(string $processorName, int $optionKey): self
    {
        $rejected = new self(
            code: self::OPTION_KEY_NOT_A_NAME,
            text: 'Processor options must be keyed by option name.',
            context: ['processor' => $processorName, 'optionKey' => $optionKey],
        );
        $rejected->processorName = $processorName;
        $rejected->optionKey = $optionKey;

        return $rejected;
    }

    public static function notConfigurable(string $processorName): self
    {
        $rejected = new self(
            code: self::NOT_CONFIGURABLE,
            text: 'Options were given to a processor that does not implement ConfigurableProcessor.',
            context: ['processor' => $processorName],
        );
        $rejected->processorName = $processorName;

        return $rejected;
    }
}
