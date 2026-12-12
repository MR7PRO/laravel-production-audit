# Code review and architecture

The review followed a request from routing through authorization, validation, Eloquent and Blade. The Laravel Boost checklist was applied to the project’s installed Laravel 10.43.0 APIs.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| C1 · Duplicate message validation | `app/Http/Controllers/ChirpController.php:35–37,68–70` | Medium | Put both operations through ChirpRequest and persist validated fields only. |
| C2 · Empty controller actions without routes | `app/Http/Controllers/ChirpController.php:25,48`, `routes/web.php:43–47` | Low | Remove the unused create and show stubs. Preserve all five registered operations. |
| C3 · Empty policy methods promise a Boolean return value | `app/Policies/ChirpPolicy.php:14,22,30,55,63` | Medium | Remove the unreferenced stubs after checking callers. Keep update and delete decisions explicit. |
| S2 · The template and policy use different ownership rules | `resources/views/chirps/index.blade.php:57`, `app/Policies/ChirpPolicy.php:40,49` | Medium | Delegate the author menu and server checks to the same policy. |

## Tracing decisions to the original code

The table above uses line numbers in the [imported revision](https://github.com/MR7PRO/laravel-production-audit/tree/fde02a2359d3085f927e9a8c05cb990857e52a28). The relative links below point to the submitted implementation.

| Decision | Reason and evidence | Regression check |
|---|---|---|
| C1 · Keep one validation rule | The original [create](https://github.com/MR7PRO/laravel-production-audit/blob/fde02a2359d3085f927e9a8c05cb990857e52a28/app/Http/Controllers/ChirpController.php#L35-L39) and [update](https://github.com/MR7PRO/laravel-production-audit/blob/fde02a2359d3085f927e9a8c05cb990857e52a28/app/Http/Controllers/ChirpController.php#L68-L72) limits agreed. Editing one copy later could make a valid post impossible to edit. Both actions now take [ChirpRequest](../app/Http/Requests/ChirpRequest.php#L16). | [Six boundary cases](../tests/Feature/ChirpBoundaryTest.php) exercise both methods and verify the saved state. |
| C2 · Remove two empty actions | The [resource registration](../routes/web.php#L43) explicitly lists five actions. The inline form submits to store. Neither create nor show had a URL. | The [two route inventories](evidence/submission/replay.txt) match, including the same routes tree ID. |
| C3 · Keep only implemented policy decisions | The [old policy](https://github.com/MR7PRO/laravel-production-audit/blob/fde02a2359d3085f927e9a8c05cb990857e52a28/app/Policies/ChirpPolicy.php#L14-L66) declared five empty Boolean methods. A future call could fail to return a Boolean. No current user-facing failure was reproduced for those stubs. | [Direct policy checks](../tests/Feature/ChirpTest.php#L35) cover the two retained decisions for both users. |
| S2 · Check behavior at two levels | The author workflow passed even though the direct policy check failed. The old controller skipped the decision. Checking the policy alone would overstate the observed impact. | Verify both the [author workflow](../tests/Feature/ChirpTest.php#L67) and [three reader outcomes](../tests/Feature/ChirpTest.php#L46). |

## Design decisions

**Single responsibility.** The [routes](../routes/web.php#L43) require an authenticated, verified account. The [request](../app/Http/Requests/ChirpRequest.php#L9) authorizes an update before validating its contents. Creating a new message assigns the author from the authenticated relationship. Both actions accept the same nonempty string of at most 255 characters.

**One ownership rule.** The [severity review](SECURITY_REPORT.md#validation-and-impact) distinguishes the missing action checks (S1) from the unused, incorrect policy (S2). The [policy](../app/Policies/ChirpPolicy.php) compares the author relationship to the user. Deletion delegates to the same decision. The [controller](../app/Http/Controllers/ChirpController.php) checks the editor and deletion permissions, then coordinates persistence and rendering. The [view](../resources/views/chirps/index.blade.php#L57) shows the menu to the author. If permissions diverge later, the two actions will need separate menu checks.

**Scope and SOLID.** Separating validation and ownership from HTTP coordination addresses the single-responsibility principle. Laravel’s existing Form Request and policy interfaces provide the extension points. There was no second persistence implementation or workflow to justify a repository or service layer. The original MVC structure and resource routes remain intact.

## Scope of the changes

The [read-only review](evidence/before/review.md) identified unbounded reads before the [pagination change](https://github.com/MR7PRO/laravel-production-audit/commit/34a7c43c2ffa17074b6a35e04e3ff5238f381312). A plain limit would make older posts unreachable. The [controller](../app/Http/Controllers/ChirpController.php#L15) now returns a bounded page and the [view](../resources/views/chirps/index.blade.php#L116) links to older records through the same index route. [Page traversal tests](../tests/Feature/FeedPaginationTest.php) check order and completeness on a fixed dataset. Concurrent inserts remain a limitation of offset pagination.

The seven files under [tools](../tools) run from the command line. No application route, controller or template invokes them.

| Files | Audit purpose |
|---|---|
| [measure.py](../tools/measure.py) and [measure.php](../tools/measure.php) | Collect the 500-post benchmark, SQL and query plan for P1, P2 and D1. |
| [compare_pages.py](../tools/compare_pages.py) and [scenario.php](../tools/scenario.php) | Repeat the comparison at other feed sizes and check three other screens. |
| [review.py](../tools/review.py) | Run the four script-based checks and save their JSON for assessment. |
| [verify_findings.py](../tools/verify_findings.py) | Compare identical test code and the expected failure set across two checkouts. |
| [advisories.py](../tools/advisories.py) | Summarize the two dependency audit formats for S4. |

## Verification

All five routes remain registered. [Pint](evidence/submission/pint.txt) passed on all nine changed PHP files in the application, migrations and tests. The [first review](evidence/before/review.md) records observations before editing. The [second review](evidence/after/review.md) maps the changed lines to the relevant rules. This scope did not include a full PHPStan analysis.
