<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Tests\Unit\Integration;

use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Processor\Processor;
use KaririCode\Contract\Resilience\CallNotPermittedException;
use KaririCode\ProcessorPipeline\Core\Handler\ProcessorDecorator;
use KaririCode\ProcessorPipeline\Core\Handler\StageName;
use KaririCode\ProcessorPipeline\Exception\RateLimitExceededException;
use KaririCode\ProcessorPipeline\Integration\CircuitBreakerProcessor;
use KaririCode\ProcessorPipeline\Integration\RateLimitedProcessor;
use KaririCode\ProcessorPipeline\Integration\RetryingProcessor;
use KaririCode\ProcessorPipeline\Tests\Support\Resilience\FakeCallNotPermitted;
use KaririCode\ProcessorPipeline\Tests\Support\Resilience\FakeCircuitBreaker;
use KaririCode\ProcessorPipeline\Tests\Support\Resilience\FakeRateLimiter;
use KaririCode\ProcessorPipeline\Tests\Support\Resilience\FakeRetryPolicy;
use KaririCode\ProcessorPipeline\Tests\Support\StubFailingProcessor;
use KaririCode\ProcessorPipeline\Tests\Support\StubProcessor;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ResilienceDecoratorsTest extends TestCase
{
    // ── Circuit breaker ──────────────────────────────────────────────

    #[Test]
    public function admittedSuccessIsRecorded(): void
    {
        $breaker = new FakeCircuitBreaker();
        $stage = new CircuitBreakerProcessor(StubProcessor::uppercase(), $breaker);

        $this->assertSame('ABC', $stage->process('abc'));
        $this->assertSame(['acquire', 'success'], $breaker->log);
    }

    #[Test]
    public function admittedFailureIsRecordedWithItsErrorAndRethrown(): void
    {
        $breaker = new FakeCircuitBreaker();
        $error = new \RuntimeException('backend down');
        $stage = new CircuitBreakerProcessor(new StubFailingProcessor($error), $breaker);

        try {
            $stage->process('x');
            $this->fail('expected the failure to be rethrown');
        } catch (\RuntimeException $caught) {
            $this->assertSame($error, $caught);
        }
        $this->assertSame(['acquire', 'failure:backend down'], $breaker->log);
    }

    #[Group('fail-closed')]
    #[Test]
    public function rejectedCallNeverRunsTheProcessor(): void
    {
        $inner = new CountingProcessor();
        $stage = new CircuitBreakerProcessor($inner, new FakeCircuitBreaker(admits: false, retryAfterSeconds: 30));

        try {
            $stage->process('x');
            $this->fail('expected a rejection');
        } catch (CallNotPermittedException $rejected) {
            $this->assertSame(30, $rejected->retryAfterSeconds);
        }
        $this->assertSame(0, $inner->calls);
    }

    // ── Rate limiter ─────────────────────────────────────────────────

    #[Test]
    public function allowedCallRunsAndConsumesUnderTheGivenKeyAndCost(): void
    {
        $limiter = new FakeRateLimiter(limit: 5);
        $stage = new RateLimitedProcessor(StubProcessor::uppercase(), $limiter, key: 'api:crm', cost: 2);

        $this->assertSame('X', $stage->process('x'));
        $this->assertSame([['api:crm', 2]], $limiter->attempts);
    }

    #[Test]
    public function keyDefaultsToTheStageName(): void
    {
        $limiter = new FakeRateLimiter(limit: 5);
        $inner = StubProcessor::uppercase();

        new RateLimitedProcessor($inner, $limiter)->process('x');

        $this->assertSame([[StageName::of($inner), 1]], $limiter->attempts);
    }

    #[Group('fail-closed')]
    #[Test]
    public function denialThrowsWithTheWaitAndNeverRunsTheProcessor(): void
    {
        $inner = new CountingProcessor();
        $stage = new RateLimitedProcessor($inner, new FakeRateLimiter(limit: 1, retryAfter: 7), key: '203.0.113.9');
        $stage->process('first');

        try {
            $stage->process('second');
            $this->fail('expected a denial');
        } catch (RateLimitExceededException $denied) {
            $this->assertInstanceOf(CallNotPermittedException::class, $denied);
            $this->assertInstanceOf(Runtime::class, $denied);
            $this->assertSame(RateLimitExceededException::LIMIT_REACHED, $denied->getCode());
            $this->assertSame(7, $denied->retryAfterSeconds);
            $this->assertStringNotContainsString('203.0.113.9', $denied->getMessage());
            $this->assertNotContains('203.0.113.9', $denied->context);
        }
        $this->assertSame(1, $inner->calls);
    }

    // ── Retry ────────────────────────────────────────────────────────

    #[Test]
    public function retriesUntilSuccessAndWaitsAsThePolicySays(): void
    {
        $inner = new FlakyProcessor(failures: 2);
        $policy = new FakeRetryPolicy(maxAttempts: 3, delay: 10);
        $waits = [];
        $stage = new RetryingProcessor($inner, $policy, static function (int $ms) use (&$waits): void {
            $waits[] = $ms;
        });

        $this->assertSame('ok:x', $stage->process('x'));
        $this->assertSame([1, 2], $policy->askedFor);
        $this->assertSame([10, 20], $waits);
        $this->assertSame(3, $inner->calls);
    }

    #[Test]
    public function stopsWhenThePolicyDeclinesAndRethrowsTheLastError(): void
    {
        $inner = new FlakyProcessor(failures: 5);
        $waits = [];
        $stage = new RetryingProcessor($inner, new FakeRetryPolicy(maxAttempts: 2), static function (int $ms) use (&$waits): void {
            $waits[] = $ms;
        });

        try {
            $stage->process('x');
            $this->fail('expected the last failure');
        } catch (\RuntimeException $error) {
            $this->assertSame('flaky #2', $error->getMessage());
        }
        $this->assertSame(2, $inner->calls);
        $this->assertCount(1, $waits);
    }

    #[Test]
    public function nonRetryableErrorsAreRethrownAtOnce(): void
    {
        $inner = new StubFailingProcessor(new \LogicException('bug'));
        $policy = new FakeRetryPolicy();
        $stage = new RetryingProcessor($inner, $policy, static fn(int $ms) => null);

        $this->expectException(\LogicException::class);
        try {
            $stage->process('x');
        } finally {
            $this->assertSame([1], $policy->askedFor);
        }
    }

    #[Test]
    public function retryHonoursTheBreakerRejection(): void
    {
        $policy = new FakeRetryPolicy(maxAttempts: 2);
        $stage = new RetryingProcessor(
            new CircuitBreakerProcessor(new CountingProcessor(), new FakeCircuitBreaker(admits: false)),
            $policy,
            static fn(int $ms) => null,
        );

        $this->expectException(FakeCallNotPermitted::class);
        $stage->process('x');
    }

    #[Test]
    public function defaultWaitSleepsForTheDelay(): void
    {
        $stage = new RetryingProcessor(new FlakyProcessor(failures: 1), new FakeRetryPolicy(maxAttempts: 2, delay: 2));
        $started = hrtime(true);

        $this->assertSame('ok:x', $stage->process('x'));
        $this->assertGreaterThanOrEqual(2_000_000, hrtime(true) - $started);
    }

    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function defaultWaitSplitsMillisecondsAtSecondBoundaries(): void
    {
        require __DIR__ . '/../../Support/Resilience/nanosleep-probe.php';

        foreach ([[999, '0:999000000'], [1000, '1:0'], [1, '0:1000000']] as [$delay, $expected]) {
            $stage = new RetryingProcessor(new FlakyProcessor(failures: 1), new FakeRetryPolicy(maxAttempts: 2, delay: $delay));

            try {
                $stage->process('x');
                $this->fail('expected the default wait to pass the converted delay to the sleep boundary');
            } catch (\UnexpectedValueException $observed) {
                $this->assertSame($expected, $observed->getMessage());
            }
        }
    }

    #[Test]
    public function negativeAndZeroDelaysWaitZero(): void
    {
        $policy = new class implements \KaririCode\Contract\Resilience\RetryPolicy {
            public function shouldRetry(\Throwable $error, int $attempt): bool
            {
                return $attempt < 3;
            }

            public function delayMilliseconds(\Throwable $error, int $attempt): int
            {
                return $attempt === 1 ? -5 : 0;
            }
        };
        $waits = [];
        $stage = new RetryingProcessor(new FlakyProcessor(failures: 2), $policy, static function (int $ms) use (&$waits): void {
            $waits[] = $ms;
        });

        $stage->process('x');
        $this->assertSame([0, 0], $waits);
    }

    // ── All three ────────────────────────────────────────────────────

    #[Test]
    public function decoratorsExposeTheirInnerProcessorForStageNaming(): void
    {
        $inner = StubProcessor::uppercase();
        $composed = new RetryingProcessor(
            new CircuitBreakerProcessor(
                new RateLimitedProcessor($inner, new FakeRateLimiter(limit: 9)),
                new FakeCircuitBreaker(),
            ),
            new FakeRetryPolicy(),
            static fn(int $ms) => null,
        );

        $this->assertInstanceOf(ProcessorDecorator::class, $composed);
        $this->assertSame($inner::class, StageName::of($composed));
        $this->assertSame('X', $composed->process('x'));
    }
}

final class CountingProcessor implements Processor
{
    public int $calls = 0;

    #[\Override]
    public function process(mixed $input): mixed
    {
        ++$this->calls;

        return $input;
    }
}

final class FlakyProcessor implements Processor
{
    public int $calls = 0;

    public function __construct(
        private int $failures,
    ) {}

    #[\Override]
    public function process(mixed $input): mixed
    {
        ++$this->calls;
        if ($this->failures-- > 0) {
            throw new \RuntimeException('flaky #' . $this->calls);
        }

        return 'ok:' . (\is_string($input) ? $input : '');
    }
}
