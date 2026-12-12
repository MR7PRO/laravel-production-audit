# Improvements and release decision

**Ready for local assessment. Production release remains on hold.** The application now passes the ownership, verification and feed tests. A supported framework version and another dependency review are still required before deployment.

![Before and after measurements for the same local feed fixture](evidence/comparison.svg)

The local fixture contained 500 posts by 25 authors. First-page response time and added peak PHP memory are medians of 11 runs. Only 20 posts are displayed on the first page after optimization. The authorization count covers the three reader actions tested. [Measurement method](PERFORMANCE_REPORT.md#measurement-method)

## Five findings to verify

The [paired test log](evidence/paired-tests.txt) maps each issue ID to the same tests before and after the fixes. The [final 12-test run](evidence/after/regression.txt) recorded 62 assertions. The [application diff](https://github.com/MR7PRO/laravel-production-audit/compare/1acc58824f22bdcdd5f0ee7cea7f613e3a04f7a2...34a7c43c2ffa17074b6a35e04e3ff5238f381312) isolates the corresponding fixes.

| Priority | Issue and root cause | Before and impact | Fix and verification |
|---|---|---|---|
| 1 · High | S1 · Ownership was checked in the menu but not consistently on the server. | [Three checks failed](evidence/before/regression.txt#L26). A reader received 200 or 302 instead of 403. | [Editor, update and delete checks](../tests/Feature/ChirpTest.php#L46) now require 403 and verify that the text and record survive. |
| 1 · Medium | S2 · The policy compared a user relationship with a post. | The [policy denied the owner](evidence/before/regression.txt#L20), but the original route did not consult it. S2 had to be fixed with S1 to preserve owner access. | The [policy](../app/Policies/ChirpPolicy.php#L10) compares the user. [The test](../tests/Feature/ChirpTest.php#L35) checks both users and both abilities. |
| 1 · High | S3 · The user model did not implement the email verification contract. | [An unverified account received 200](evidence/before/regression.txt#L12) on a protected page. | [Verification checks](../tests/Feature/ChirpTest.php#L27) now require a redirect and zero new posts. The [browser run](evidence/after/browser.txt) confirms access after verification. |
| 2 · Medium | D2 · Creation time alone left ties unresolved. | [The order assertion failed](evidence/before/regression.txt#L53). The original feed had no tie-breaker. Adding pages without one would leave the boundary ambiguous. | Add the ID as a secondary sort key. [The added checks](TESTING_REPORT.md#complete-pagination-checks) compare every ID and message across all pages. |
| 2 · Medium | P2 · Eager loading fetched every author column. | [Eight columns were loaded](evidence/before/regression.txt#L61), including fields unused by the template. This concerns hydration, not disclosure in HTML. | Select ID and name only. [The projection test](../tests/Feature/ChirpTest.php#L130) checks the fields and two-query budget. |

Priority 1 groups the access checks that had to change together. The [severity analysis](SECURITY_REPORT.md#validation-and-impact) explains why S2 was downgraded after comparing the direct policy decision with the working owner route.

## Student review

[Ayham Ayman Ismail Al-Hour’s personal review](STUDENT_REVIEW.md) records his supervision of the assignment and his conclusions on S1, S2, S3, D2 and P2. Each conclusion links to the original observation and the corresponding check. Codex executed the local tests and prepared the performance analysis below.

## Other changes

| Priority | Finding | Outcome |
|---|---|---|
| Release blocker | S4 · Outdated dependencies | Composer advisories declined from 106 to 42 and npm affected packages from 19 to 6. The remaining entries need review. |
| High | T1 and T2 · Coverage and database isolation | The original suite passed even with the five issues above. The 12 paired tests and 8 additional pagination cases use an isolated in-memory database. |
| High | P1 · Unbounded feed | Pagination reduced the number of rendered posts from 500 to 20. Median kernel time fell from 43.735 to 19.751 ms. |
| Medium | D1 · Sorting used temporary storage | A reversible index migration removed the temporary sort in the [SQLite plan](evidence/after/feed.json). |
| Medium to low | C1–C3 · Repeated validation and unused stubs | Both write paths share the same validation rules. The registered routes stayed the same. |
| Low locally | S5 · Debug default | Debugging is off in the example configuration. Registration uses local log mail. |

## Pagination decision

**Keep a fixed page size of 20 for the feed.** Consider a reader opening the newest messages on a connection with limited bandwidth. At 2,000 stored posts, the initial HTML response fell from 2,415,065 to 35,564 bytes. The server produced the page in 17.617 ms instead of 111.049 ms. These are local kernel timings and uncompressed HTML lengths. Actual transfer time on a mobile network was not measured.

At 20 posts the reader still gets the entire list. The revised implementation took an extra 3.492 ms in this sample. The comparison also includes authorization and dependency changes, so the additional cost cannot be attributed entirely to the paginator. A special small-feed branch would introduce another path to test without demonstrating an end-user benefit.

This decision assumes readers usually want recent messages. A reader who needs all 2,000 would need 100 pages. If full-history browsing becomes common, measure that workflow separately before changing the design. See the [full comparison](PERFORMANCE_REPORT.md#seven-scenarios-across-four-pages).

## Cross-checks

The [expanded measurement](PERFORMANCE_REPORT.md#seven-scenarios-across-four-pages) tested seven scenarios over four screens. The 2,000-post feed was 84.14% faster on the first page, while the 20-post feed took 3.492 ms longer. This supports a benefit for large feeds and rules out a claim of universal speedup. The [replay](TESTING_REPORT.md#paired-verification) confirms the five findings using identical test code on two checkouts.

## Decisions grounded in evidence

- **Rejected N+1 diagnosis.** The feed already loaded authors together. [Before](evidence/before/queries.json) and [after](evidence/after/queries.json) each contain two queries. The time improvement came with smaller pages and a different query plan.
- **Reviewed scanner output.** The measurement harness adds EXPLAIN to a framework-generated query in memory. The [security assessment](SECURITY_REPORT.md#false-positives-and-limitations) accounts for the remaining signals.
- **Kept the scope focused.** A full dependency resolution attempt could not find a compatible set under the current framework constraints and security policy. Compatible updates were installed and tested. The major upgrade remains a separate release task.

## Git history

| Stage | Revision |
|---|---|
| Original app snapshot | [fde02a2](https://github.com/MR7PRO/laravel-production-audit/tree/fde02a2359d3085f927e9a8c05cb990857e52a28) |
| Skills and measurement tools | [51d1452](https://github.com/MR7PRO/laravel-production-audit/commit/51d1452e16a3f2c022b8342c272ee3708c7c5997) |
| Read-only audit | [c1f8100](https://github.com/MR7PRO/laravel-production-audit/commit/c1f81007d5ae339ace1debb7762590f4ca7d3ad6) |
| Failing tests on the original application | [1acc588](https://github.com/MR7PRO/laravel-production-audit/commit/1acc58824f22bdcdd5f0ee7cea7f613e3a04f7a2) |
| Ownership and email verification | [41a5905](https://github.com/MR7PRO/laravel-production-audit/commit/41a5905cb0eca626a2862eae43ea075b21ce78da) |
| Shared validation | [e586811](https://github.com/MR7PRO/laravel-production-audit/commit/e5868115f4a9c37c83f1d1ad035244372993c840) |
| Feed ordering, pagination and index | [34a7c43](https://github.com/MR7PRO/laravel-production-audit/commit/34a7c43c2ffa17074b6a35e04e3ff5238f381312) |
| Compatible package updates | [b9f2d8a](https://github.com/MR7PRO/laravel-production-audit/commit/b9f2d8a0bb0e26a8d805122e31f0150e6625e824) |
| Browser and initial post-fix checks | [89ad5c0](https://github.com/MR7PRO/laravel-production-audit/commit/89ad5c0c91c2d4514120b1204657dffd1d33c977) |
| Paired tests and broader timings | [5a59a30](https://github.com/MR7PRO/laravel-production-audit/commit/5a59a30ae8bc24b0474bc869cf9f5bf70e4e032b) |
| Full pagination checks and controls | [d487cf8](https://github.com/MR7PRO/laravel-production-audit/commit/d487cf86591d9ef7ec289578136776c04bdd2f1d) |
| Student review and supervision | [efc2d17](https://github.com/MR7PRO/laravel-production-audit/commit/efc2d176c337053327d073b46b50aa6abcf27de3) |
| Post-review verification | [93b3e5a](https://github.com/MR7PRO/laravel-production-audit/commit/93b3e5a9d8721502a429141155db057aefba4434) |
| Author query controls | [9832931](https://github.com/MR7PRO/laravel-production-audit/commit/98329311706ffbd38f4e3da1a1411477f3e4bbbf) |
| Independent validation account and six boundary cases | [1c146fd](https://github.com/MR7PRO/laravel-production-audit/commit/1c146fdd824da8f75ccbd3ca0f53d2f97e4e17b9) |
| Integration into the default test suite | [1ce64c7](https://github.com/MR7PRO/laravel-production-audit/commit/1ce64c7fed0a1d1c45b91071f771dac30f4ffbd6) |

## Check the audit boundary

The [initial review](evidence/before/review.md) records the unbounded feed, repeated validation and other findings before fixes. The [scope review](CODE_REVIEW_REPORT.md#scope-of-the-changes) explains the role of the pagination links and the measurement scripts. The [repeat run](evidence/submission/replay.txt) records the same five routes, the three unchanged scanner results and the integrated 51-test suite.

From a Git clone, the first command below should exit successfully with no changes. The second prints the chronological history, including the later verification and documentation commits.

```sh
git diff --exit-code fde02a2 c1f8100 -- app routes resources database tests
git log --stat --reverse
```
