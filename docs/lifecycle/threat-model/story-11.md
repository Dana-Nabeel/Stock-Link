# Threat model — story 11: Deactivate and Reactivate Accounts (one page, 20 minutes, before implementation)

What we protect: account status, open sessions and live connections, stock, and the orders cancelled by a deactivation.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A non-administrator, a cross-site request or a framed page deactivates an account | Admin role; CSRF token; `frame-ancestors 'none'` | ac_11_8; sec_11_without_csrf_returns_419; sec_2_headers_forbid_framing |
| Tampering | Deactivating an administrator; cancelling `completed` orders; stock returned twice when deactivation races a confirm, mark-ready or the expiry job; two administrators at once | `CannotDeactivateAdmin`; only `pending`, `confirmed` and `ready` orders cancelled with conditional updates; stock returned in ascending product id order; `AlreadySuspended` for the second administrator | ac_11_2, ac_11_3, ac_11_5, ac_11_6; sec_11_deactivation_vs_confirm_returns_stock_once; sec_11_two_admins_one_wins |
| Repudiation | Administrator denies deactivating or reactivating a business | Audit entry for both actions; status changes store the administrator as actor and the reason code | ac_11_2; sec_11_deactivate_and_reactivate_write_audit_entries |
| Information disclosure | The other party's notification exposes more than needed | Notification gives only the order reference and that the account was deactivated | ac_11_2, ac_11_3 |
| Denial of service | A rogue administrator deactivates many businesses and cancels their orders | Accepted risk: administrators are few and seeded; every action is audited; accounts can be reactivated, but cancelled orders stay cancelled (AC 11.4) | sec_11_deactivate_and_reactivate_write_audit_entries |
| Elevation of privilege | A suspended user keeps acting through an open session or socket | All sessions deleted; account re-read on every request; connections terminated through Reverb | ac_11_1, ac_11_3; sec_9_deactivation_terminates_connections |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
