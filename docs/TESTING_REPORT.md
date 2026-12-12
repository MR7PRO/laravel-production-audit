# Testing and quality assurance

**All [51 tests passed with 243 assertions](evidence/submission/phpunit.txt).** The default PHPUnit suite includes all six message boundary cases. PHPUnit used an in-memory SQLite database. The browser used a separate SQLite file.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| T1 · The original suite did not exercise the five post routes | `routes/web.php:43–47`, `tests/Feature/` | High | Add feature tests for the post lifecycle, authorization, input boundaries, errors and query behavior. |
| T2 · Tests could inherit the application database | `phpunit.xml:24–25` | High | Force SQLite in memory, clear the database URL for tests and reject cached configuration at startup. |

## Test results

| Stage | Tests | Passed | Failed | Assertions reached | Evidence |
|---|---:|---:|---:|---:|---|
| Original suite | 25 | 25 | 0 | 59 | [Log](evidence/before/phpunit.txt) |
| New tests against the original app | 12 | 5 | 7 | 48 | [Failures](evidence/before/regression.txt) |
| Identical tests after fixes | 12 | 12 | 0 | 62 | [Log](evidence/after/regression.txt) |
| Earlier full suite following dependency updates | 37 | 37 | 0 | 121 | [Log](evidence/after/phpunit.txt) |
| Additional pagination cases in isolation | 8 | 8 | 0 | 98 | [Named results](evidence/final/pagination.txt) |
| After pagination coverage | 45 | 45 | 0 | 219 | [Log](evidence/final/phpunit.txt) |
| Submission including message boundaries | 51 | 51 | 0 | 243 | [Named results](evidence/submission/phpunit.txt) |

A failing test stops at its first failed assertion. This explains why the initial run reached fewer assertions. The feature test file is identical at the [first failing revision](https://github.com/MR7PRO/laravel-production-audit/blob/1acc58824f22bdcdd5f0ee7cea7f613e3a04f7a2/tests/Feature/ChirpTest.php) and in the final application. Local paths were removed from the archived output. Long rendered HTML was omitted from the ordering failure.

## Paired verification

The [replay log](evidence/paired-tests.txt) lists the before and after verdict for each of the 12 cases. Seven failing tests represent five root causes because S1 covers three separate actions. The remaining five stayed green in both versions. These 12 cases are included in both full-suite totals. The original paired test file remains unchanged.

The [replay script](../tools/verify_findings.py) checks that both copies of ChirpTest.php are byte-for-byte identical, then compares the case names and outcomes in the two PHPUnit JUnit reports. It rejects errors, skipped cases or changes to the expected failure set. Follow the [two-checkout instructions](PERFORMANCE_REPORT.md#how-to-reproduce-the-comparison) to reproduce it. The expanded benchmark separately verified 154 local responses across four pages.

## Cases covered

| Test location | Behavior checked |
|---|---|
| [Guest and verification checks](../tests/Feature/ChirpTest.php#L20) | Guests reach login, unverified users reach verification and neither creates a record. |
| [Policy and reader actions](../tests/Feature/ChirpTest.php#L35) | The author is allowed. A different user receives 403 for editing, updating and deleting. The record stays intact. |
| [Owner lifecycle](../tests/Feature/ChirpTest.php#L67) | An author can post 255 Arabic characters, read, edit and delete. The session sets ownership and Blade escapes text. |
| [Invalid and missing data](../tests/Feature/ChirpTest.php#L95) | Blank text, 256 characters and arrays fail on both write paths. A deleted record returns 404. |
| [Feed behavior](../tests/Feature/ChirpTest.php#L116) | Tied timestamps, stable page boundaries, two queries and the author projection are checked. |

The testing skill reported no test smells [before](evidence/before/laravel-testing.json) or [after](evidence/after/laravel-testing.json). Comparing registered routes to the test suite revealed the coverage gap. The pass rate does not measure line coverage.

## Message validation replay

Following [Ayham’s independent check](STUDENT_REVIEW.md#my-independent-check-of-message-validation), Codex tested both write paths against [9832931](https://github.com/MR7PRO/laravel-production-audit/tree/98329311706ffbd38f4e3da1a1411477f3e4bbbf). Each case used an authenticated author and a fresh in-memory SQLite fixture. The checks went through Laravel’s HTTP layer without a browser. Both routes use [the same validation rules](../app/Http/Requests/ChirpRequest.php#L16).

| Submitted message | Create, starting with no rows | Update, starting with one row |
|---|---|---|
| Empty string | Field error, zero rows | Field error, original text preserved |
| 255 Arabic letters | Accepted, one exact match | Accepted, same row contains the exact replacement |
| 256 Arabic letters | Field error, zero rows | Field error, original text preserved |

The accepted case matters because a handler that rejected every submission would also preserve the database in all four invalid cases. The [original regression test](../tests/Feature/ChirpTest.php#L95) covers whitespace, long input and arrays. This replay adds a literal empty string and checks the saved value immediately after each request, including an edit at the exact limit.

The [six cases](../tests/Feature/ChirpBoundaryTest.php) now run with `php artisan test`. The earlier 12-case comparison remains unchanged. To repeat only the boundary cases, run the following from the project root.

```sh
vendor/bin/phpunit --testdox tests/Feature/ChirpBoundaryTest.php
```

PHP 8.2.32 and PHPUnit 10.5.67 produced the following results.

```text
 ✔ Message boundary with data set "create empty"
 ✔ Message boundary with data set "create 255"
 ✔ Message boundary with data set "create 256"
 ✔ Message boundary with data set "update empty"
 ✔ Message boundary with data set "update 255"
 ✔ Message boundary with data set "update 256"

OK (6 tests, 24 assertions)
```

## Complete pagination checks

The [additional test class](../tests/Feature/FeedPaginationTest.php) uses three authors and fixed timestamps. Seven cases cover 0, 1, 19, 20, 21, 40 and 41 posts. Each follows the paginator’s next link, compares the complete ordered IDs and rendered messages on every page, checks disjointness against all prior pages and verifies that navigation stops at the correct page. The combined sequence must match every saved ID exactly once. An eighth case gives the older post the larger ID to check that creation time still wins.

**Would these tests catch a real error?** In a disposable local copy, Codex applied one fault at a time, cleared compiled views and reran only these eight cases. The [control log](evidence/final/pagination-controls.txt) records the results.

| Temporary change | Failing cases out of 8 |
|---|---:|
| Unchanged control | 0 |
| Skip the tenth rendered post | 5 |
| Print the tenth message twice | 5 |
| Reverse the secondary ID order | 5 |
| Remove the creation-time sort | 1 |
| Reduce page size to 19 | 4 |
| Restored control | 0 |

All five changes caused assertion failures with zero execution errors. These experiments validate the sensitivity of the tests. They are excluded from the count of original application defects. The submitted application contains none of the temporary edits. Run `php artisan test --filter=FeedPaginationTest` to repeat the normal control.

## Browser check

Playwright drove Chromium on loopback with external requests blocked. A synthetic user registered and followed a signed verification link from local log mail. The user posted an Arabic message, edited it, deleted it through the author menu, signed out and logged in again.

[Browser results](evidence/after/browser.txt) · [Vite build](evidence/after/build.txt) · [Local setup](../README.md#local-setup)

![Local Chromium session showing the author menu for a synthetic Arabic post](evidence/after/feed.png)

Run `php artisan test --filter=ChirpTest` for the focused tests and `php artisan test` for the full suite. External mail delivery, production databases and concurrent load were outside this test.
