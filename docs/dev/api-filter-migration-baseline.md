### Baseline snapshot

This document records the filter contract on baseline commit `292d462a`, before the parameter migration. Query names below are the existing public API names; the recommendations are to keep them unless a measured, reviewed change is approved. The user has specified one intentional result change: `mediaObjects.mediaObject.description` should perform accent-insensitive search only.

- The source inventory contains 283 `#[ApiFilter]` declarations across 85 API resource classes. A production cache clear recorded 281 application `ApiFilter` deprecations, 458 `Operation::$filters` deprecations, and two Symfony 8.1 Vich uploader-namer deprecations in `/tmp/deprecations.txt`. The notice count is not a one-to-one source-attribute count; the Vich notices are unrelated upstream work.
- There are 19 explicit operation-level `new QueryParameter(...)` declarations on nine resource classes. They all use the public key `search`, with resource-specific code-view/email filters; preserve and merge these declarations rather than overwriting them.
- There are 39 shared subresource filter attribute declarations in `api/src/Entity/`. The earlier count of 29 was incorrect. They use these prefixes: `analyses.analysis`, `analysesMicrostratigraphicUnits.analysis`, `stratigraphicUnit`, `contextStratigraphicUnits.stratigraphicUnit`, `subject.stratigraphicUnit`, `subject.contextStratigraphicUnits.stratigraphicUnit`, `subject.sampleStratigraphicUnits.stratigraphicUnit`, `sampleStratigraphicUnits.stratigraphicUnit`, `mediaObjects.mediaObject`, and `stratigraphicUnit.mediaObjects.mediaObject`.
- The shared attributes are repeatable and currently specify only prefixes; no resource supplies custom field lists. Each compiler pass uses its family defaults when an override list is empty (`$configProps ?: $defaultProps`), so an empty list cannot currently disable a default family.
- The production OpenAPI export has OpenAPI version `3.2.0`, 433 paths, 615 operations, 11,847 query-parameter entries, and 1,108 distinct query names. These entries include repeated parameters and generated pagination/order parameters. The per-operation snapshot is in [`api-filter-migration-inventory.json`](api-filter-migration-inventory.json), described below.

### Expanded inventory

`api-filter-migration-inventory.json` records every exported path and method, the operation ID, router resource class, and all query parameter descriptions/schemas, along with every active direct filter, shared attribute and explicit `new QueryParameter` declaration found under `api/src/Entity/` and `api/src/Metadata/`, including source path, line and imports. It retains all 11,847 parameter entries using `queryParameterRefs` indexes into `parameterDefinitions` to deduplicate their 1,130 distinct complete definitions. Of the 615 operations, 614 map to one resource class; `POST /api/login` is not an API resource route. Source declarations and published parameters are recorded separately: resolving inheritance, shared compiler-pass defaults, and actual predicate behavior still requires the source/default table and runtime tests, not just the OpenAPI snapshot. Compiler-pass defaults and override behavior are documented in the next section.

To regenerate against the running production stack, run `python3 docs/dev/generate-api-filter-baseline.py`; it exports OpenAPI and router metadata, reads current source declarations, and **overwrites** the inventory. Preserve the baseline snapshot before running it after migration. To compare operation keys, query names, and schemas without overwriting the snapshot, run `python3 docs/dev/generate-api-filter-baseline.py --check` after rebuilding the production cache. `sourceCommit` identifies `HEAD`, not uncommitted changes, and generated descriptions show the current configured API rather than a guarantee that every documented value works.

### Shared subresource defaults

The compiler passes in `api/src/DependencyInjection/Compiler/` define the fields expanded under every matching prefix. `P` below means the prefixed field path.

