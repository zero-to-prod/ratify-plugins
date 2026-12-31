# Performance implementation plans

Implementation plans for the ranked recommendations in
[`../performance-recommendations.md`](../performance-recommendations.md).

Each plan is written to be executable on its own: it names the files, the current
behavior, the proposed design, compatibility constraints, tests, and benchmarks.
Numbers are from the investigation in `~/Sites/sweetwater-proto` (325 subjects,
4,451 rows, 123 `EveryClass`/`ClassesIn` rules); host load varied, so use the
relative ordering and re-measure before/after.

| # | Project | Change | Plan |
| ---: | --- | --- | --- |
| 1 | sweetwater-proto | Enable and persist `RATIFY_CACHE` (remove `off`) | [01-sweetwater-ratify-cache.md](01-sweetwater-ratify-cache.md) |
| 2 | ratify core | Index rows by rule; cache `rulesFor()`/`canCheck()` | [02-ratify-rows-index.md](02-ratify-rows-index.md) |
| 3 | ratify core | Pattern literal fast path, selector metadata cache, `Asking` index | [03-ratify-selectors.md](03-ratify-selectors.md) |
| 4 | ratify core | Cache resolved `Subject` graph and avoid re-reading unchanged files | [04-ratify-subject-cache.md](04-ratify-subject-cache.md) |
| 5 | ratify-plugins | Normalized per-Subject views in `Expectations` | [05-plugins-expectations-view-cache.md](05-plugins-expectations-view-cache.md) |
| 6 | ratify-plugins | Memoize expectation JSON in `RuleTests::asked()` | [06-plugins-ruletests-asked-cache.md](06-plugins-ruletests-asked-cache.md) |
| 7 | sweetwater-proto | Cache `SourceValues::all()`; memoize `ArchitectureConfig::tag()` | [07-sweetwater-source-values-and-tag.md](07-sweetwater-source-values-and-tag.md) |
| 8 | ratify-plugins + core | Cache `Paths` in `PhpStan`/`Rector`; pre-normalize `Paths::contains()` | [08-plugins-paths-cache.md](08-plugins-paths-cache.md) |
| 9 | ratify-plugins + core | Reuse core file discovery in `TextFiles` and dependency indexes | [09-plugins-file-discovery-reuse.md](09-plugins-file-discovery-reuse.md) |
| 10 | ratify core | Trim validation/load and cache `Row::asks()` / identity | [10-ratify-validation-and-row-cache.md](10-ratify-validation-and-row-cache.md) |

## Recommended execution order

The ranking above is by leverage; the lowest-risk and most compounding change
order is:

1. Plan 1 (sweetwater cache) — configuration only, largest measured win.
2. Plans 2, 3, 5, 6 — local, predictable CPU/allocation changes.
3. Plan 4 — larger cache-design change; do after profiler confirms the warm
   subject build is still worth it.
4. Plan 7 — sweetwater support caches.
5. Plans 8, 9, 10 — smaller or more environment-dependent wins.

## Commands used for validation

Core (`~/dev/zero-to-prod/ratify`):

```bash
composer test
composer check
```

Plugins (`~/dev/zero-to-prod/ratify-plugins`):

```bash
composer test
composer check
```

Real project (`~/Sites/sweetwater-proto`):

```bash
vendor/bin/pest tests/ArchitectureTest.php
composer ratify
```

For benchmarks, keep the measurement isolated from normal runs: capture
`--log-junit` output and/or use `RATIFY_CACHE=off` only as an explicit cold
baseline, not as the normal test configuration.
