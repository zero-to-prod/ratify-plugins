# Architecture test performance review

Scope: the real-world architecture run in `~/Sites/sweetwater-proto` (133 Pest tests, 270–273 assertions, ~1.5 s reported in the pasted output), using the Ratify source in `~/dev/zero-to-prod/ratify` and the plugins in this repository.

Measurements below were taken twice: once with the current local `phpunit.xml` and once with the parse cache enabled. The host was periodically loaded, so absolute times moved by ~20–30%; the relative ordering was stable. The project was also still being edited during the investigation (325 PHP subjects, 4,451 rows in the current tree).

**Key finding that changes the previous draft:** the local, uncommitted `phpunit.xml` in `sweetwater-proto` currently contains:

```xml
<env name="RATIFY_CACHE" value="off"/>
```

That turns off Ratify's parsed-file cache for every Pest architecture run. As measured here, removing/overriding that line is worth **~0.9–1.1 s** on this project, which is more than every micro-optimization combined. The previous draft only recommended persisting `RATIFY_CACHE` in CI; in practice the cache is explicitly disabled in the test runner itself.

---

## Corrected cost model

### Cold vs warm Pest architecture run

Same tree, same host, `phpunit.xml` only changed in the `RATIFY_CACHE` line:

| Run | `duration_ms` | JUnit sum | `has no problems` | other rule tests | text tests |
| --- | ---: | ---: | ---: | ---: | ---: |
| `RATIFY_CACHE=off` (current local config) | 1,867 ms | 1,468 ms | 882–1,064 ms | ~0.26–0.36 s | ~0.04–0.05 s |
| persistent cache, cold folder | — | 1,468 ms | 1,064 ms | same | same |
| persistent cache, warm folder | 637–1,070 ms | 562 ms | 243 ms | ~0.27 s | ~0.05 s |

The Pest/PHP process boot itself is a fixed cost: a one-assertion probe test measured **~0.5–0.6 s** here. The architecture work itself is therefore roughly ~0.24 s (`problems`) + ~0.30 s (rules/assertions) + ~0.05 s (text) on a warm run.

### Warm phase breakdown (standalone process and Pest)

| Phase | Measured (warm) | Notes |
| --- | ---: | --- |
| `Ratify::load()` / evaluate `ratify.php` | ~50–100 ms | `SourceValues::all()` ~7–9 ms, `ArchitectureConfig` boot ~0.6–2.3 ms. |
| `Subjects::all()` | ~65–95 ms | Cold ~700–800 ms. Includes ~12–15 ms cache unserialize and ~22 ms reading + hashing 325 source files. |
| `Rows::all()` | ~107–160 ms | 325 subjects → 4,451 rows, 31 folder groups, 25 every-class rules. |
| `problems()` diagnostics, after rows exist | ~50–65 ms | `unused()` ~13–15 ms, `namedBySettings()` ~8–15 ms, `places`/`dead`/`misspelled` ~5–15 ms, `ofRows()` ~20 ms. |
| `checksForRule()` for all 123 rules | ~103–129 ms | `rulesFor()` called 123× ~16–19 ms, full-row filter 123× ~40–44 ms, remaining ~45 ms in `askedBy`/`isCheckedBy`/closure work. |
| `RuleTests::asked()` | ~13 ms | `json_encode($Expectation)` repeated for each requirement. |
| expectation checks (all rules, excluding dependencies) | ~23–37 ms | Subject normalization (`array_map(strtolower(...))`, etc.) is repeated per rule. |
| dependency tests (`useOnly`/`notUse`/`beUsedOnlyBy`) | ~15–35 ms | ~4 tests for `beUsedOnlyBy`, 2 for `notUse`, 2 for `useOnly`. |
| `ForbiddenText` tests | ~42–55 ms | file discovery ~10 ms; rest reading/regex. |

### Challenges to the previous draft

