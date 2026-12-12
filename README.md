# Chirper · Laravel production readiness audit

**Ayham Ayman Ismail Al-Hour** · Student ID **120221684** · Web Development 3 · 12 December 2026

> ألف تحية إلك دكتور، معك أيهم من وسط النصيرات. أكتر إشي لفت انتباهي إنّه مع ٢٠٠٠ منشور، عدد الاستعلامات ضلّ اثنين قبل التعديل وبعده. اللي فرّق كان عدد المنشورات اللي بتنعرض بأول صفحة. وفي تقرير الأداء حطّيت كمان شو صار لما كان عندنا ٢٠ منشور بس.

**Local assessment passed. Production release is on hold.** All [51 tests passed with 243 assertions](docs/evidence/submission/phpunit.txt). The 25 original tests are joined by 12 paired regression cases, 8 pagination checks and 6 message boundary cases. The remaining dependency advisories and Laravel 10 support status require a separate upgrade before deployment.

[Personal review and supervision](docs/STUDENT_REVIEW.md) · [Review five verified findings](docs/IMPROVEMENTS.md#five-findings-to-verify) · [Browse the audit history](https://github.com/MR7PRO/laravel-production-audit/commits/main/) · [Run locally](#local-setup)

## Project selection

[Marcus Rangel’s Chirper](https://github.com/marcusvbrangel/chirper/tree/6f6819add5d2aeb07f40950db5fba4e6be34e2c5) is an existing [MIT-licensed](LICENSE) Laravel 10 application. It has working Blade views, authentication, an author policy, multiple controllers, User and Chirp models, Eloquent relationships and create, read, update and delete operations. The [imported baseline](https://github.com/MR7PRO/laravel-production-audit/tree/fde02a2359d3085f927e9a8c05cb990857e52a28) excludes the upstream GitHub Actions workflow to avoid automatically running it in a different repository.

The project has two Eloquent models. [User::chirps()](app/Models/User.php#L47) and [Chirp::user()](app/Models/Chirp.php#L17) traverse the same one-to-many relationship in opposite directions. The [Chirp](app/Http/Controllers/ChirpController.php) and [Profile](app/Http/Controllers/ProfileController.php) controllers share the signed-in account with nine [authentication controllers](app/Http/Controllers/Auth). This small scope made it possible to test the complete author and reader workflows. The results concern this application and the measured SQLite fixtures.

Codex assisted with the five skills, code review, tests, fixes and documentation. The audit used isolated local databases and synthetic accounts. No public application was deployed or load-tested.

## Deliverables

| Assignment task | Where to review it |
|---|---|
| 1 · Project Selection & Setup | [Local setup](#local-setup), [browser results](docs/evidence/after/browser.txt) and [screenshot](docs/evidence/after/feed.png) |
| 2 · AI Agent & Skills Setup | [Five installed skills](.claude/skills) and [sources, script review and instructions](docs/SKILLS.md#script-review-and-verification) |
| 3 · Project Auditing | [Security](docs/SECURITY_REPORT.md) · [Performance](docs/PERFORMANCE_REPORT.md) · [Database](docs/DATABASE_REPORT.md) · [Code review](docs/CODE_REVIEW_REPORT.md) · [Testing](docs/TESTING_REPORT.md) |
| 4 · Validation & Critical Thinking | [Student conclusions and evidence](docs/STUDENT_REVIEW.md#my-assessment-of-five-findings) · [Priority, causes, impact and five testable findings](docs/IMPROVEMENTS.md#five-findings-to-verify) · [False positives](docs/SECURITY_REPORT.md#false-positives-and-limitations) |
| 5 · Fixing & Optimization | [Improvements](docs/IMPROVEMENTS.md) · [Pagination decision](docs/IMPROVEMENTS.md#pagination-decision) · [Before](docs/evidence/before) · [After](docs/evidence/after) |

## Reviewing the evidence

- [Why three scanner outputs stayed identical](docs/SKILLS.md#interpreting-identical-results) links both runs to the SQL, source rules and test results.
- [Code review and change scope](docs/CODE_REVIEW_REPORT.md#scope-of-the-changes) maps pagination and each local tool to its audit purpose.
- [Commit sequence](docs/IMPROVEMENTS.md#git-history) separates the read-only audit, failing tests, fixes and verification. A ZIP contains a snapshot. Use [GitHub history](https://github.com/MR7PRO/laravel-production-audit/commits/main/) or run `git log --stat --reverse` in a clone for the complete history.

## Results

| Metric | Before | After |
|---|---:|---:|
| Same 12 post tests passing | 5 | 12 |
| Median first-page kernel time | 43.735 ms | 19.751 ms |
| Median added peak PHP memory | 4,971,056 bytes | 2,811,120 bytes |
| Posts rendered on page one out of 500 | 500 | 20 with navigation |
| SQL queries for the feed | 2 | 2 |
| Composer advisories including development packages | 106 | 42 |
| Affected npm packages | 19 | 6 |

The table summarizes the original [500-post benchmark](docs/PERFORMANCE_REPORT.md#measurement-method). A [second comparison across four pages](docs/PERFORMANCE_REPORT.md#seven-scenarios-across-four-pages) recorded 154 responses. The first page took 84.14% less time at 2,000 posts and 3.492 ms more at 20 posts. The [paired test log](docs/evidence/paired-tests.txt) shows which seven tests changed from fail to pass and which five kept passing. The [pagination checks](docs/TESTING_REPORT.md#complete-pagination-checks) also caught five deliberately introduced faults in a disposable copy.

## Local setup

Tested with PHP 8.2.32, Composer 2, Node.js 24 and npm 11. Enable PDO SQLite, SQLite3, mbstring, XML, DOM, OpenSSL and the usual Laravel extensions. Use a fresh checkout. The first two PHP commands create a new environment file and select a local SQLite file.

```bash
git clone https://github.com/MR7PRO/laravel-production-audit.git
cd laravel-production-audit
php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
php -r "file_put_contents('.env', str_replace(['DB_CONNECTION=mysql', 'DB_DATABASE=laravel'], ['DB_CONNECTION=sqlite', 'DB_DATABASE='.realpath('database/database.sqlite')], file_get_contents('.env')));"
composer install --no-interaction --prefer-dist
php artisan key:generate
php artisan migrate
npm ci --ignore-scripts --no-audit --no-fund
npm run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

1. Open [local registration](http://127.0.0.1:8000/register) with a synthetic account. The example uses log mail.
2. Open the latest verification link in `storage/logs/laravel.log` on the same machine. Keep the link, environment file and logs private.
3. Select **Chirps**, create a message, then edit and delete it through the author menu. There are no shared credentials.
4. For focused checks, run `php artisan test --filter=ChirpTest`, `php artisan test --filter=FeedPaginationTest` and `php artisan test --filter=ChirpBoundaryTest`. If the local configuration was cached, run `php artisan config:clear` before testing.

![Local Chromium session with a synthetic Arabic message](docs/evidence/after/feed.png)
