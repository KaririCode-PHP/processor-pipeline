<?php

declare(strict_types=1);

/*
 * The workload of the lane pipeline-process, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): validation runs a pipeline for every
 * value of every request, so Pipeline::process() is on the request path.
 * Devkit passes the number of passes in $argv[1] and counts the instructions
 * of one steady pass. A pass runs 1,000 values through a pipeline of five
 * stages built once; it reads every output (E-094), and a run whose outputs
 * differ from the expected total fails (ADR-010).
 */

use KaririCode\Contract\Processor\Processor;
use KaririCode\ProcessorPipeline\ProcessorBuilder;
use KaririCode\ProcessorPipeline\ProcessorRegistry;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// pipeline, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_VALUES = 1_000;

final class LaneTrim implements Processor
{
    public function process(mixed $input): mixed
    {
        return is_string($input) ? trim($input) : $input;
    }
}

final class LaneLowercase implements Processor
{
    public function process(mixed $input): mixed
    {
        return is_string($input) ? strtolower($input) : $input;
    }
}

final class LaneRequired implements Processor
{
    public function process(mixed $input): mixed
    {
        if ($input === '' || $input === null) {
            throw new InvalidArgumentException('Value is required.');
        }

        return $input;
    }
}

final class LaneMaxLength implements Processor
{
    public function process(mixed $input): mixed
    {
        if (is_string($input) && strlen($input) > 64) {
            throw new InvalidArgumentException('Value is too long.');
        }

        return $input;
    }
}

final class LaneCollapseSpaces implements Processor
{
    public function process(mixed $input): mixed
    {
        return is_string($input) ? (preg_replace('/\s+/', ' ', $input) ?? $input) : $input;
    }
}

$passes = (int) ($argv[1] ?? 1);

$registry = new ProcessorRegistry()
    ->register('lane', 'trim', new LaneTrim())
    ->register('lane', 'lowercase', new LaneLowercase())
    ->register('lane', 'required', new LaneRequired())
    ->register('lane', 'maxLength', new LaneMaxLength())
    ->register('lane', 'collapseSpaces', new LaneCollapseSpaces());
$pipeline = new ProcessorBuilder($registry)->buildPipeline('lane', ['trim', 'collapseSpaces', 'lowercase', 'required', 'maxLength']);

$values = [];
for ($index = 0; $index < LANE_VALUES; ++$index) {
    $values[] = sprintf('  User%04d  Name@Example.ORG ', $index);
}

$length = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    foreach ($values as $value) {
        $output = $pipeline->process($value);
        $length += is_string($output) ? strlen($output) : 0;
    }
}

// 'user0000 name@example.org' is 25 characters long.
if ($length !== $passes * LANE_VALUES * 25) {
    fwrite(STDERR, sprintf("The lane processed %d characters in %d passes.\n", $length, $passes));
    exit(1);
}
