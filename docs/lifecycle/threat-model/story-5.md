# Threat model — story 5: Build a Multi-Supplier Cart (one page, 20 minutes, before implementation)

What we protect: each store's cart, quantities and the prices seen, which become orders.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Request adds lines to another store's cart | `store_id` comes from the session only | sec_5_body_store_id_ignored |
| Tampering | Client sends its own price, a negative, fractional or huge quantity, or more than the stock; two concurrent adds of the same product fail on the unique key or lose a quantity | Price always read from the database; quantity a positive integer ≤ 1,000,000; stock checked on every add and change; `INSERT ... ON CONFLICT DO UPDATE SET quantity = quantity + :q` | ac_5_3, ac_5_5, ac_5_6; sec_5_client_price_ignored; sec_5_concurrent_adds_sum_quantities |
| Repudiation | Store owner denies adding a line | Out of scope: the cart is a draft; the binding record is the order and its first status change (Story 6) | Out of scope: orders are the audit record |
| Information disclosure | Reading or changing another store's cart line by id | Cart queries scoped by session store; other ids answer `NotFound` | sec_5_other_store_line_returns_404 |
| Denial of service | Thousands of cart lines make the cart and submission slow | At most 200 lines (error key `cart`); one line per product | sec_5_201st_line_returns_validation_error; ac_5_2 |
| Elevation of privilege | A supplier or administrator uses the cart endpoints | Store-owner role required on cart routes | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
