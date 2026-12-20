# Movie listing review — PLAN

**Status:** Approved by the project owner. **Source:** [SPEC](SPEC.md), [TRD](../../docs/trd.md), and [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md).

Use an invokable Laravel controller for `GET /api/movies`. Validate the query parameter as a scalar `yes` or `no`; map `no` to the empty string stored in the CSV. Use Query Builder on the existing imported `movies` table, order by id, and preserve all current fields. The existing middleware handles database recovery. Do not add another importer or an Eloquent model. Follow the project PHP readability guidelines.

Extend HTTP integration tests for the full list and both filters, supplied and alternative CSVs, empty matches, invalid input, exact source values, ordering, and recovery. Check filtered responses through real HTTP in CI. Update README and record observed verification results. Review the current diff independently before a pull request.

| Option | Benefit | Tradeoff and decision |
| --- | --- | --- |
| Query Builder and full list | Simple, preserves contract, avoids model hydration | Memory grows with response size; use now. |
| Winner index | May accelerate large filtered reads | Costs memory and rebuild time per worker; defer without measurements. |
| Pagination | Bounds response size | Changes client contract; defer. |
| Streaming response | May lower response memory | Complicates JSON and failures; defer. |
| Eloquent model | Useful for future movie relationships | Extra per-row work with no current benefit; defer. |

No numeric performance target or measured gain is claimed. The source CSV currently has 206 rows, 42 winners and 164 non-winners; alternative datasets may differ.