| Shared family | Existing parameter shapes | Default fields |
|---|---|---|
| Analysis | `P=value`, `P[gt/gte/lt/lte/between]=...`, `exists[P]=true/false`, unaccented `P=text` | Search: `createdBy.email` exact, `identifier` ipartial, `laboratory` ipartial, `responsible` ipartial, `status` exact, `type` exact, `type.code` exact, `type.group` exact, `year` exact. Range: `year`. Exists: `laboratory`, `responsible`, `summary`. Unaccented: `summary`. |
| Media object | `P=value`, `P[gt/gte/lt/lte/between]=...`, `P=true/false`, `exists[P]=true/false`, unaccented `P=text` | Search: `sha256` exact, `originalFilename` ipartial, `mimeType` ipartial, `type.group` exact, `type` exact, `description` ipartial, `uploadedBy.email` ipartial, `uploadDate` exact. Range: `size`, `uploadDate`. Boolean: `public`. Exists: `description`. Unaccented: `description`. |
| Stratigraphic unit | `P=value`, `P[gt/gte/lt/lte/between]=...`, `exists[P]=true/false`, unaccented `P=text` | Search: `area`, `building`, `chronologyLower`, `chronologyUpper`, `number`, `site`, `year` exact. Range: `chronologyLower`, `chronologyUpper`, `number`, `year`. Exists: `description`, `interpretation`, `chronologyLower`, `chronologyUpper`. Unaccented: `description`, `interpretation` (configured as `partial`). |

The prefixes above occur on resources in `api/src/Entity/Data/`, including the analysis joins, botany resources, `Context`, `Individual`, `MicrostratigraphicUnit`, paleoclimate resources, `Pottery`, `Sample`, `SedimentCore`, `StratigraphicUnit`, and zoo `Bone`/`Tooth`. The concrete annotation sites are the source of truth for which prefix applies to each operation. For example, `/api/data/zoo/bones` expands `analyses.analysis.*` and `stratigraphicUnit.*`; `/api/data/analyses` exposes `mediaObjects.mediaObject.*`.

### Direct and custom filter inventory

| Existing filter family | Existing URL examples | Recommendation and replacement candidate | Baseline compatibility conditions |
|---|---|---|---|
| `SearchFilter` exact / association exact | `P=value`, `P[]=value` | **Keep.** Candidate: `ExactFilter`; `IriFilter` only where association IRI resolution matches existing behavior. | Compare scalar and arrays, numeric IDs versus IRIs, collection associations, empty and repeated values, and nested paths. |
| `SearchFilter` partial / ipartial | `P=text` | **Keep.** Candidate: `PartialSearchFilter`; set case sensitivity deliberately. | `partial` is case-sensitive while `ipartial` is case-insensitive. Check collation, wildcards, non-ASCII input, and arrays. |
| `BooleanFilter` | `P=true` / `false` | **Keep.** Candidate: Boolean `QueryParameter` with `ExactFilter`. | Verify `true`, `false`, `1`, `0`, missing and malformed inputs, including reject-versus-ignore behavior. |
| `ExistsFilter` | `exists[P]=true` / `false` | **Keep.** Candidate: parameter-aware `ExistsFilter` under the existing `exists` root. | Check bracket parsing, dotted paths, nullable fields, collections and false values. |
| `RangeFilter` | `P[gt/gte/lt/lte]=value`, `P[between]=lower..upper` | **Keep.** Candidate: `ComparisonFilter` composed with exact search where both use the same key. | Preserve the legacy operators and inclusive boundaries. The `StratigraphicUnit` pilot accepts native `[ne]` and documents it where the filter is visible; malformed numeric values are rejected by parameter validation. Compare malformed bounds and simultaneous scalar/bracket forms. |
| `OrderFilter` | `order[P]=asc` / `desc` | **Keep.** Candidate: `SortFilter` with the legacy `order` root. | Preserve multiple fields, direction defaults, null ordering, nested joins and pagination. Avoid a client serializer change without measured reason. |
| `UnaccentedSearchFilter` | `P=text`; aliases may use `search=text` | **Keep; custom.** Keep `LOWER(unaccented(...))`, explicit target paths and configured OR logic. | Native partial search alone is not accent-insensitive. Verify joins, OR behavior and SQL plans. |
| `SearchPropertyAliasFilter` | `search=text` | **Keep; custom/composed.** Existing single-target aliases include `search -> value` in botany element/part, history location, pottery functional form, zoo bone, bone-end-preserved and bone-part vocabularies. | Preserve trimming, accent-insensitive matching and explicit target mapping. |
| `SearchMultiPropertyAliasFilter` | `search=text` | **Keep; custom/composed.** Botany taxonomy searches `flat.value OR englishName`; zoo taxonomy searches `value OR englishName`. | Preserve OR semantics, accent handling and target joins. |
| `SearchContextFilter`, `SearchSiteFilter`, `SearchSiteAndIdFilter` | `search=text` | **Keep; custom.** Preserve each domain-specific parser and predicate. | Context splits on the first dot; site/ID behavior is not equivalent to generic contains search. |
| `SearchHierarchicalVocabularyFilter` | `search=text` | **Keep; custom or proven composition.** Preserve case-insensitive contains matching across group/value. | Despite its name, current behavior does not traverse a hierarchy; check empty/`0` handling and actual predicates. |
| `BoneTeethFilter` | `teeth=true` / `false` | **Keep; custom.** Truthy values filter codes `MAX` or `N`; false-like values leave the collection unchanged. | `0`, `no`, and `off` are false-like; other non-empty strings are truthy. |
| `BitmapFilter` | `P[and]=mask`, `P[any]=mask`, scalar `P=mask` | **Keep; custom.** Preserve integer/IRI mask extraction and bitwise predicates. | Scalar defaults to AND but overlaps exact association search; `[exact]` is mentioned in a comment but is not implemented. |
| `OptionalUpperLimitRangeOverlapFilter` | `P=value`, `P[gt/gte/lt/lte/between]=...` | **Keep; custom.** Preserve interval overlap and `COALESCE(upper, lower)`. | Generic comparison is not equivalent; verify boundary, invalid-input and empty-range behavior. |
| `Granted*Filter` | `granted=...` | **Keep; custom.** Preserve each optional user-sensitive predicate. | `granted` is a query filter, not an authorization boundary; separately verify access control. |
| `DynamicCollectionOrderFilter` | `order[P]=asc` / `desc` | **Keep; custom where needed.** Preserve collection-specific ordering in the shared `order` namespace. | Check direction, duplicates, nulls and pagination before using generic sorting. |