- **The cache is off, not merely cold in CI.** Removing `RATIFY_CACHE=off` is the single biggest win and must be item #1 for `sweetwater-proto`.
- **`checksForRule()` saving is ~55–70 ms, not 80–100 ms.** The measured 103–129 ms splits into ~40–44 ms row filters and ~16–19 ms repeated `rulesFor()`; the rest is still paid after indexing.
- **Plugin `Paths` caching is a ~4–8 ms win in this project, not 10–25 ms.** Only `Rector` is a `Checker` here (`PhpStan` is a `Tool`/`LooksAt`), and ~4,451 rows + ~473 `missedBy()` calls cost roughly 1.8 µs per `looksAt()`. It still scales poorly, but it is not a top-tier win for this project.
- **The fixed Pest bootstrap is large but variable (~0.5–0.6 s in the probe).** It was previously quoted as ~0.8 s; that depends on host load. Optimizing the architecture work cannot remove this floor.
- **Subject caching is still worthwhile but bounded.** Warm `Subjects::all()` is ~65–95 ms, of which ~22 ms is read+hash and ~12–15 ms is unserialize. Persisting resolved subjects or at minimum using size+mtime to avoid re-reading unchanged files is a ~35–50 ms-per-process win.
- **The previous ForbiddenText estimate (~45 ms) is accurate**; it is not a priority.
- **`SourceValues::all()` (~7–9 ms per definition load) is confirmed.** It is repaid in every process that evaluates `ratify.php`: Pest, `ratify --test`, PHPStan, Rector, Pint (in `composer ratify`).

---

## Ranked recommendations across projects

1. **sweetwater-proto: remove `RATIFY_CACHE=off` from `phpunit.xml` and use a persistent cache directory.** (~0.9–1.1 s; configuration only.)
2. **ratify core: index rows by rule and memoize `rulesFor()`/`canCheck()`.** (~55–70 ms warm, removes O(rules × rows).)
3. **ratify core: literal fast paths + cached selector metadata + indexed `Asking`.** (~40–80 ms of `Rows::all()`/selector work; scales with folders × rules × subjects.)
4. **ratify core: cache resolved `Subject` graph, and avoid reading/hashing content when size+mtime match.** (~35–50 ms warm per process.)
5. **ratify-plugins: cache normalized `Subject` views in `Expectations`.** (~10–20 ms of expectation checking.)
6. **ratify-plugins: memoize expectation JSON keys in `RuleTests::asked()`.** (~8–10 ms.)
7. **sweetwater-proto: cache `SourceValues::all()` and memoize `ArchitectureConfig::tag()`.** (~6–10 ms per definition load, repaid across processes.)
8. **ratify-plugins: cache `Paths` in `PhpStan`/`Rector` and pre-normalize `Paths::contains()`.** (~4–8 ms here; grows with rows and checker tools.)
9. **ratify-plugins / core: reuse core file discovery in `TextFiles` and dependency indexes.** (~5–15 ms; lower priority.)
10. **ratify core: trim validation/load and cache `Row::asks()`/identity strings.** (~10–20 ms per process.)

Suggested implementation order: 1 → 2 → 3 → 5 → 6 → 4 → 7 → 8 → 9 → 10. Items 2, 3, 5, and 6 are small, local changes with predictable gains; item 4 is the riskier cache-design change.

Executable plans for items 1–10 are in [implementation-plans/README.md](implementation-plans/README.md).

---

## ratify (core) — ranked

### 1. Index rows by rule and cache per-checker results

**Where:** `src/Rows.php` (`rulesFor`, `checksForRule`, `ruleRows`, `checkersOf`, `isCheckedBy`), `src/Row.php`.

**Problem:** Every `checksForRule()` call recomputes `rulesFor($Checker)` (iterating held entries and every-class rules, invoking `canCheck()` each time), then filters all 4,451 rows for the rule. With 123 rule tests that is 123 repeated passes over the same rows. Measured: `rulesFor()` × 123 ~16–19 ms plus row filtering × 123 ~40–44 ms inside a 103–129 ms `checksForRule` phase.

