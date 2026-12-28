# Controlled instruction-baseline refresh

The maintainer approved this refresh on 2026-12-26 following a direct
comparison between the unchanged upstream runtime at
`c2e7ebfbd98874c900a5759c5c9b179a814ca58d` and the DevKit migration
candidate at `27c25110193aef4b2ce8e1176d710658ac474d2f`.
The runtime source and benchmark tools are identical across those trees.

Measurements used the signed, admitted DevKit 1.14.0 PHAR
(SHA-256 `02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`),
Debian PHP 8.4.28 (8.4.28-1~deb13u1) with OPcache and tracing JIT,
and Valgrind 3.24.0 (1:3.24.0-3).
The original `perf:cachegrind --json` comparison returned precisely the
same counts for both revisions:

| Lane | Original baseline | Main and candidate | Change |
|---|---:|---:|---:|
| pipeline-process/opcache | 5357096 | 5374101 | +0.3174% |
| pipeline-process/jit | 3650440 | 3670440 | +0.5479% |
| pipeline-build/opcache | 3363692 | 3399492 | +1.0643% |
| pipeline-build/jit | 2070807 | 2072805 | +0.0965% |

The historical build/OPcache reference fails on main itself. There is no
measured runtime difference caused by the migration. The maintainer
authorized refreshing the baseline on main, not on the candidate.
Executing the governed `perf:cachegrind --update-baseline` against the
detached main revision recorded 5374099, 3670440, 3399492 and 2072805
instructions respectively; the two-instruction repeat difference is
recorded here rather than rounded away.

The tolerance remains 1%, and benchmark methodology, source, workload,
modes and reported units remain unchanged. A fresh candidate comparison
is required; this record alone does not establish admission.