Special alias implementations are found on `Analysis\Type` and `MediaObject\Type` (`SearchHierarchicalVocabularyFilter`), the vocabulary classes named above, and `History\WrittenSource` (`UnaccentedSearchFilter` alias `search` to `title`, `author.value` and `author.variant`). The existing `search` operation parameters are declared in `User`, `Analysis`, `Individual`, `SedimentCoreDepth`, `Pottery`, `Sample`, `SamplingStratigraphicUnit`, `SedimentCore`, and `StratigraphicUnit`; their filters target resource-specific code views or user email.

### Baseline HTTP observations

The new `api/tests/Functional/Api/Resource/Filter/FilterContractBaselineTest.php` captures stable test-fixture result IDs and edge behavior. Requests use the existing URLs and received `200` responses.

| Request | Observed result |
|---|---|
| `/api/data/analyses?year=2025` | Exact match, IDs `1,2,3,4,5,6,7,8,9,11,13,17,18,23,24,25,26,28,29,30,32,33,34,36,38,39,41,43,44,45,46,47,49,50,52,53,54,56`. |
| `/api/data/analyses?year[gte]=2025` | IDs `1,2,3,4,5,6,7,8,9,11,13,17,18,23,24,25,26,28,29,30,32,33,34,36,38,39,41,43,44,45,46,47,49,50,52,53,54,56,58,59,60` (41 total). ID `57` is not present; do not infer this set from exact-search IDs. |
| `/api/data/analyses?year[between]=2024..2025` | IDs `1,2,3,4,5,6,7,8,9,10,11,12,13,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39,40,41,42,43,44,45,46,47,48,49,50,51,52,53,54,55,56,57`. |
| `/api/data/analyses?year[gte]=not-a-number` | Returns the same IDs as the unfiltered collection (status `200`); malformed input is ignored, not rejected. |
| `/api/data/zoo/bones?analyses.analysis.year[gte]=invalid` | Returns IDs `63,87`, not the unfiltered collection. The legacy range filter adds nested inner joins before discarding the invalid numeric value; the joins still restrict the result. |
| `?year=2025&year[gte]=2026` versus `?year[gte]=2026&year=2025` | The first yields IDs `58,59,60`; reversed key order yields the exact `year=2025` result. PHP query parsing makes simultaneous scalar/bracket forms order-sensitive. |
| `/api/data/analyses?type=/api/vocabulary/analysis/types/101` and repeated `type[]` IRIs | Scalar IRI returns IDs `24,31,32,33,34,35,36,37,38`; adding type IRI `103` as a second array value returns IDs `24,31,32,33,34,35,36,37,38,56,57,58`. |
| `/api/data/analyses?exists[laboratory]=false` | Status `200`, 39 results; the `laboratory` property is not in this response's serialization groups, so the baseline assertion uses the result count rather than reading that field. |
| `/api/data/zoo/bones?endsPreserved[and]=1` / `[any]=1` | Both return IDs `61,62,63,64,67,71,72,73,74,75,76,77,78,79,80,81,82,83,84,85,88,89,90,93,95,96,102`; `[any]` also accepts `/api/vocabulary/zoo/bone_end_preserved/1` as an IRI. |
| `/api/data/zoo/bones?endsPreserved=1` | Returns only IDs `67,75,81,82,90,95`. The scalar form intersects the bitmap default-AND predicate with the direct exact association filter; it is not equivalent to explicit `[and]`. |
| `/api/vocabulary/zoo/bones?teeth=false`, `0`, `no`, or `off` | Each returns the unfiltered collection. |
| `/api/data/media_objects?public=false` | With the admin token, returns a non-empty set whose serialized `public` values are all `false`. |

