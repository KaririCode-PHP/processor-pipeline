<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Tests\Unit\Core\Handler;

use KaririCode\Contract\Processor\Processor;
use KaririCode\ProcessorPipeline\Core\Handler\ProcessorDecorator;
use KaririCode\ProcessorPipeline\Core\Handler\ProcessorHandler;
use KaririCode\ProcessorPipeline\Core\Result\ProcessingResultCollection;
use KaririCode\ProcessorPipeline\Tests\Support\StubFailingProcessor;
use KaririCode\ProcessorPipeline\Tests\Support\StubProcessor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProcessorHandlerTest extends TestCase
{
    private ProcessingResultCollection $results;

    protected function setUp(): void
    {
        $this->results = new ProcessingResultCollection();
    }

    // ── Successful Processing ───────────────────────────────────────

    #[Test]
    public function processDelegatesToWrappedProcessor(): void
    {
        $handler = new ProcessorHandler(
            processor: StubProcessor::uppercase(),
            resultCollection: $this->results,
        );

        $result = $handler->process('hello');

        $this->assertSame('HELLO', $result);
    }

    #[Test]
    public function processRecordsExecutionTrace(): void
    {
        $processor = StubProcessor::identity();
        $handler = new ProcessorHandler(
            processor: $processor,
            resultCollection: $this->results,
        );

        $handler->process('input');

        $trace = $this->results->getExecutionTrace();
        $this->assertCount(1, $trace);
        $this->assertSame($processor::class, $trace[0]);
    }

    #[Test]
    public function processDoesNotRecordErrorOnSuccess(): void
    {
        $handler = new ProcessorHandler(
            processor: StubProcessor::identity(),
            resultCollection: $this->results,
        );

        $handler->process('input');

        $this->assertFalse($this->results->hasErrors());
    }

    // ── Error Handling (haltOnError = false) ────────────────────────

    #[Test]
    public function processCatchesErrorAndReturnsInput(): void
    {
        $handler = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('boom'),
            resultCollection: $this->results,
            haltOnError: false,
        );

        $result = $handler->process('original');

        $this->assertSame('original', $result);
    }

    #[Test]
    public function processRecordsErrorInCollection(): void
    {
        $handler = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('validation failed'),
            resultCollection: $this->results,
            haltOnError: false,
        );

        $handler->process('input');

        $this->assertTrue($this->results->hasErrors());

        $errors = $this->results->getErrors();
        $this->assertArrayHasKey(StubFailingProcessor::class, $errors);
        $this->assertSame('processingFailed', $errors[StubFailingProcessor::class][0]['errorKey']);
        $this->assertSame('validation failed', $errors[StubFailingProcessor::class][0]['message']);
    }

    #[Test]
    public function processRecordsTraceEvenOnError(): void
    {
        $handler = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('fail'),
            resultCollection: $this->results,
            haltOnError: false,
        );

        $handler->process('input');

        $this->assertCount(1, $this->results->getExecutionTrace());
    }

    // ── Error Handling (haltOnError = true) ──────────────────────────

    #[Test]
    public function processReThrowsWhenHaltOnError(): void
    {
        $handler = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('halt!'),
            resultCollection: $this->results,
            haltOnError: true,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('halt!');

        $handler->process('input');
    }

    #[Test]
    public function processRecordsErrorBeforeReThrow(): void
    {
        $handler = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('halt!'),
            resultCollection: $this->results,
            haltOnError: true,
        );

        try {
            $handler->process('input');
        } catch (\RuntimeException) {
            // Expected
        }

        $this->assertTrue($this->results->hasErrors());
    }

    // ── Multiple Handlers Sharing Collection ────────────────────────

    #[Test]
    public function multipleHandlersShareResultCollection(): void
    {
        $h1 = new ProcessorHandler(
            processor: StubProcessor::trim(),
            resultCollection: $this->results,
        );

        $h2 = new ProcessorHandler(
            processor: StubFailingProcessor::withMessage('oops'),
            resultCollection: $this->results,
            haltOnError: false,
        );

        $h1->process('  data  ');
        $h2->process('input');

        $this->assertCount(2, $this->results->getExecutionTrace());
        $this->assertTrue($this->results->hasErrors());
    }

    // ── Processor Interface Compliance ──────────────────────────────

    #[Test]
    public function handlerExposesTheWrappedProcessor(): void
    {
        $inner = StubProcessor::identity();
        $handler = new ProcessorHandler(processor: $inner, resultCollection: $this->results);

        $this->assertInstanceOf(ProcessorDecorator::class, $handler);
        $this->assertSame($inner, $handler->innerProcessor());
    }

    #[Test]
    public function handlerImplementsProcessorInterface(): void
    {
        $handler = new ProcessorHandler(
            processor: StubProcessor::identity(),
            resultCollection: $this->results,
        );

        $this->assertInstanceOf(\KaririCode\Contract\Processor\Processor::class, $handler);
    }

    #[Test]
    public function identityLooksThroughNestedDecorators(): void
    {
        // Pipeline names stages after the innermost processor; the handler must agree.
        $failing = new class implements Processor {
            public function process(mixed $input): mixed
            {
                throw new \RuntimeException('boom');
            }
        };
        $decorator = new class ($failing) implements ProcessorDecorator {
            public function __construct(private readonly Processor $inner) {}

            public function innerProcessor(): Processor
            {
                return $this->inner;
            }

            public function process(mixed $input): mixed
            {
                return $this->inner->process($input);
            }
        };
        $results = new ProcessingResultCollection();

        new ProcessorHandler($decorator, $results, haltOnError: false)->process('x');

        $this->assertSame([Processor::class . "@anonymous"], $results->executionTrace);
        $this->assertSame([Processor::class . "@anonymous"], array_keys($results->errors));
    }

    #[\PHPUnit\Framework\Attributes\Group('fail-closed')]
    #[Test]
    public function failsClosedByDefault(): void
    {
        // Spec V4.3.3 §8.3 / §18: a failure must not let later stages run on
        // unvalidated data unless the caller opts into collect-all mode.
        $results = new ProcessingResultCollection();
        $handler = new ProcessorHandler(StubFailingProcessor::withMessage('rejected'), $results);

        $rethrown = false;
        try {
            $handler->process('x');
        } catch (\RuntimeException) {
            $rethrown = true;
        }

        $this->assertTrue($rethrown, 'A default handler must rethrow.');
        $this->assertSame(1, $results->errorCount);
    }
}
