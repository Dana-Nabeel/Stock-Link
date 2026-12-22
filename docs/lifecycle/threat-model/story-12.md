# Threat model — story 12: Manage Product Categories (one page, 20 minutes, before implementation)

What we protect: the shared category list used by every supplier and store.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A supplier, a cross-site request or a framed page creates or renames categories | Admin role; CSRF token; `frame-ancestors 'none'` | ac_12_6; sec_12_without_csrf_returns_419 |
| Tampering | Near-duplicate names; two concurrent creates of the same normalised name hitting the unique index; a script inside a name | Normalised unique keys; unique-violation mapped to `CategoryNameTaken`; names at most 80 characters, rendered as text | ac_12_2, ac_12_5; sec_12_concurrent_create_returns_name_taken; e2e_12_script_in_name_rendered_as_text |
| Repudiation | Administrator denies renaming or deactivating a category | Audit entry for create, rename and deactivate with old and new names | sec_12_category_changes_write_audit_entries |
| Information disclosure | Category data is visible to every logged-in user by design | Out of scope: categories hold no personal data | Out of scope: no sensitive data |
| Denial of service | Thousands of categories make product forms slow | At most 500 categories (`CategoryLimitReached`); list cached and cleared on change | sec_12_501st_category_returns_limit_reached |
| Elevation of privilege | Supplier deactivates a category used by competitors | Admin role middleware on category write routes | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
