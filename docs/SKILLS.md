# AI agent and skills setup

Codex ran in a cloud workspace. The five pre-existing skills are stored under [`.claude/skills`](../.claude/skills) with their instructions, references and MIT notices. The agent applied the instructions directly. Four skills include Python scripts. The Laravel Boost skill provides rule files for a code review.

| Skill Category | Installed skill | How it was applied | Evidence |
|---|---|---|---|
| Security Audit | [laravel-security-review](../.claude/skills/laravel-security-review/SKILL.md) | Review local routes, policies, forms, validation and dependency advisories. | [Before](evidence/before/laravel-security-review.json) · [After](evidence/after/laravel-security-review.json) |
| Performance Audit | [laravel-performance](../.claude/skills/laravel-performance/SKILL.md) | Review configuration and caching. Measure time, memory and HTML for a local feed request. | [Before](evidence/before/laravel-performance.json) · [After](evidence/after/laravel-performance.json) |
| Database Optimization | [eloquent-n-plus-one](../.claude/skills/eloquent-n-plus-one/SKILL.md) | Inspect a single request’s query log and compare SQLite query plans. | [Before](evidence/before/eloquent-n-plus-one.json) · [After](evidence/after/eloquent-n-plus-one.json) |
| Code Review & Architecture | [laravel-best-practices](../.claude/skills/laravel-best-practices/SKILL.md) | Compare Laravel 10 code with the applicable rules. Review the diff a second time. | [Before](evidence/before/review.md) · [After](evidence/after/review.md) |
| Testing & Quality Assurance | [laravel-testing](../.claude/skills/laravel-testing/SKILL.md) | Inspect test patterns, compare coverage to routes, then run PHPUnit. | [Before](evidence/before/laravel-testing.json) · [After](evidence/after/laravel-testing.json) |

## Source revisions and review

