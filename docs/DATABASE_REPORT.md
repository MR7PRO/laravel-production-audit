# Database and Eloquent audit

A user has many posts through `User::chirps()`. Each post belongs to one user through `Chirp::user()`. The foreign key `chirps.user_id` cascades deletes. The changes preserve ownership and message storage.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| D1 · SQLite builds a temporary sort for the feed | `database/migrations/2024_02_12_182246_create_chirps_table.php:14–19` | Medium | Add a reversible migration for an index matching the feed order. |
| D2 · Tied timestamps give no guaranteed order | `app/Http/Controllers/ChirpController.php:18` | Medium | Sort by creation time descending, then ID descending. Check page boundaries with tied timestamps. |
| P2 · All author columns are hydrated | `app/Http/Controllers/ChirpController.php:18` | Medium | Keep eager loading and select the author ID and name only. |

## Query evidence

| Check | Before | After |
|---|---|---|
| SQLite query plan | SCAN chirps, then USE TEMP B-TREE FOR ORDER BY | SCAN chirps USING INDEX chirps_feed_order |
| Feed query | No limit or tie-breaker | Two sort keys, 21 rows requested to show 20 and detect a next page |
| Author columns loaded | 8 | 2 |
| SQL statements for the first page | 2 | 2 |

**N+1 was ruled out for this request.** Both the [original](evidence/before/queries.json) and [final](evidence/after/queries.json) logs show one feed query and one batched author query. The detector found no pattern at a threshold of three repetitions in either [run one](evidence/before/eloquent-n-plus-one.json) or [run two](evidence/after/eloquent-n-plus-one.json).

The plan in the [first sample](evidence/before/feed.json) needed temporary storage for ordering. The [final plan](evidence/after/feed.json) uses the index. It still reads index entries. The migration was applied, rolled back one step and reapplied locally. The [new index](../database/migrations/2026_12_12_175353_add_feed_order_index_to_chirps_table.php) adds storage and write cost. Recheck the plan if the target engine changes.

The original feed had no pages and no defined order for tied timestamps. Its [first ordering failure](evidence/before/regression.txt#L53) shows why a tie-breaker matters when introducing pagination. It does not establish that the original interface duplicated posts across pages.

The [paired test](../tests/Feature/ChirpTest.php#L116) freezes time and checks selected records at the 20/21 boundary. The [additional suite](../tests/Feature/FeedPaginationTest.php) follows the actual next links, matches every returned ID and rendered message to the fixture, and checks that the combined pages contain exactly the original IDs once each. It also verifies that a later timestamp wins over a higher ID. The secondary key gives a predictable order for a fixed dataset. Concurrent inserts can still shift offset-based pages. Cursor pagination is worth evaluating if users regularly browse deep into a changing feed.

The [replayed SQL](evidence/submission/replay.txt) explains why the query log grew slightly. The revised SQL spells out the selected author columns, secondary sort key, limit and offset. The log stores query text, bindings and timing. It contains no result rows. Its byte length cannot measure the amount of data the database returned.

## P2 controlled comparison

Could selecting fewer author fields explain the two-query result? Codex tested this on a disposable copy of [93b3e5a](https://github.com/MR7PRO/laravel-production-audit/tree/93b3e5a9d8721502a429141155db057aefba4434). Each request rendered the same 20 messages from 20 distinct authors with HTTP 200. The feed order, page size and view stayed fixed.

| Author loading strategy | Feed queries | Author queries | Repeated patterns at threshold 3 |
|---|---:|---:|---:|
| Submitted, eager load ID and name | 1 | 1 | 0 |
| Eager load all columns | 1 | 1 | 0 |
| Deliberately omit eager loading | 1 | 20 | 1 |
| Restore submitted code | 1 | 1 | 0 |

**Eager loading kept the author lookup to one query.** Selecting two fields changed the columns returned. The 21-query case was a deliberate control in a temporary copy. The [original feed](evidence/before/queries.json) already used a single batched lookup.

The [query detector](../.claude/skills/eloquent-n-plus-one/scripts/find_n_plus_one.py) flagged the 20 individual lookups at threshold 3. At threshold 21 it reported zero patterns on the very same log. The threshold counts repetitions of one SQL pattern. Only 20 of the 21 statements shared a pattern. This is why the assessment also checks the SQL directly.

### Reproduce the comparison

1. In a disposable [local setup](../README.md#local-setup), insert `file_put_contents('queries.json', json_encode(DB::getQueryLog(), JSON_THROW_ON_ERROR));` immediately before `DB::disableQueryLog();` in [the scenario runner](../tools/scenario.php).
2. In [the feed query](../app/Http/Controllers/ChirpController.php#L15), use each starting expression in the [execution log](evidence/post-review/author-queries.txt) in turn. Keep the rest of the query unchanged.
3. For each variant, run `php tools/scenario.php feed 20 after` and then `python3 .claude/skills/eloquent-n-plus-one/scripts/find_n_plus_one.py queries.json --threshold 3 --json`. The deliberate lazy-loading case returns exit code 1. Repeat the detector on that log with `--threshold 21` before restoring the submitted expression.
