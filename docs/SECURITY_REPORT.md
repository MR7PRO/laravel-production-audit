# Security audit

**Release decision: hold.** The local tests now enforce authorship and email verification. The dependency review still identifies release blockers.

## Findings

Locations refer to the [original application](https://github.com/MR7PRO/laravel-production-audit/tree/fde02a2359d3085f927e9a8c05cb990857e52a28). Severity reflects the impact on this application. The automated scanner uses a separate scale.

**How the ratings were assigned.** High means a demonstrated failure of a required access boundary or an unresolved release risk. Medium covers a defect whose impact depends on another change or a narrower code path. Low covers development defaults without observed production exposure. Remediation priority also considers which fixes must ship together.

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| S1 · Missing ownership checks on edit, update and delete | `app/Http/Controllers/ChirpController.php:56,66,81` | High | Apply the author policy on the server for all three operations. Use the same rule to display the menu. |
| S2 · The policy rejects the rightful author when called | `app/Policies/ChirpPolicy.php:40,49` | Medium | Compare the author relationship with the current user. Reuse the decision for deletion. |
| S3 · The verified route accepts an unverified account | `app/Models/User.php:5,12`, `routes/web.php:47` | High | Implement the email verification contract and verify the signed-link flow. |
| S4 · Dependency advisories remain open | `composer.json:8–22`, `package.json:7–17` and both lockfiles | High | Apply compatible updates now. Upgrade the framework and build dependencies before release. |
| S5 · The example environment enables debug output | `.env.example:4` | Low locally | Default to disabled debug output. Check the deployment environment independently. |

## Validation and impact

- **S1.** The template hid the controls from readers, but the controller did not enforce the same rule. The [first run](evidence/before/regression.txt) returned 200 or 302 where the tests expected 403. The [same tests](../tests/Feature/ChirpTest.php#L46) now check rejection, unchanged text and continued existence of the record. The original redirects alone do not establish what was persisted.
- **S2.** The relationship expected a user and received a post. The initial review rated S2 high. Two baseline results narrow the impact. The direct [policy assertion failed](evidence/before/regression.txt#L20), yet the [author’s full workflow passed](evidence/paired-tests.txt#L11). The [original controller](https://github.com/MR7PRO/laravel-production-audit/blob/fde02a2359d3085f927e9a8c05cb990857e52a28/app/Http/Controllers/ChirpController.php#L56-L85) did not enforce this decision. S2 was therefore a latent correctness defect, rated medium. It had to be fixed alongside S1 because enabling the old policy would lock the rightful author out. The [policy test](../tests/Feature/ChirpTest.php#L35) checks both decisions for two users. The [CRUD test](../tests/Feature/ChirpTest.php#L67) exercises the owner’s full workflow.
- **S3.** The verified-only feed admitted an unverified account, directly contradicting the route contract. This justifies high severity for that boundary. Laravel checks the verification contract on the model. The middleware was present while the contract was missing. An unverified user now reaches the verification notice. A local browser followed a signed link and reached the dashboard. Previously unverified accounts must verify their email to reach either protected page.
- **S4.** High is a release-priority assessment for the unsupported stack. Individual package advisories have their own severities. Composer advisories including development packages fell from **106 across 17 packages to 42 across 3**. The remaining entries concern Laravel Framework (38), Carbon (3) and Pint (1). npm reported **19 affected packages before and 6 after**, with one high and five moderate entries remaining. These counts use different units. Neither count establishes how many issues are reachable in the application. See the [before](evidence/before/dependencies.json) and [after](evidence/after/dependencies.json) inventories.
- **S5.** The example now disables debugging. Local registration uses log mail. The generated log contains private verification links and must stay out of Git. A deployed instance needs a proper mail transport.

## Other controls

| Area | Evidence | Conclusion and limits |
|---|---|---|
| SQL injection | [Controller](../app/Http/Controllers/ChirpController.php#L12) and [recorded SQL](evidence/after/queries.json) | Eloquent constructs the feed query. The application fixes the selected columns and sort order. Message text does not build SQL expressions in this path. |
| XSS | [Feed](../resources/views/chirps/index.blade.php#L105), [editor](../resources/views/chirps/edit.blade.php#L9) | Blade escapes message text. A feature test checked that ordinary HTML formatting appears as text. |
| CSRF | [Web middleware](../app/Http/Kernel.php#L37), [exceptions](../app/Http/Middleware/VerifyCsrfToken.php) and the three forms | Forms include CSRF tokens and the routes have no exemption. The browser accepted valid forms. The PHPUnit checks alone do not establish rejection of missing tokens. |
| Mass assignment | [Model](../app/Models/Chirp.php#L13) and [request](../app/Http/Requests/ChirpRequest.php#L16) | Only the message is accepted. The authenticated relationship assigns the author even when the request includes an extra owner field. |

## False positives and limitations

The static review returned [16 signals before](evidence/before/laravel-security-review.json) and [11 after](evidence/after/laravel-security-review.json). Four controller flags and one debug flag disappeared. Creating a post needs no existing record ownership check. The scanner also skips certain Form Request signatures, so behavioral tests carry more weight than the count.

| Remaining signals | Assessment |
|---|---|
| One SQL signal at `tools/measure.php:59` | False positive in this harness. The prefix adds EXPLAIN to Eloquent’s own query in an isolated, in-memory fixture. It receives no remote input. |
| Seven Auth and two Profile signals | These actions use route middleware, account-specific framework flows or the signed-in user. The absence of an inline policy call does not establish an ownership defect. |
| One output signal at `resources/views/components/text-input.blade.php:3` | The component merges a Laravel attribute bag. It does not print the post body. No message-rendering defect was established by this signal. |

**Before deployment**, move to a [supported Laravel release](https://laravel.com/docs/10.x/releases#support-policy), update build dependencies, repeat both dependency audits, configure real mail delivery and review log access. No public host was tested.
