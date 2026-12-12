# Performance audit

**The median time to produce the first feed page fell by 54.84%.** A visitor now receives the newest 20 posts and navigation links. Reading all 500 posts requires additional requests.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| P1 · Work per request grows with all stored posts | `app/Http/Controllers/ChirpController.php:18`, `resources/views/chirps/index.blade.php:29` | High | Use simple pagination and render 20 posts per page. |
| P2 · Author records include unused fields | `app/Http/Controllers/ChirpController.php:18`, `resources/views/chirps/index.blade.php:45,57` | Medium | Eager-load only the author ID and name. Verify the projection in a feature test. |

## Before vs. after optimization

| Median of 11 runs | Original | App fixes before PHP package updates | Final |
|---|---:|---:|---:|
| Kernel response time (ms) | 43.735 | 19.422 | 19.751 |
| Added peak PHP memory (bytes) | 4,971,056 | 2,811,952 | 2,811,120 |
| HTML size (bytes) | 613,915 | 35,623 | 35,627 |
| Posts rendered | 500 | 20 | 20 |
| SQL queries | 2 | 2 | 2 |

[Original samples](evidence/before/feed.json) · [Intermediate samples](evidence/controlled/feed.json) · [Final samples](evidence/after/feed.json)

Added peak memory fell by **43.45%** and HTML size by **94.20%**. Reducing the number of hydrated models and rendered rows changed the work per request. The experiment cannot attribute the full gain to any one change, such as the index. The number of SQL statements stayed at two.

## Measurement method

1. The [runner](../tools/measure.py) discarded one warm-up request for compiled Blade views, then started a separate PHP process for each sample. The environment used PHP 8.2.32 and SQLite 3.46.1.
2. The [fixture](../tools/measure.php) created 25 synthetic authors and 500 posts. Messages, timestamps and author distribution were fixed. Generated names can change the response size slightly.
3. Timing started after application setup and authentication and ended when the HTTP kernel returned the response. Peak memory is the increase above the pre-request PHP allocation. Database setup, asset downloads, browser rendering and network latency are excluded.
4. The harness checked HTTP 200 and the newest message. It ran EXPLAIN outside the timing window. Each sample was a single local request.

## Caching and resource consumption

The static configuration audit returned zero findings in local mode [before](evidence/before/laravel-performance.json) and [after](evidence/after/laravel-performance.json). It missed the unbounded feed. Measurement and code review exposed the cost.

A shared page cache could mix user-specific controls and session state. Pagination addresses the immediate cost without caching personalized HTML. Before release, measure configuration and view caches, OPcache and PHP-FPM behavior in a representative environment. The local sample cannot predict concurrent throughput.
