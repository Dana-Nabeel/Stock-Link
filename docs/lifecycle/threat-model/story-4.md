# Threat model — story 4: Browse Suppliers and Their Catalogs (one page, 20 minutes, before implementation)

What we protect: which suppliers exist and their catalogs and prices, visible only to logged-in, approved store owners.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A visitor without a session browses catalogs and prices | Every catalog route requires a logged-in session | sec_4_visitor_gets_401 |
| Tampering | Query parameters such as `per_page=100000` or a crafted `sort` | Page size fixed at 50; every query parameter other than `page` is ignored; parameterised queries | sec_4_unknown_parameters_are_ignored |
| Repudiation | Read-only story: nothing changes, so there is no action to deny | Out of scope: no state change | Out of scope: no state change to record |
| Information disclosure | Pending, rejected or suspended suppliers or inactive products leak through ids; responses expose supplier phone, license number, email or user id | One store-facing repository scope; others answer `NotFound`; responses return only the fields listed in AC 4.1 and 4.2 | ac_4_1, ac_4_2, ac_4_3; sec_4_response_fields_are_exact |
| Denial of service | Scraping every page quickly | 120 read requests per minute per user answer `RateLimited`; pagination and indexes | sec_4_rate_limit_returns_429; ac_4_4; NFR-1 load script stays under the limit per virtual user |
| Elevation of privilege | A supplier reads competitors' catalogs and prices through the store endpoints | Store-owner role required on directory and catalog routes | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
