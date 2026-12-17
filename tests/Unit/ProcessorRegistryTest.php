<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Tests\Unit;

use KaririCode\ProcessorPipeline\Exception\ProcessorNotFoundException;
use KaririCode\ProcessorPipeline\ProcessorRegistry;
use KaririCode\ProcessorPipeline\Tests\Support\StubProcessor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProcessorRegistryTest extends TestCase
{
    private ProcessorRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new ProcessorRegistry();
    }

    // ── Registration ────────────────────────────────────────────────

    #[Test]
    public function registerStoresProcessorInContext(): void
    {
        $processor = StubProcessor::trim();
        $this->registry->register('sanitizer', 'trim', $processor);

        $this->assertTrue($this->registry->has('sanitizer', 'trim'));
        $this->assertSame($processor, $this->registry->get('sanitizer', 'trim'));
    }

    #[Test]
    public function registerReturnsSelfForFluentApi(): void
    {
        $result = $this->registry->register('ctx', 'name', StubProcessor::identity());

        $this->assertSame($this->registry, $result);
    }

    #[Test]
    public function fluentChainRegistersMultipleProcessors(): void
    {
        $this->registry
            ->register('validator', 'required', StubProcessor::identity())
            ->register('validator', 'email', StubProcessor::identity())
            ->register('sanitizer', 'trim', StubProcessor::trim());

        $this->assertSame(3, $this->registry->count());
    }

    #[Test]
    public function registerOverwritesExistingProcessor(): void
    {
        $first = StubProcessor::trim();
        $second = StubProcessor::uppercase();

        $this->registry->register('ctx', 'proc', $first);
        $this->registry->register('ctx', 'proc', $second);

        $this->assertSame($second, $this->registry->get('ctx', 'proc'));
        $this->assertSame(1, $this->registry->count());
    }

    #[Test]
    public function sameNameInDifferentContextsDoesNotCollide(): void
    {
        $validatorTrim = StubProcessor::identity();
        $sanitizerTrim = StubProcessor::trim();

        $this->registry->register('validator', 'trim', $validatorTrim);
        $this->registry->register('sanitizer', 'trim', $sanitizerTrim);

        $this->assertSame($validatorTrim, $this->registry->get('validator', 'trim'));
        $this->assertSame($sanitizerTrim, $this->registry->get('sanitizer', 'trim'));
        $this->assertNotSame(
            $this->registry->get('validator', 'trim'),
            $this->registry->get('sanitizer', 'trim'),
        );
    }

    #[Test]
    public function namedArgumentsMatchV1AndTheContract(): void
    {
        $processor = StubProcessor::trim();

        // V1.x and kariricode/contract name these parameters $context and $name;
        // since PHP 8.0 parameter names are part of the public API.
        $this->registry->register(context: 'sanitizer', name: 'trim', processor: $processor);

        $this->assertSame($processor, $this->registry->get(context: 'sanitizer', name: 'trim'));
        $this->assertSame($processor, $this->registry->find(context: 'sanitizer', name: 'trim'));
        $this->assertTrue($this->registry->has(context: 'sanitizer', name: 'trim'));
        $this->assertTrue($this->registry->remove(context: 'sanitizer', name: 'trim'));
    }

    #[Test]
    public function numericNamesStayStringsInIntrospection(): void
    {
        // PHP casts numeric-string array keys to int; the registry must not leak that.
        $this->registry->register('123', '0', StubProcessor::identity());

        $this->assertSame(['123'], $this->registry->getContextNames());
        $this->assertSame(['123'], $this->registry->contextNames);
        $this->assertSame(['0'], $this->registry->getProcessorNames('123'));

        foreach ($this->registry->getContextNames() as $context) {
            foreach ($this->registry->getProcessorNames($context) as $name) {
                $this->assertTrue($this->registry->has($context, $name));
            }
        }
    }

    // ── Retrieval ───────────────────────────────────────────────────

    #[Test]
    public function findReturnsProcessorWhenPresent(): void
    {
        $processor = StubProcessor::trim();
        $this->registry->register('ctx', 'trim', $processor);

        $this->assertSame($processor, $this->registry->find('ctx', 'trim'));
    }

    #[Test]
    public function findReturnsNullWhenProcessorMissing(): void
    {
        $this->registry->register('ctx', 'other', StubProcessor::identity());

        $this->assertNull($this->registry->find('ctx', 'missing'));
    }

    #[Test]
    public function findReturnsNullWhenContextMissing(): void
    {
        $this->assertNull($this->registry->find('nonexistent', 'proc'));
    }

    #[Test]
    public function getThrowsWhenProcessorNotFound(): void
    {
        $this->expectException(ProcessorNotFoundException::class);
        $this->expectExceptionCode(ProcessorNotFoundException::NOT_REGISTERED);

        $this->registry->get('validator', 'missing');
    }

    #[Test]
    public function getThrowsWhenContextNotFound(): void
    {
        $this->expectException(ProcessorNotFoundException::class);

        $this->registry->get('nonexistent', 'anything');
    }

    #[Test]
    public function hasReturnsFalseForMissingProcessor(): void
    {
        $this->assertFalse($this->registry->has('ctx', 'nope'));
    }

    #[Test]
    public function hasReturnsFalseForMissingContext(): void
    {
        $this->assertFalse($this->registry->has('nonexistent', 'proc'));
    }

    #[Test]
    public function getByContextReturnsAllProcessors(): void
    {
        $p1 = StubProcessor::trim();
        $p2 = StubProcessor::uppercase();

        $this->registry->register('sanitizer', 'trim', $p1);
        $this->registry->register('sanitizer', 'upper', $p2);

        $result = $this->registry->getByContext('sanitizer');

        $this->assertCount(2, $result);
        $this->assertSame($p1, $result['trim']);
        $this->assertSame($p2, $result['upper']);
    }

    #[Test]
    public function getByContextReturnsEmptyForUnknownContext(): void
    {
        $this->assertSame([], $this->registry->getByContext('unknown'));
    }

    // ── Introspection ───────────────────────────────────────────────

    #[Test]
    public function getContextNamesReturnsRegisteredContexts(): void
    {
        $this->registry->register('validator', 'required', StubProcessor::identity());
        $this->registry->register('sanitizer', 'trim', StubProcessor::trim());

        $names = $this->registry->getContextNames();

        $this->assertContains('validator', $names);
        $this->assertContains('sanitizer', $names);
        $this->assertCount(2, $names);
    }

    #[Test]
    public function getContextNamesReturnsEmptyWhenEmpty(): void
    {
        $this->assertSame([], $this->registry->getContextNames());
    }

    #[Test]
    public function getProcessorNamesReturnsNamesInContext(): void
    {
        $this->registry->register('ctx', 'alpha', StubProcessor::identity());
        $this->registry->register('ctx', 'beta', StubProcessor::identity());

        $names = $this->registry->getProcessorNames('ctx');

        $this->assertContains('alpha', $names);
        $this->assertContains('beta', $names);
    }

    #[Test]
    public function getProcessorNamesReturnsEmptyForUnknownContext(): void
    {
        $this->assertSame([], $this->registry->getProcessorNames('unknown'));
    }

    #[Test]
    public function countReturnsZeroWhenEmpty(): void
    {
        $this->assertSame(0, $this->registry->count());
    }

    #[Test]
    public function countReturnsTotalAcrossContexts(): void
    {
        $this->registry->register('a', 'p1', StubProcessor::identity());
        $this->registry->register('a', 'p2', StubProcessor::identity());
        $this->registry->register('b', 'p1', StubProcessor::identity());

        $this->assertSame(3, $this->registry->count());
    }

    #[Test]
    public function registryIsCountableViaCountFunction(): void
    {
        $this->registry->register('a', 'p1', StubProcessor::identity());
        $this->registry->register('b', 'p2', StubProcessor::identity());

        $this->assertInstanceOf(\Countable::class, $this->registry);
        $this->assertCount(2, $this->registry);
    }

    // ── Property Hooks (PHP 8.4) ────────────────────────────────────

    #[Test]
    public function contextNamesHookReturnsRegisteredContexts(): void
    {
        $this->registry->register('validator', 'req', StubProcessor::identity());
        $this->registry->register('sanitizer', 'trim', StubProcessor::trim());

        $this->assertContains('validator', $this->registry->contextNames);
        $this->assertContains('sanitizer', $this->registry->contextNames);
    }

    #[Test]
    public function totalCountHookMatchesMethodCount(): void
    {
        $this->registry->register('a', 'x', StubProcessor::identity());
        $this->registry->register('b', 'y', StubProcessor::identity());

        $this->assertSame($this->registry->count(), $this->registry->totalCount);
        $this->assertSame(2, $this->registry->totalCount);
    }

    #[Test]
    public function isEmptyHookReturnsTrueWhenEmpty(): void
    {
        $this->assertTrue($this->registry->isEmpty);
    }

    #[Test]
    public function isEmptyHookReturnsFalseWhenPopulated(): void
    {
        $this->registry->register('ctx', 'proc', StubProcessor::identity());

        $this->assertFalse($this->registry->isEmpty);
    }

    // ── Mutation ────────────────────────────────────────────────────

    #[Test]
    public function removeDeletesExistingProcessor(): void
    {
        $this->registry->register('ctx', 'proc', StubProcessor::identity());

        $this->assertTrue($this->registry->remove('ctx', 'proc'));
        $this->assertFalse($this->registry->has('ctx', 'proc'));
    }

    #[Test]
    public function removeReturnsFalseForMissingProcessor(): void
    {
        $this->assertFalse($this->registry->remove('ctx', 'missing'));
    }

    #[Test]
    public function removeCleansUpEmptyContext(): void
    {
        $this->registry->register('ctx', 'only', StubProcessor::identity());
        $this->registry->remove('ctx', 'only');

        $this->assertSame([], $this->registry->getContextNames());
    }

    #[Test]
    public function removePreservesOtherProcessorsInContext(): void
    {
        $this->registry->register('ctx', 'keep', StubProcessor::identity());
        $this->registry->register('ctx', 'drop', StubProcessor::identity());

        $this->registry->remove('ctx', 'drop');

        $this->assertTrue($this->registry->has('ctx', 'keep'));
        $this->assertFalse($this->registry->has('ctx', 'drop'));
    }

    #[Test]
    public function clearRemovesEverything(): void
    {
        $this->registry->register('a', 'p1', StubProcessor::identity());
        $this->registry->register('b', 'p2', StubProcessor::identity());

        $this->registry->clear();

        $this->assertSame(0, $this->registry->count());
        $this->assertTrue($this->registry->isEmpty);
        $this->assertSame([], $this->registry->getContextNames());
    }
}
