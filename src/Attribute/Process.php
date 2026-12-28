<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Attribute;

use Attribute;

/**
 * Keeps the steps that clean and check a field next to the field itself.
 *
 * Apply this attribute to properties that should be processed through a
 * specific set of processors. Nothing in this package reads it: the
 * application reads `$processors` by reflection and gives them to
 * {@see \KaririCode\ProcessorPipeline\ProcessorBuilder::buildPipeline()}.
 * `$messages` is kept for the code that reads the attribute.
 *
 * ARFA 1.3 Compliance
 * ===================
 *
 * P2 (Reactive Flow Composition):
 *   Declarative processor composition via PHP 8.4+ attributes.
 *   The processor list defines the flow: f₁ ∘ f₂ ∘ ... ∘ fₙ.
 *
 * Usage
 * =====
 *
 * Preconditions: Use on properties; `$processors` follows the builder grammar, `$messages` has no format of its own.
 *
 * Thread-safety: The attribute holds readonly configuration; downstream processor instances determine execution safety.
 *
 * Side effects: Construction stores metadata only and does not execute a stage.
 *
 * References: ADR-003; ADR-004; SPEC-001
 *
 * Example:
 *
 * ```php
 * use KaririCode\ProcessorPipeline\Attribute\Process;
 *
 * class UserProfile
 * {
 *     #[Process(
 *         processors: ['trim', 'lowercase', 'email'],
 *         messages: [
 *             'email' => 'Invalid email format.',
 *         ],
 *     )]
 *     public private(set) string $email = '';
 *
 *     #[Process(
 *         processors: [
 *             'required',
 *             'length' => ['minLength' => 3, 'maxLength' => 50],
 *         ],
 *         messages: [
 *             'required' => 'Username is required.',
 *             'length' => 'Username must be 3-50 characters.',
 *         ],
 *     )]
 *     public private(set) string $username = '';
 * }
 * ```
 *
 * @since     2.0.0
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final readonly class Process
{
    /**
     * @param array<int|string, string|array<string, mixed>> $processors Processor specification
     * @param array<string, string>                          $messages   Error key → message overrides
     */
    public function __construct(
        public array $processors = [],
        public array $messages = [],
    ) {}
}
