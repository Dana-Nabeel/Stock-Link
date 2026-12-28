# Threat model — story 15: View an Incoming Order's Details (one page, 20 minutes, before implementation)

What we protect: what a store buys and at what price, the note it wrote, and the supplier's session, which can confirm
and reject orders.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A visitor, or someone using an ended session, opens an order | Session required on the route; every request re-reads the account (spec 4.1 "Sessions") | ac_15_7; NFR-3 matrix |
| Tampering | Opening an order changes it, for example by expiring it | The route is a read query with no write; expiry belongs to the job and to decisions (Story 7) | ac_15_8 |
| Repudiation | Not relevant: the route only reads, and nothing is decided here | Decisions are recorded by Story 7 | — |
| Information disclosure | A supplier guesses ids to read competitors' orders and prices; the answer tells an existing order from a missing one; the store owner's email, phone or user id is returned; the note carries a script that runs in the supplier's session (stored XSS) | Query scoped by the session's supplier; one `NotFound` answer for every other id; only the fields of AC 15.1; React shows the note as text; the Content-Security-Policy allows no inline script; the note is never logged | ac_15_1; ac_15_5; ac_15_9 (as `e2e_15_script_in_note_is_shown_as_text`); sec_15_response_has_no_store_contact_data; sec_15_logs_contain_no_note |
| Denial of service | Scripted reads of many orders; an order with very many lines | 60 requests a minute per user; at most 200 lines per cart, so per order; lines read in one query | sec_15_rate_limit_returns_429; sec_15_lines_are_read_in_one_query |
| Elevation of privilege | A store owner or an administrator uses the supplier's route | `role:supplier` on the route | ac_15_6; NFR-3 matrix |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
