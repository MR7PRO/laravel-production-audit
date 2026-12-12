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

## Course method

The supplied Professional Vibe Coding notes informed four decisions. Lecture 006 covers reusable skills, 012 limits unrelated changes, 015 informs repeatable measurement and 017 emphasizes root causes. Evidence collection preceded application changes, and the same regression cases ran again afterward.
