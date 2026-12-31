# Threat model — story 16: Log Out (one page, 20 minutes, before implementation)

What we protect: the account of a person who has left a shared computer, and the data that stays in that browser.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | The session cookie from before is used again; a slow request that ends after the log out brings the session back | The session row is deleted on the server and the id is replaced; a finished request only updates a row that still exists | ac_16_1, ac_16_2, ac_16_14 |
| Tampering | A cross-site page logs the user out | CSRF token | ac_16_6 |
| Repudiation | A user denies logging out | Accepted: logging out changes no business data, so it is not recorded (spec, Story 16) | — |
| Information disclosure | The next person presses Back; another tab still shows the account; the account kept in the page's memory is shown to the next account; an open live connection still delivers; the page says "logged out" when it is not | The page is emptied and loaded again; every tab of the browser leaves at once; a page the browser kept is loaded again; the kept account is forgotten at log in; live connections are closed; only 204 and 401 count as logged out | ac_16_7, ac_16_10, ac_16_11, ac_16_13; e2e_16_other_tabs_leave_at_once; e2e_16_next_account_after_an_ended_session |
| Denial of service | Flooding the route; a live server that is down blocks the log out | 60 requests a minute per user; the session ends before the live server is called, and its failure is only logged | ac_16_8; sec_16_the_route_allows_60_requests_a_minute |
| Elevation of privilege | Logging another user or browser out by naming it | The route takes no id: the session comes from the request's own cookie | ac_16_3; sec_16_a_named_user_is_ignored |

Closing live connections works per user (Reverb knows no session), so the account's other browsers lose theirs for a few seconds, connect again and read what they missed (AC 16.7).

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
