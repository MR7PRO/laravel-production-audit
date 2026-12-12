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

## Seven scenarios across four pages

**The largest benefit appears on long feeds.** With 2,000 posts in storage, the median first-page response fell from 111.049 to 17.617 ms, a reduction of **84.14%**. Added peak memory fell **77.93%**. With 20 posts, both versions rendered the same number of messages, and the revised page took **3.492 ms longer** in this run.

| Page | Posts stored | Before (ms) | After (ms) | Change (ms) | Added peak MB, before → after | Queries in both |
|---|---:|---:|---:|---:|---:|---:|
| Feed | 0 | 16.003 | 16.747 | +0.744 | 2.455 → 2.462 | 1 |
| Feed | 20 | 16.581 | 20.073 | +3.492 | 2.714 → 2.824 | 2 |
| Feed | 500 | 41.005 | 19.036 | -21.969 | 4.967 → 2.811 | 2 |
| Feed | 2,000 | 111.049 | 17.617 | -93.432 | 12.735 → 2.811 | 2 |
| Author editor | 500 | 14.535 | 16.409 | +1.874 | 2.438 → 2.702 | 1 |
| Dashboard | 500 | 13.655 | 13.988 | +0.333 | 2.299 → 2.301 | 0 |
| Profile | 500 | 17.047 | 16.676 | -0.371 | 2.443 → 2.446 | 0 |

The table reports medians. A positive time change means the page took longer. MB uses 1,000,000 bytes. [All 154 measurements and file hashes](evidence/page-comparison.json) are available for review.

### Interpretation

- **Feed size.** The original page rendered every post. The revised page rendered 0, 20, 20 and 20 respectively, and the test checked the exact message IDs and order. At 2,000 posts, HTML fell from 2,415,065 to 35,564 bytes. The two SQL statements for a populated feed did not change in number.
- **Small feeds and editing.** The empty feed took 0.744 ms longer. The 20-post page and the owner’s editor took 3.492 and 1.874 ms longer. The revised paths now enforce permissions, and the feed uses a paginator. The comparison does not isolate the cost of each change. Keep the authorization checks in place.
- **Other screens.** The dashboard and profile medians changed by less than 0.4 ms. Their timing ranges overlap across runs. Neither page issued a query inside the timed window because the test authenticated the user beforehand. Real requests may include session and authentication queries.
- **Repeatability.** The 500-post follow-up improved by 53.58%, close to the original 54.84%. These are separate runs. The follow-up fixes the author names, alternates execution order and uses the two revisions’ own dependency locks. Both estimates describe the first page only.

### How to reproduce the comparison

The [runner](../tools/compare_pages.py) invokes the same [local probe](../tools/scenario.php) in both prepared checkouts. The baseline is [1acc588](https://github.com/MR7PRO/laravel-production-audit/tree/1acc58824f22bdcdd5f0ee7cea7f613e3a04f7a2), which adds tests to the original application. The revised application matches [5844bc5](https://github.com/MR7PRO/laravel-production-audit/tree/5844bc52203041fc5dae1574018d3eb25403eee4). Each case uses a fresh in-memory SQLite database, 25 synthetic authors, an authenticated account and one local GET request per process. The probe checks HTTP 200 and page-specific content. No traffic leaves the local HTTP kernel.

Each version receives one warm-up per scenario, excluded from the totals. The runner alternates which version goes first in 11 measured pairs per scenario. All 154 responses passed the checks. These requests ran sequentially. They do not measure production concurrency or network latency.

From the root of a fully installed [current checkout](../README.md#local-setup), prepare the baseline in a new sibling directory. Both versions require their own dependencies and built assets. Keep all output local.

```bash
git worktree add --detach ../chirper-before 1acc588
cd ../chirper-before
php -r "copy('.env.example', '.env');"
composer install --no-interaction --prefer-dist
php artisan key:generate
npm ci --ignore-scripts --no-audit --no-fund
npm run build
cd ../laravel-production-audit
python tools/compare_pages.py ../chirper-before storage/app/page-comparison.json
python tools/verify_findings.py ../chirper-before
```

The comparison script requires a new output filename on each run. The test replay uses the in-memory database and array mail driver. It stops if the test sources differ, a test is skipped, the original failures change or any revised test fails.

## Caching and resource consumption

The static configuration audit returned zero findings in local mode [before](evidence/before/laravel-performance.json) and [after](evidence/after/laravel-performance.json). It missed the unbounded feed. Measurement and code review exposed the cost.

A shared page cache could mix user-specific controls and session state. Pagination addresses the immediate cost without caching personalized HTML. Before release, measure configuration and view caches, OPcache and PHP-FPM behavior in a representative environment. The local sample cannot predict concurrent throughput.