**Change:**

- Build `array<string, list<Row>> $rowsByRule` once when `all()` is built; make `ruleRows()` a lookup.
- Cache `rulesFor(Checker)` (keyed by checker object identity, e.g. a `WeakMap` or `SplObjectStorage`) and its name set; reuse it in `checksForRule()`.
- Cache `canCheck()` per `(Checker object, Expectation::class)` (not per row/subject). With the plugins in this project all implementations are class-based; if an implementation may depend on the expectation value, key on the expectation object instead of the class.
- Keep the per-subject row cache; ensure `isCheckedBy()` reuses `checkersOf()` results instead of re-running `looksAt()`.

**Expected:** ~55–70 ms warm saved in this project, and it removes the largest scaling term as the number of rules/rows grows.

### 2. Fast-path literal patterns and cache selector metadata

**Where:** `src/Selectors/Pattern.php`, `src/Selectors/TakesClasses.php`, `src/Selectors/TakesNames.php`, `src/Selectors/AllOf.php`, `src/Asking.php`.

**Problem:**

- A single `problems()` call makes tens of thousands of `Pattern::match()` calls; almost all folder/class patterns are literals (no `<` or `*`), yet every match runs `preg_match`.
- `TakesClasses::matchClass()` recomputes `captures()` on every subject; `captures()` re-runs `Pattern::mentions()` over every name and `array_intersect`. `TakesNames` does the same `mentions()` work per match. `AllOf::match()` calls `captures()` repeatedly per subject.
- `Asking::byShapes()` loops all ~31 folder groups for every subject and calls `Pattern::match()`; `Asking::byRules()` loops all 25 every-class rules for every subject.
- `Rows::all()` takes ~107–160 ms warm; this scales multiplicatively with subjects × folders × rules.

**Change:**