- [Saizul Amin’s laravel-php-skills](https://github.com/saizul/laravel-php-skills/tree/7424ec98c3c51f1035b7117a32dcd4aef012fa72/skills) supplied the four scripted skills. Their original directories are preserved with a copy of the source license. The agent inspected imports, file access and entry points before running them. The scripts read local files or a synthetic query log and emit results to standard output.
- [Laravel Boost](https://github.com/laravel/boost/tree/1caa4f209ed16a0d0cee120813db9f9af078c522/.ai/laravel/skill/laravel-best-practices) supplied the code review checklist. The original SKILL.md is retained. Blade rule templates were converted to Markdown so the index works without Boost. Command placeholders were rendered as text. Rules requiring newer framework features were excluded from the recommendations.
- The audit used synthetic data, an isolated SQLite database and local requests. Dependencies and advisory metadata were retrieved from their registries. No remote application was targeted. The [initial audit revision](https://github.com/MR7PRO/laravel-production-audit/tree/c1f81007d5ae339ace1debb7762590f4ca7d3ad6) preserves the application and tests from the import unchanged.

## Script review and verification

Codex inspected the scripts before the original run. The [student statement](STUDENT_REVIEW.md#student-statement) records the subsequent personal review of the completed project, including the skills and scripts. The table below identifies what each script reads and which conclusion still requires judgment.

| Script or checklist | Input and behavior | Limit checked against the application |
|---|---|---|
| [Security reader](../.claude/skills/laravel-security-review/scripts/laravel_security_scan.py#L440) | Reads local text files and checks common PHP and Blade patterns. | A controller signature alone cannot establish ownership. Compare the Form Request and both account outcomes. |
| [Performance reader](../.claude/skills/laravel-performance/scripts/perf_audit.py#L203) | Inspects local settings and project code. | A clean configuration result missed the unbounded feed. The benchmark measured its cost. |
| [Query reader](../.claude/skills/eloquent-n-plus-one/scripts/find_n_plus_one.py#L246) | Groups similar queries in the supplied local log. | A low query count says little about the number of rows or fields loaded. Compare the SQL and HTML sizes. |
| [Test reader](../.claude/skills/laravel-testing/scripts/find_test_smells.py#L131) | Opens PHP tests and searches for selected test smells. | The same clean result was possible with or without post tests. Compare the registered routes to named tests and run the suite. |
| [Laravel Boost checklist](../.claude/skills/laravel-best-practices/SKILL.md) | Guides a rule-by-rule review of the diff. It has no executable scanner. | [The review notes](evidence/after/review.md) record the rules applied. The added tests check exact sorting and page contents. |

The five instruction files and four Python scripts matched the pinned upstream copies byte for byte during the final review. [SHA-256 manifest](evidence/final/skills.sha256) covers these nine files. On a Linux checkout, run `sha256sum -c docs/evidence/final/skills.sha256` from the root to check the copies. This confirms file identity. It does not replace reviewing the code.

The four scripts use read-mode file access for their inputs. The project runner writes their JSON reports to a separate directory. The final rerun reproduced the archived scanner findings after adding the eight pagination cases. Security still returned eleven signals, assessed in [the security report](SECURITY_REPORT.md#false-positives-and-limitations). The other three scripts found no matching patterns. The [deliberate fault checks](TESTING_REPORT.md#complete-pagination-checks) provide separate evidence that the new tests detect missing and duplicated messages.

## Interpreting identical results

Codex repeated the three checks below on separate local exports of [the initial audit](https://github.com/MR7PRO/laravel-production-audit/tree/c1f81007d5ae339ace1debb7762590f4ca7d3ad6) and [the integrated suite](https://github.com/MR7PRO/laravel-production-audit/tree/1ce64c7fed0a1d1c45b91071f771dac30f4ffbd6). The [execution record](evidence/submission/replay.txt) includes the Git tree IDs, route names, fresh SQL, exit codes, JSON results and PHPUnit totals. Both runs used the same five skills. Each detector reproduced its archived JSON on both revisions.

| Check | Why the output repeated | Independent check |
|---|---|---|
| Performance | The [collection rules](../.claude/skills/laravel-performance/scripts/perf_audit.py#L364) look for `::all()` and [specific methods after get](../.claude/skills/laravel-performance/scripts/perf_audit.py#L375). The original feed ended with `->latest()->get()`. Both runs used local settings with `production: false`. | Rendering [500 posts](PERFORMANCE_REPORT.md#before-vs-after-optimization) exposed unbounded work. The same fixture now renders 20 on the first page. Production configuration still requires separate verification. |
| Testing | The [script](../.claude/skills/laravel-testing/scripts/find_test_smells.py#L131) reads existing tests for selected patterns. It has no inventory of the five post routes to compare against missing tests. | Both revisions passed their own suites, 25 tests then 51. [Running the same 12 cases](evidence/paired-tests.txt) exposed seven failures on the original code. |
| N+1 | Both requests fetched posts once and authors once. Neither SQL shape repeated three times. | [Removing eager loading in a temporary copy](DATABASE_REPORT.md#p2-controlled-comparison) produced 20 repeated lookups. The real change narrowed the author columns and bounded the page. |

For the other two reviews, compare the [16 and 11 security signals](SECURITY_REPORT.md#false-positives-and-limitations) with the [initial](evidence/before/review.md) and [follow-up](evidence/after/review.md) Laravel Boost decisions. The security totals include unconfirmed signals. The rule checklist has no numeric score.

## Repeat the checks

Follow [local setup](../README.md#local-setup) first. Use Python 3.10 or newer with PHP 8.2. Write new results to a separate directory to preserve the original evidence.

```bash
python tools/measure.py storage/app/recheck
python tools/review.py storage/app/recheck
php artisan test
composer audit --locked
npm audit
```

The [review runner](../tools/review.py) accepts scanner status 0 or 1 and saves the JSON for review. Status 1 indicates findings above the configured threshold. Other codes stop the run. Repeat the fifth review by comparing the application diff with the [rule checklist](evidence/after/review.md). Advisory totals can change as registries update.

For the baseline, use a separate local checkout of `c1f8100` with its own lockfiles and the same setup. Explicitly configure log mail and SQLite. For the initial failures use a separate checkout of `1acc588` and run `php artisan test --filter=ChirpTest`. Keep both checkouts local.

## Audit workflow

The initial review recorded observations without changing application code. Each proposed fix had to address a documented finding. The [paired test results](evidence/paired-tests.txt) show how the same cases behaved before and after the fixes. The [performance comparison](PERFORMANCE_REPORT.md#seven-scenarios-across-four-pages) records both gains and regressions across four pages.
