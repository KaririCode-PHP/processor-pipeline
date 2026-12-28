<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Tests\Unit\Core\Pipeline;

use KaririCode\Contract\Processor\Processor;
use KaririCode\ProcessorPipeline\Core\Handler\ProcessorHandler;
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;
use KaririCode\ProcessorPipeline\Core\Result\ProcessingResultCollection;
use KaririCode\ProcessorPipeline\Exception\PipelineExecutionException;
use KaririCode\ProcessorPipeline\Tests\Support\StubFailingProcessor;
use KaririCode\ProcessorPipeline\Tests\Support\StubProcessor;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PipelineTest extends TestCase
{
    // ── Construction ────────────────────────────────────────────────

    #[Test]
    public function emptyPipelineIsValid(): void
    {
        $pipeline = new Pipeline();

        $this->assertTrue($pipeline->isEmpty());
        $this->assertSame(0, $pipeline->count());
        $this->assertSame([], $pipeline->getProcessors());
    }

    #[Test]
    public function constructWithProcessors(): void
    {
        $p1 = StubProcessor::trim();
        $p2 = StubProcessor::uppercase();

        $pipeline = new Pipeline([$p1, $p2]);

        $this->assertSame(2, $pipeline->count());
        $this->assertFalse($pipeline->isEmpty());
    }

    #[Test]
    public function constructNormalizesArrayKeys(): void
    {
        // Associative array keys should be normalized to sequential list
        $p1 = StubProcessor::trim();
        $p2 = StubProcessor::uppercase();

        $pipeline = new Pipeline([5 => $p1, 10 => $p2]);
        $processors = $pipeline->getProcessors();

        $this->assertSame(0, array_key_first($processors));
        $this->assertSame(1, array_key_last($processors));
    }

    // ── Execution ───────────────────────────────────────────────────

    #[Test]
    public function processAppliesProcessorsSequentially(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::trim(),
            StubProcessor::uppercase(),
        ]);

        $result = $pipeline->process('  hello world  ');

        $this->assertSame('HELLO WORLD', $result);
    }

    #[Test]
    public function processPassthroughOnEmptyPipeline(): void
    {
        $pipeline = new Pipeline();

        $this->assertSame('unchanged', $pipeline->process('unchanged'));
    }

    #[Test]
    public function processPreservesTypeForNonStringInput(): void
    {
        $pipeline = new Pipeline([StubProcessor::identity()]);

        $this->assertSame(42, $pipeline->process(42));
        $this->assertSame(['a', 'b'], $pipeline->process(['a', 'b']));
        $this->assertNull($pipeline->process(null));
    }

    #[Test]
    public function processChainsMultipleTransformations(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::trim(),
            StubProcessor::lowercase(),
            StubProcessor::append('!'),
        ]);

        $result = $pipeline->process('  HELLO  ');

        $this->assertSame('hello!', $result);
    }

    #[Test]
    public function processSingleProcessorPipeline(): void
    {
        $pipeline = new Pipeline([StubProcessor::uppercase()]);

        $this->assertSame('FOO', $pipeline->process('foo'));
    }

    // ── Execution Errors ────────────────────────────────────────────

    #[Group('fail-closed')]
    #[Test]
    public function processWrapsExceptionInPipelineExecutionException(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::trim(),
            StubFailingProcessor::withMessage('boom'),
        ]);

        $this->expectException(PipelineExecutionException::class);
        $this->expectExceptionMessage('Pipeline failed at stage 1');

        $pipeline->process('input');
    }

    #[Test]
    public function processPreservesOriginalExceptionAsPrevious(): void
    {
        $original = new \LogicException('root cause');
        $pipeline = new Pipeline([
            StubFailingProcessor::withException($original),
        ]);

        try {
            $pipeline->process('input');
            $this->fail('Expected PipelineExecutionException');
        } catch (PipelineExecutionException $exception) {
            $this->assertSame($original, $exception->getPrevious());
            $this->assertSame(0, $exception->context['stage']);
            $this->assertStringNotContainsString('root cause', $exception->getMessage());
        }
    }

    #[Test]
    public function nestedFailureIsChainedWithOuterStage(): void
    {
        // A processor that internally runs its own pipeline fails at inner stage 0.
        $inner = PipelineExecutionException::atStage('InnerProcessor', 0, new \RuntimeException('inner'));
        $pipeline = new Pipeline([
            StubProcessor::identity(),
            StubProcessor::identity(),
            StubFailingProcessor::withException($inner),
        ]);

        try {
            $pipeline->process('input');
            $this->fail('Expected PipelineExecutionException');
        } catch (PipelineExecutionException $exception) {
            // ARFA P5: the outer operation must stay traceable…
            $this->assertSame(2, $exception->context['stage']);
            $this->assertSame(StubFailingProcessor::class, $exception->context['processor']);
            // …and the inner failure must not be lost.
            $this->assertSame($inner, $exception->getPrevious());
        }
    }

    #[Test]
    public function stageFailureNamesTheDecoratedProcessorNotTheWrapper(): void
    {
        $pipeline = new Pipeline([
            new ProcessorHandler(
                processor: StubFailingProcessor::withMessage('boom'),
                resultCollection: new ProcessingResultCollection(),
                haltOnError: true,
            ),
        ]);

        try {
            $pipeline->process('input');
            $this->fail('Expected PipelineExecutionException');
        } catch (PipelineExecutionException $exception) {
            $this->assertSame(StubFailingProcessor::class, $exception->context['processor']);
            $this->assertStringNotContainsString('ProcessorHandler', $exception->getMessage());
        }
    }

    #[Group('fail-closed')]
    #[Test]
    public function processReportsCorrectStageIndex(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::identity(),
            StubProcessor::identity(),
            StubFailingProcessor::withMessage('fail at stage 2'),
        ]);

        try {
            $pipeline->process('input');
            $this->fail('Expected PipelineExecutionException');
        } catch (PipelineExecutionException $exception) {
            $this->assertSame(2, $exception->context['stage']);
        }
    }

    // ── Immutability (ARFA P1) ──────────────────────────────────────

    #[Test]
    public function withProcessorReturnsNewInstance(): void
    {
        $original = new Pipeline([StubProcessor::trim()]);
        $extended = $original->withProcessor(StubProcessor::uppercase());

        $this->assertNotSame($original, $extended);
        $this->assertSame(1, $original->count());
        $this->assertSame(2, $extended->count());
    }

    #[Test]
    public function withProcessorDoesNotModifyOriginal(): void
    {
        $original = new Pipeline();
        $original->withProcessor(StubProcessor::trim());

        $this->assertTrue($original->isEmpty());
    }

    #[Test]
    public function withPipelineReturnsNewInstance(): void
    {
        $first = new Pipeline([StubProcessor::trim()]);
        $second = new Pipeline([StubProcessor::uppercase()]);

        $combined = $first->withPipeline($second);

        $this->assertNotSame($first, $combined);
        $this->assertNotSame($second, $combined);
        $this->assertSame(1, $first->count());
        $this->assertSame(1, $second->count());
        $this->assertSame(2, $combined->count());
    }

    #[Test]
    public function withPipelinePreservesProcessorOrder(): void
    {
        $first = new Pipeline([StubProcessor::trim()]);
        $second = new Pipeline([StubProcessor::uppercase()]);

        $combined = $first->withPipeline($second);
        $result = $combined->process('  hello  ');

        // trim → uppercase
        $this->assertSame('HELLO', $result);
    }

    #[Test]
    public function immutableChainComposition(): void
    {
        $base = new Pipeline();
        $step1 = $base->withProcessor(StubProcessor::trim());
        $step2 = $step1->withProcessor(StubProcessor::lowercase());
        $step3 = $step2->withProcessor(StubProcessor::append('!'));

        // Base remains empty
        $this->assertTrue($base->isEmpty());
        $this->assertSame(1, $step1->count());
        $this->assertSame(2, $step2->count());
        $this->assertSame(3, $step3->count());

        // Full chain produces correct result
        $this->assertSame('hello!', $step3->process('  HELLO  '));
    }

    // ── Introspection ───────────────────────────────────────────────

    #[Test]
    public function getProcessorsReturnsList(): void
    {
        $p1 = StubProcessor::trim();
        $p2 = StubProcessor::uppercase();

        $pipeline = new Pipeline([$p1, $p2]);
        $processors = $pipeline->getProcessors();

        $this->assertSame($p1, $processors[0]);
        $this->assertSame($p2, $processors[1]);
    }

    #[Test]
    public function countReturnsProcessorCount(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::trim(),
            StubProcessor::uppercase(),
            StubProcessor::lowercase(),
        ]);

        $this->assertSame(3, $pipeline->count());
    }

    #[Test]
    public function isEmptyReturnsTrueForEmptyPipeline(): void
    {
        $this->assertTrue(new Pipeline()->isEmpty());
    }

    #[Test]
    public function isEmptyReturnsFalseForNonEmptyPipeline(): void
    {
        $pipeline = new Pipeline([StubProcessor::identity()]);

        $this->assertFalse($pipeline->isEmpty());
    }

    #[Test]
    public function pipelineIsCountableViaCountFunction(): void
    {
        $pipeline = new Pipeline([
            StubProcessor::trim(),
            StubProcessor::uppercase(),
        ]);

        $this->assertInstanceOf(\Countable::class, $pipeline);
        $this->assertCount(2, $pipeline);
    }

    #[Test]
    public function withPipelineAppendsEveryStageOfTheOther(): void
    {
        $left = new Pipeline([StubProcessor::identity()]);
        $right = new Pipeline([StubProcessor::uppercase(), StubProcessor::trim(), StubProcessor::identity()]);

        $combined = $left->withPipeline($right);

        $this->assertCount(4, $combined);
        $this->assertSame(' X ', $left->withPipeline(new Pipeline([StubProcessor::uppercase()]))->process(' x '));
        $this->assertSame('X', $combined->process(' x '));
    }

    // ── A pipeline is a Processor ───────────────────────────────────

    #[Test]
    public function APipelineIsAProcessor(): void
    {
        $this->assertInstanceOf(Processor::class, new Pipeline());
    }

    #[Test]
    public function ANestedPipelineRunsAsOneStage(): void
    {
        $inner = new Pipeline([StubProcessor::append('-b'), StubProcessor::append('-c')]);
        $outer = new Pipeline([StubProcessor::append('-a'), $inner, StubProcessor::uppercase()]);

        $this->assertSame('X-A-B-C', $outer->process('x'));
        $this->assertCount(3, $outer);
        $this->assertSame($inner, $outer->getProcessors()[1]);
        $this->assertCount(5, $outer->withPipeline($inner), 'withPipeline() flattens instead');
    }

    #[Group('fail-closed')]
    #[Test]
    public function ANestedPipelineFailureChainsBothStages(): void
    {
        $inner = new Pipeline([StubProcessor::identity(), StubFailingProcessor::withMessage('deep')]);
        $outer = new Pipeline([StubProcessor::identity(), $inner]);

        try {
            $outer->process('x');
            $this->fail('Expected PipelineExecutionException');
        } catch (PipelineExecutionException $exception) {
            $this->assertSame(1, $exception->context['stage']);
            $this->assertSame(Pipeline::class, $exception->context['processor']);

            $previous = $exception->getPrevious();
            $this->assertInstanceOf(PipelineExecutionException::class, $previous);
            $this->assertSame(1, $previous->context['stage']);
            $this->assertSame(StubFailingProcessor::class, $previous->context['processor']);
            $this->assertSame('deep', $previous->getPrevious()?->getMessage());
        }
    }
}
