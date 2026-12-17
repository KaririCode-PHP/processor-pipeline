<?php

declare(strict_types=1);

// KaririCode Devkit (kcode) installs the toolchain into .kcode/ and runs it
// with the configs committed at the root (ADR-009). Exact versions keep a
// gate result reproducible from the commit that produced it (§32).
return [
    // Specification 4.8.1 §13.4 (E-078): validation runs this package on the
    // request path, so instruction lanes keep the speed of its hot operations;
    // kcode perf:cachegrind gates them against the baseline (ADR-010).
    'performance' => [
        'benchmarks' => [
            'pipeline-process' => ['script' => 'tools/quality/lane-process.php'],
            'pipeline-build' => ['script' => 'tools/quality/lane-build.php'],
        ],
        'modes' => ['opcache', 'jit'],
        'tolerance' => 0.01,
        'instruction_baseline' => 'tools/quality/devkit-instructions.json',
    ],
    'quality_profile' => 'kariricode',
    'root_configs' => true,
    'tools' => [
        'phpunit' => '11.5.56',
        'phpstan' => '2.3.7',
        'psalm' => '6.19.1',
        'php-cs-fixer' => '3.95.27',
        'infection/infection' => '0.35.5',
        'tomasvotruba/cognitive-complexity' => '1.2.0',
    ],
];