### Native range-filter pilot outcome

The explicit `StratigraphicUnit` pilot now composes API Platform's native `ExactFilter` and `ComparisonFilter` for keys that accept both scalar exact values and comparison maps. In particular, `?year=2025` is exact matching, while `?year[gte]=2025` and `?year[between]=2024..2025` use native comparisons. The native `[ne]` operator is accepted; OpenAPI now includes `chronologyLower[ne]`, `chronologyUpper[ne]`, `number[ne]`, `year[ne]`, and `mediaObjects.mediaObject.uploadDate[ne]` on the four visible collection operations. Hidden matched operations and media-size filtering use native comparison filters without adding their hidden parameters to OpenAPI.

Symfony parameter constraints reject malformed numeric scalars, arrays, and range operands with HTTP `422` before Doctrine filtering; the API does not silently ignore these invalid numeric values. `FilterContractBaselineTest` covers this on `year` and nested media size, as well as native `ne`, arrays, exact matching and valid ranges. The wrappers `NumericRangeParameterFilter` and `LegacyRangeParameterFilter` are no longer present or referenced.

Verification for the pilot: the filter suite passes with 135 tests and 1,477 assertions (one existing skip), the StratigraphicUnit GeoServer suite passes with 8 tests and 48 assertions, and `FilterContractBaselineTest` passes with 17 tests and 157 assertions.

The post-pilot `python3 docs/dev/generate-api-filter-baseline.py --check` compared all 615 operations with no missing or added operations and no schema differences. It reported five newly documented `[ne]` parameter names on each of the four visible StratigraphicUnit collection operations: `/api/data/stratigraphic_units`, `/api/data/archaeological_sites/{parentId}/stratigraphic_units`, `/api/features/stratigraphic_units`, and `/api/features/export/stratigraphic_units`. The remaining comparison differences are 12 descriptions, 268 `explode` values (264 scalar and 4 array parameters), 12 `allowReserved` values, 12 examples, and 8 `allowEmptyValue` values; these are existing pilot documentation/serialization differences, not range-schema regressions. The comparison command exits `1` because it compares against the unmodified baseline inventory.

#### Accent-sensitive legacy behavior and requested target

For `mediaObjects.mediaObject.description`, controlled test fixtures contain `Baseline café marker` and `Baseline cafe marker` on separate public media objects. Each request returns status `200` and is case-insensitive, but the current result is accent-sensitive:

| Collection | `cafe marker` IDs | `café marker` IDs | Requested accent-insensitive-only IDs for either input |
|---|---|---|---|
| `/api/data/stratigraphic_units` (shared media attribute) | `3,25` | `1,23` | `1,3,23,25` |
| `/api/data/analyses` (direct resource filter) | `2,3` | `1` | `1,2,3` |

