<?php

declare(strict_types=1);

namespace KaririCode\ProcessorPipeline\Integration;

/**
 * The isolated test records the default wait's conversion at the clock
 * boundary without sleeping. Never load this probe in the main test process.
 */
function time_nanosleep(int $seconds, int $nanoseconds): never
{
    throw new \UnexpectedValueException($seconds . ':' . $nanoseconds);
}
