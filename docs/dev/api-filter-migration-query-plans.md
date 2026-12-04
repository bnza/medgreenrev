### Doctrine query-plan baseline

These are actual Doctrine ORM **pagination count queries**, captured from anonymous HTTP requests with the Symfony test profiler on commit `292d462a`. `EXPLAIN (ANALYZE, BUFFERS)` was executed through Doctrine DBAL with the captured SQL and values in `app_test`, after the controlled-description tests rolled back. These single executions on a small fixture database are not a benchmark and do not capture the additional ID-selection or hydration queries. Times and plan choices vary. They are a comparison point, not evidence that the planned change improves performance.

For a manual rerun, prefix either SQL statement below with `EXPLAIN (ANALYZE, BUFFERS)` and pass it to `docker compose exec -T php bin/console dbal:run-sql --force-fetch -e test`. `--force-fetch` is necessary to display `EXPLAIN` results. The SQL is the captured statement with positional parameter values substituted as literals; use `dbal:run-sql`, not the removed `doctrine:query:sql` command.

#### Analysis year range

Request: `GET /api/data/analyses?year[gte]=2025`. Captured parameter: `2025`.

```sql
SELECT count(DISTINCT a0_.id) AS sclr_0 FROM analyses a0_
INNER JOIN vocabulary.analysis_types a1_ ON a0_.analysis_type_id = a1_.id
LEFT JOIN auth.users u2_ ON a0_.created_by_id = u2_.id
WHERE a0_.year >= 2025
```

Plan summary: aggregate over a sort and nested loop; sequential scan of `analyses` returned 41 rows and removed 19; memoized index-only lookups on `vocabulary.analysis_types`. Shared buffers hit: 36. Planning: 0.227 ms; execution: 0.100 ms.

#### Shared media-description search

Request: `GET /api/data/stratigraphic_units?mediaObjects.mediaObject.description=cafe`. Captured parameters, in order: `cafe`, `%cafe%`.

```sql
SELECT count(DISTINCT s0_.id) AS sclr_0 FROM sus s0_
INNER JOIN media_object_stratigraphic_units m1_ ON s0_.id = m1_.item_id
INNER JOIN media_objects m2_ ON m1_.media_object_id = m2_.id AND (m2_.public = true)
INNER JOIN archaeological_sites a3_ ON s0_.site_id = a3_.id
INNER JOIN media_objects m4_ ON m1_.media_object_id = m4_.id AND (m4_.public = true)
WHERE (s0_.id IN (
    SELECT s5_.id FROM sus s5_
    INNER JOIN media_object_stratigraphic_units m6_ ON s5_.id = m6_.item_id
    INNER JOIN media_objects m7_ ON m6_.media_object_id = m7_.id AND (m7_.public = true)
    WHERE LOWER(m7_.description) LIKE LOWER('%' || 'cafe' || '%')
      AND LOWER(unaccent_immutable(m7_.description)) LIKE LOWER(unaccent_immutable('%cafe%'))
)) AND m4_.public = true
```

Plan summary: aggregate over a merge join, sorting and nested/hash joins; the subquery sequentially scanned `media_objects`, applied `public` and both description predicates, and removed 33 rows with no matches on the unmodified fixture. The outer security joins were retained. Shared buffers hit: 18. Planning: 1.119 ms; execution: 0.211 ms.

The duplicate description predicates are the measured **legacy** behavior, not the desired target. The requested migration should retain the URL but use only the accent-insensitive predicate; verify the result set, public-media security, generated SQL, and comparable plans after migration.