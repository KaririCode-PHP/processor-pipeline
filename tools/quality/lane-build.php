<?php

declare(strict_types=1);

/*
 * The workload of the lane pipeline-build, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): a validator that builds the pipeline of
 * a field when a request first needs it runs ProcessorBuilder::buildPipeline()
 * on the request path. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass builds 200 pipelines from
 * a specification of five entries, one of them configured, which clones its
 * prototype (ADR-005); it reads the size of every pipeline (E-094), and a run
 * whose total differs from the expected one fails (ADR-010).
 */

use KaririCode\Contract\Processor\ConfigurableProcessor;
use KaririCode\Contract\Processor\Processor;
use KaririCode\ProcessorPipeline\ProcessorBuilder;
use KaririCode\ProcessorPipeline\ProcessorRegistry;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// pipeline, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_PIPELINES = 200;

final class LanePassThrough implements Processor
{
    public function process(mixed $input): mixed
    {
        return $input;
    }
}

final class LaneLength implements ConfigurableProcessor
{
    private int $maxLength = PHP_INT_MAX;

    /**
     * @param array<string, mixed> $options
     */
    public function configure(array $options): void
    {
        $this->maxLength = is_int($options['maxLength'] ?? null) ? $options['maxLength'] : PHP_INT_MAX;
    }

    public function process(mixed $input): mixed
    {
        return is_string($input) && strlen($input) > $this->maxLength ? substr($input, 0, $this->maxLength) : $input;
    }
}

$passes = (int) ($argv[1] ?? 1);

$registry = new ProcessorRegistry()
    ->register('lane', 'trim', new LanePassThrough())
    ->register('lane', 'lowercase', new LanePassThrough())
    ->register('lane', 'required', new LanePassThrough())
    ->register('lane', 'email', new LanePassThrough())
    ->register('lane', 'length', new LaneLength());
$builder = new ProcessorBuilder($registry);
$specification = ['trim', 'lowercase', 'required' => true, 'email', 'length' => ['maxLength' => 64]];

$stages = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($index = 0; $index < LANE_PIPELINES; ++$index) {
        $stages += count($builder->buildPipeline('lane', $specification));
    }
}

if ($stages !== $passes * LANE_PIPELINES * 5) {
    fwrite(STDERR, sprintf("The lane built %d stages in %d passes.\n", $stages, $passes));
    exit(1);
}