On the shared stratigraphic-unit route the baseline SQL combines ordinary `LOWER(description) LIKE ...` **and** `LOWER(unaccent_immutable(description)) LIKE ...`; the first predicate prevents accent-insensitive matches. The direct analysis configuration uses ordinary `ipartial` without the unaccented predicate. The user explicitly requested accent-insensitive-only behavior for this query path without changing the URL. The pilot test now asserts the requested stratigraphic-unit result; the direct `Analysis` test still asserts its legacy behavior pending migration. The table above remains the historical baseline.

The generated OpenAPI GET parameters confirm that `/api/data/analyses` publishes `order[year]`, `year`, `year[]`, all five `year[...]` range keys, `exists[...]`, `granted`, and `search`. `/api/data/media_objects` publishes `public`, `exists[description]`, exact/partial properties and range keys for `size` and `uploadDate`. Existing Hydra assertions are also present in `AnalysisSubresourceFiltersTest`, `MediaObjectSubresourceFiltersTest`, and `StratigraphicUnitSubresourceFiltersTest`.

### Query-plan snapshot and decision

[`api-filter-migration-query-plans.md`](api-filter-migration-query-plans.md) records real profiler-captured ORM count SQL and representative PostgreSQL plans for the year and shared media-description requests, including joins, parameters and public-media conditions. They are single test-fixture executions, not a performance benchmark. The older simplified snapshots below are retained for context only.

On the current development database, `EXPLAIN (ANALYZE, BUFFERS)` for the simple underlying year predicates produced sequential scans over 60 rows:

| Predicate | Rows returned | Planning time | Execution time |
|---|---:|---:|---:|
| `SELECT id FROM analyses WHERE year = 2025` | 38 | 0.678 ms | 0.058 ms |
| `SELECT id FROM analyses WHERE year >= 2025` | 41 | 0.647 ms | 0.048 ms |

These are warm, single-run, simplified predicate plans, not a statistically valid benchmark or a complete ORM query plan; they establish only that the current small table uses a sequential scan. Query parameter names are parsed before SQL generation, so renaming `order` to `sort` or moving a property to a new key does not itself improve database performance. No URL break is justified by this baseline. Prefer native API Platform 5 parameter filters only when result sets, values, documentation and SQL behavior match; otherwise retain a small parameter-aware custom adapter. Any proposed contract change needs repeated representative measurements, client-impact notes, old/new URL examples and approval first.

### Client comparison results

Both requested comparison commands completed with exit code `0` and fetched OpenAPI from the running stack at `http://nginx:80/api/docs.jsonopenapi`. Their long per-path listings are summarized here rather than copied into the baseline.

| Command | Result | Interpretation |
|---|---|---|
| `docker compose run --rm node pnpm compare:query-params` | Checked 78 paths from `FILTERS_PATHS_MAP`; 78 paths had at least one API-only query name, and zero had a client-only name. | The script derives client keys by invoking each configured `addToQueryObject` once with a placeholder, then compares query parameter names from that path's OpenAPI GET operation. It excludes `page`, `itemsPerPage`, `search`, `granted`, and every `order...` key. Thus “API-only” means the client’s static filter map does not model every documented API filter; it does not mean all 78 client queries are broken. For `/api/data/analyses`, examples include API-only `createdBy.email`, `status`, `type`, `type.code`, and nested media-object type/date/uploader fields. The script prints `Found issues` for these differences but still exits zero. |
| `docker compose run --rm node pnpm compare:sortable-headers` | 16 resource paths had API-only `order[...]` keys; zero client headers marked sortable lacked an API `OrderFilter`. | The script compares `defaultHeaders` where `sortable !== false` with OpenAPI `order[P]` keys. These are additional sorting options exposed by the API but not represented as client sortable headers; every client-marked sortable field has API support. The command exits zero because its failure condition is a client header with no matching API sort. |

These are structural name comparisons, not evidence that every API parameter should appear in the client or that filter values/results are behaviorally equivalent. Keep them as a baseline for deciding which API parameters the Nuxt application actually consumes; do not make all API-only parameters into client controls automatically. The scripts do not archive the long per-path output, so rerun them when comparing the migrated OpenAPI contract.

### Client surfaces to preserve

The Nuxt shared filter definitions in `client/app/utils/consts/configs/filters/definitions.ts` build bracketed range and existence keys. `client/app/utils/requests.ts` builds the existing `order[...]` sort syntax. Since this baseline recommends no breaking URL changes, no client query changes are part of the baseline-capture step.