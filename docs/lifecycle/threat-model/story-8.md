# Threat model — story 8: Track Order History and Timeline (one page, 20 minutes, before implementation)

What we protect: each store's order history, totals and timelines.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A visitor or another user reads order history | Logged-in session required; `store_id` from the session | sec_8_visitor_gets_401 |
| Tampering | Read-only story: there is no write endpoint here | Out of scope: no write endpoint; order lines and status changes are protected by triggers (ADR-0002) | Out of scope: covered by sec_7_status_change_update_and_delete_rejected |
| Repudiation | Read-only story: no action to deny | Out of scope: no state change | Out of scope: covered by Story 6 and 7 audit records |
| Information disclosure | Reading another store's order by guessing ids (IDOR); the timeline exposing the supplier user's or administrator's email or user id | Every query scoped by the session store; others answer `NotFound`; timeline entries name only the actor's role and business name | ac_8_1, ac_8_3; sec_8_timeline_fields_are_exact |
| Information disclosure | A remark an administrator stored with a cancellation reaches the store | Only the text of a `supplier_reason` is returned; every other reason is a code the screen translates | sec_8_administrator_is_named_by_role_only |
| Tampering | A rejection reason typed by the supplier runs as HTML in the store's browser | React renders it as text; `react/no-danger` is an error | e2e_8_rejection_reason_is_shown_as_text |
| Denial of service | Very long histories loaded at once | History paginated by 50 with `total`; indexes on store and created time | sec_8_history_page_has_50 |
| Elevation of privilege | A supplier reads stores' histories through the store endpoints | Store-owner role required on history routes | sec_8_only_a_store_reads_the_history |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
