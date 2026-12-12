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

The [boundary test](../tests/Feature/ChirpTest.php#L116) freezes time and checks 21 records across two pages. The secondary key gives a predictable order for a fixed dataset. Concurrent inserts can still shift offset-based pages. Cursor pagination is worth evaluating if users regularly browse deep into a changing feed.