1. Add a literal fast path to `Pattern::match()`:
   - If no `<` and no `*`: for exact matching compare with `strcasecmp($name, $pattern) === 0`; for `isBelow`, do a case-insensitive prefix check with a `\` boundary. Return `[]` captures.
   - Keep regex compilation only for patterns with wildcards; consider caching capture metadata alongside the compiled regex.
2. Cache `mentions()`/`captures()` per selector instance. Selectors are immutable; a `WeakMap<Selector, list<string>>` or a property computed in the constructor works. Avoid `array_flip($names)` in `Pattern::one()` on every match; precompute the flip for wildcard patterns.
3. Index `Asking::byShapes()` by the literal namespace prefix of each held folder, falling back to wildcard folders. Subjects should only scan the matching folder chain.
4. In `Asking::byRules()`, group `EveryClass` selectors by kind/prefix where possible, or at minimum rely on the literal fast path above. Cache `Expectation::appliesTo()` lookups by expectation class.

**Expected:** ~40–80 ms saved in `Rows::all()`/`problems()` warm; larger relative savings in projects with more folders/rules. This is the second-largest warm win after the `Rows` index.

### 3. Cache the resolved Subject graph and make the parsed cache cheaper

**Where:** `src/ScannedSubjects.php` (`all()`, `subject()`, `find()`, `located()`), `src/ParsedFileCache.php`, `src/ParsedFileStore.php`, `src/ParserReader.php`.

**Problem:** Warm-cache `Subjects::all()` still takes ~65–95 ms per process. It reads and hashes all 325 source files (~22 ms), unserializes the ~3 MB cache (~12–15 ms), then resolves ancestor/interface/trait chains through `ComposerLocator` and rebuilds every `Subject`. Cold-cache is ~700–800 ms.

**Change:**

- Persist resolved `Subject` data (or the final class-to-Subject map) in the same cache, validated by parser version + per-file signatures. If serializing full `Subject` objects makes the cache much larger/slower, persist the compact declaration metadata after ancestor resolution instead.
- When the cache has a matching size+mtime, skip full content read+hash; fall back to content hash on mismatch. (Compute the hash when writing the entry.)
- Reduce cache size: `ParsedFileStore` serializes all `UseSite` objects for all project files (~3 MB). Consider storing compact arrays rather than objects, or splitting declarations from uses so commands that never ask for uses do not pay for loading them. Use sites are owned by `ParsedFile`, so keep the split within `ScannedSubjects`' read path.
- Note: the store's version check currently reads the parser/source files on every process (`file_get_contents`); keep that cheap or memoize the version in the cache header.

**Expected:** ~35–50 ms warm per process from avoiding read+hash and subject reconstruction; additional cold-start savings if declarations/uses are split. Less valuable after item 1 of the global ranking is fixed, because the cold parse is already amortized.

### 4. Trim definition validation/load and cache row identity/asks

**Where:** `src/Validation.php` (`shapes`, `expectation`, `conflicts`, `names`), `src/Row.php` (`asks`), `src/Rows.php` (`unused`, `ofRows`, `changes`, `identity`).

**Problem:** `Ratify::load()` is ~50–100 ms per process. `Validation::names()` globs the expectations/selectors directories and calls `is_subclass_of()` (autoloading classes) on every load. `shapes()` runs `json_encode()`/`canCheck()` for every expectation, and `conflicts()` recomputes folder ranks/pairs. In `Rows`, `unused()` calls `self::identity($Row)` twice per row and `Row::asks()` re-encodes the same expectation JSON each time; `ofRows()` recomputes contradiction pairs.

**Change:**

- Cache `canCheck()` per expectation class/checker (same cache as item 1) and avoid repeated `json_encode()` of immutable expectations; precompute folder rank/pattern once.
- Replace the `glob()+is_subclass_of()` scan in `Validation::names()` with a static class list or Composer classmap lookup.
- Memoize `Row::asks()` (a private nullable property on `Row`, or compute once in `Asking`) and cache per-subject contradiction pairs while building `ofRows()`.
- `unused()` / `changes()` build fresh `Asking` instances for candidate exceptions; compute baseline identities per subject once and only re-evaluate subjects covered by the exception.

**Expected:** ~10–20 ms per process, which matters because `ratify --test`, PHPStan, Rector, and Pest each load the definition in a separate process.

---

## ratify-plugins — ranked

### 1. Cache normalized Subject views in `Expectations`

**Where:** `src/PestArch/Expectations.php` (`checkDirect` and the helper methods).

**Problem:** Each rule test repeatedly lowercases and remaps the same immutable `Subject` arrays (`array_map(strtolower(...), $Subject->parents())`, interfaces, traits, attributes, methods, public methods, flipped method lookups) for each of the 123 rule tests. The same ~325 subjects are checked across many rules. Total expectation checking (excluding dependencies) is ~23–37 ms.

**Change:** Store a per-Subject normalized view in a `WeakMap<Subject, array>` on `Expectations` (or a shared static cache): lowercased parents/interfaces/traits/attributes/methods/publicMethods, flipped method sets, and unresolved flag/string. Reuse it in `Extend`, `Implement`, `UseTraits`, `HaveAttributes`, `BeInvokable`, `HaveMethods`, `HaveNoPublicMethodsBesides`, `HaveReturnType`, etc.

**Expected:** ~10–20 ms across the 123 rule tests; fewer allocations and scales with subjects × rules.

### 2. Cache expectation grouping in `RuleTests::asked()`

**Where:** `src/PestArch/RuleTests.php`.

**Problem:** `asked()` calls `json_encode($Bound->Expectation)` for every requirement (thousands of times, ~13 ms total), even though the same immutable `Expectation` instance is reused across many subjects/rows.

**Change:** Memoize `json_encode($Expectation)` per expectation object in a `WeakMap` so the structural grouping key is computed once. Keep the value-based grouping semantics; do not switch blindly to `spl_object_id()` because wildcard-bound expectations are separate objects that may still need to group by value.

**Expected:** ~8–10 ms; simple and low risk.

### 3. Cache `Paths` in PhpStan and Rector; normalize `Paths` once

**Where:** `src/PhpStan/PhpStan.php` (`looksAt`), `src/Rector/Rector.php` (`looksAt`), core `src/Rows.php` (`checkersOf`, `missedBy`), core `src/Paths.php`.

**Problem:** `looksAt()` allocates `new Paths(...)` and walks all configured paths (`Place::path()` + `array_any`) on every call. In this project `Rows::ofRows()`/`missedBy()` invoke Rector's `looksAt()` thousands of times (~4,451 rows + ~473 files across visible files; PhpStan is only a Tool `LooksAt`, called for settings checks). Measured ~1.8 µs per call; caching the `Paths` object saves ~4–8 ms here, with a bigger effect in projects that add more `Checker` tools.

**Change:**

- Construct one `Paths` instance in the constructor (or normalize `$in`/`$skipping` once in `Paths`) and call `$this->Paths->contains($path)`.
- Precompute normalized paths/prefixes in `Paths::contains()` instead of creating closures per call, or store a prepared matcher.
- Apply the same to `PhpStan` for its settings/looksAt path checks.

**Expected:** ~4–8 ms in this project's `problems()`, scaling with rows and checker tools.

### 4. Reuse core file discovery in `TextFiles` and dependency indexes

**Where:** `src/PestArch/TextFiles.php`, `src/PestArch/ForbiddenText.php`, `src/PestArch/Dependencies.php`, core `src/UseIndexes.php`.

**Problem:** `TextFiles::in($folder, $names)` uses Symfony Finder and keys by folder + glob, so the same folder is walked again for a different glob. It also re-implements file discovery already cached by Ratify's `SourceCache`. Dependency scans call `Composer::userNamespacesWithDirectories()` when building indexes and use Finder for extra paths.

**Change:**

- For source roots, reuse `Ratify->Source->cache()->phpFilesIn()` (or expose a public helper), or cache directory listings independent of the glob and filter in PHP.
- Memoize the Composer namespace/directory result in `Dependencies` statically.
- In `UseIndexes::get()`, reuse `SourceCache::phpFilesIn()` for paths under a configured namespace; fall back to Finder only for arbitrary external paths.
- Avoid rebuilding indexes for the same file sets; keep `ParsedFileCache` as the shared parse source.

**Expected:** ~5–15 ms combined in this project; more when there are many `ForbiddenText` rules/folders or repeated dependency scopes.

---

## sweetwater-proto — ranked

### 1. Enable the parse cache in `phpunit.xml` (and persist it in CI)

**Where:** `~/Sites/sweetwater-proto/phpunit.xml` (currently has an uncommitted `<env name="RATIFY_CACHE" value="off"/>`), CI config, and developer setup.

**Problem:** The local `phpunit.xml` explicitly disables the parse cache for every Pest command, so `has no problems` reparses the project and its ancestors on every run. On this host, enabling a persisted cache changed the warm Pest run from 1,867 ms to 637–1,070 ms, and the `problems` test from ~0.9–1.1 s to ~0.24 s.

**Change:**

- Remove the `RATIFY_CACHE=off` line from `phpunit.xml` (keep it only as an explicit override for cold-cache benchmarks, e.g. `RATIFY_CACHE=off vendor/bin/pest ...`).
- Point `RATIFY_CACHE` at an ignored persistent directory (e.g. `storage/framework/cache/ratify` or `.cache/ratify`) in local/CI setup.
- Cache that directory in CI keyed on `composer.lock`, PHP version and the Ratify/php-parser versions.
- Do not set `RATIFY_CACHE=off` in CI; ensure the directory is writable. A pre-warm step before `composer ratify` avoids the first-process cost; the store validates cache entries by content hash, so stale caches are safe.

**Expected:** ~0.9–1.1 s saved on every run here (including repeated local runs), roughly 40–50% of the total. Highest-leverage project change.

### 2. Cache `SourceValues::all()`

**Where:** `tests/Support/SourceValues.php`; called while evaluating `ratify.php` (~line 1309).

**Problem:** Every process that evaluates `ratify.php` runs `SourceValues::all()`: Symfony Finder over `app/Sources`, then `enum_exists()`/autoloading for every source enum. Measured ~7–9 ms per load. `composer ratify` loads `ratify.php` in the `ratify` CLI, PHPStan, Rector, Pint and Pest, so this is paid multiple times.

**Change:** Cache the computed list in a generated PHP/JSON file under `bootstrap/cache` keyed by `app/Sources/**/*.php` mtimes/hashes (or regenerate it in `composer types`/`fix`), and use the cache when valid. At minimum memoize in-process.

**Expected:** ~6–9 ms per process that loads the definition; ~30–45 ms across a full `composer ratify`/CI run.

### 3. Memoize `ArchitectureConfig::tag()`

**Where:** `tests/Support/ArchitectureConfig.php`.

**Problem:** `tag()` iterates all 167 enum cases and reflects each case's `Tags` attributes on every call; helpers call it ~17 times while building `ratify.php`. Individually small (~0.6–2.3 ms total warm), but pure repeated reflection.

**Change:** Build a static `Tag => list<case>` map once per process and have all helpers read from it.

**Expected:** ~1–2 ms per load; trivial, low risk.

### 4. Keep the architecture run single-process and avoid duplicate definition work

**Where:** `composer.json` scripts (`ratify`, `test`) and CI.

**Observations:**

- `composer ratify` runs `ratify --test`, PHPStan, Rector, Pint, then `vendor/bin/pest tests/ArchitectureTest.php` — five separate PHP processes each loading `ratify.php`. That is expected, but the persistent parse cache, `SourceValues` cache, and definition-load trims all compound across those processes.
- Running the architecture test with `--parallel` would add worker startup/duplication because Pest parallelizes by file; keep it single-process.
- Keep `tests/ArchitectureTest.php` out of the Unit/Feature coverage suite unless needed; it is already separate. Do not add it to a second run in `check`.
- `composer test` uses `pest --parallel --tia`; ensure the cached definition/source files are still available under that workflow.

**Expected:** avoids paying process startup and cold parsing twice; no direct code change.

---

## Suggested implementation order (updated)

1. **sweetwater-proto:** remove `RATIFY_CACHE=off` from `phpunit.xml`; use a persistent ignored cache dir and CI cache. (~0.9–1.1 s warm; configuration only.)
2. **ratify core:** `Rows` by-rule index + `rulesFor`/`canCheck` memoization. (~55–70 ms warm, scalable.)
3. **ratify core:** `Pattern` literal fast path + selector `mentions`/`captures` cache + `Asking` index. (~40–80 ms warm, scalable.)
4. **ratify-plugins:** normalized Subject views in `Expectations`; memoized expectation keys in `RuleTests::asked`. (~20–30 ms warm.)
5. **ratify core:** cache resolved Subject graph / mtime fast path; compact parsed cache. (~35–50 ms warm per process.)
6. **sweetwater-proto:** cache `SourceValues::all()`; memoize `ArchitectureConfig::tag()`. (~6–10 ms per load; compounds across processes.)
7. **ratify core:** validation/load trims and `Row::asks()`/identity caching. (~10–20 ms per process.)
8. **ratify-plugins / core:** `Paths` caching, text-file walking, and dependency-index reuse. (~10–20 ms combined here.)

After item 1, the warm architecture run here is ~0.6–1.1 s (mostly Pest process setup plus ~0.4–0.5 s of actual work). Items 2–4 should bring the architecture work itself down to roughly ~0.2–0.3 s, leaving the fixed ~0.5–0.6 s Pest/PHP boot cost as the floor unless the test process itself is changed.
