# Code review and architecture

The review followed a request from routing through authorization, validation, Eloquent and Blade. The Laravel Boost checklist was applied to the project’s installed Laravel 10.43.0 APIs.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| C1 · Duplicate message validation | `app/Http/Controllers/ChirpController.php:35–37,68–70` | Medium | Put both operations through ChirpRequest and persist validated fields only. |
| C2 · Empty controller actions without routes | `app/Http/Controllers/ChirpController.php:25,48`, `routes/web.php:43–47` | Low | Remove the unused create and show stubs. Preserve all five registered operations. |
| C3 · Empty policy methods promise a Boolean return value | `app/Policies/ChirpPolicy.php:14,22,30,55,63` | Medium | Remove the unreferenced stubs after checking callers. Keep update and delete decisions explicit. |
| S2 · The template and policy use different ownership rules | `resources/views/chirps/index.blade.php:57`, `app/Policies/ChirpPolicy.php:40,49` | Medium | Delegate the author menu and server checks to the same policy. |

## Design decisions

**Single responsibility.** The [routes](../routes/web.php#L43) require an authenticated, verified account. The [request](../app/Http/Requests/ChirpRequest.php#L9) authorizes an update before validating its contents. Creating a new message assigns the author from the authenticated relationship. Both actions accept the same nonempty string of at most 255 characters.

**One ownership rule.** The [severity review](SECURITY_REPORT.md#validation-and-impact) distinguishes the missing action checks (S1) from the unused, incorrect policy (S2). The [policy](../app/Policies/ChirpPolicy.php) compares the author relationship to the user. Deletion delegates to the same decision. The [controller](../app/Http/Controllers/ChirpController.php) checks the editor and deletion permissions, then coordinates persistence and rendering. The [view](../resources/views/chirps/index.blade.php#L57) shows the menu to the author. If permissions diverge later, the two actions will need separate menu checks.

**Scope and SOLID.** Separating validation and ownership from HTTP coordination addresses the single-responsibility principle. Laravel’s existing Form Request and policy interfaces provide the extension points. There was no second persistence implementation or workflow to justify a repository or service layer. The original MVC structure and resource routes remain intact.

## Verification

All five routes remain registered. [Pint](evidence/final/pint.txt) passed on eight changed application, migration and test files after adding pagination coverage. The [first review](evidence/before/review.md) records observations before editing. The [second review](evidence/after/review.md) maps the changed lines to the relevant rules. This scope did not include a full PHPStan analysis.
