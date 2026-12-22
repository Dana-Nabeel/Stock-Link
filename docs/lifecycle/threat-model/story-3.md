# Threat model — story 3: Manage the Product Catalog (one page, 20 minutes, before implementation)

What we protect: each supplier's products, prices and stock, which drive what stores order and pay.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A store owner or another supplier acts as supplier X | `supplier_id` comes from the session, never from the request body | sec_3_body_supplier_id_ignored |
| Tampering | Editing another supplier's product by guessing its id; zero or negative price; price above `decimal(10,2)`, extra decimals or huge stock causing a database error | Every query scoped by the session supplier; validation bounds of spec 4.1 (price ≤ 99,999,999.99 with 2 decimals, stock ≤ 1,000,000); DB `CHECK` constraints | ac_3_2, ac_3_6; sec_3_out_of_range_numbers_return_422 |
| Repudiation | Supplier denies changing a price that a store complains about | Order lines freeze the unit price; every price change writes an audit entry with actor, old and new price | ac_6_2; sec_3_price_change_writes_audit_entry |
| Information disclosure | Product names shown to stores carry a script (stored XSS) | React text rendering only, enforced by ESLint `react/no-danger`; CSP without inline scripts (`connect-src` allows the app and its WSS host) | e2e_3_script_in_name_rendered_as_text; lint gate; sec_3_csp_header_present |
| Denial of service | Thousands of products slow the supplier's list and the store catalog | Both lists paginated by 50; indexes on supplier and active flag; 60 requests per minute per user | ac_4_4; sec_3_supplier_list_is_paginated; NFR-5 load script |
| Elevation of privilege | A store owner or visitor calls create or update product | Supplier role middleware on catalog write routes | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
