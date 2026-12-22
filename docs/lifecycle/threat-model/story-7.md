# Threat model — story 7: Process Incoming Orders (one page, 20 minutes, before implementation)

What we protect: order status, stock levels and rejection reasons.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Another supplier or a store owner changes an order's status | Supplier role; order looked up by id and session supplier; others answer `NotFound` | ac_7_8; NFR-3 matrix |
| Tampering | Skipping states; confirming without stock; two confirms racing on the same stock; multi-product confirms deadlocking | State machine; conditional updates on status and stock in one transaction; products updated in ascending id order with one retry on `40P01`; `CHECK (stock_quantity >= 0)` | ac_7_5, ac_7_9, ac_7_10, ac_7_11, ac_7_12; sec_7_opposite_order_confirms_do_not_deadlock |
| Repudiation | Supplier denies confirming or rejecting an order | Every change writes a status change with from, to, actor, time and reason code; triggers reject `UPDATE` and `DELETE` on status changes | ac_7_2, ac_7_7; sec_7_status_change_update_and_delete_rejected |
| Information disclosure | Incoming order list shows other suppliers' orders, or store contact data beyond the business name | Query scoped by session supplier; response fields limited to AC 7.1 | ac_7_1; sec_7_response_fields_are_exact |
| Denial of service | Overlong rejection reasons; the expiry job locks many rows at once | Reason at most 500 characters; expiry job processes 100 orders per transaction; actions on expired orders cancel them anyway (AC 7.14) | sec_7_reason_over_500_returns_422; sec_7_expiry_runs_in_batches_of_100; ac_7_13, ac_7_14 |
| Elevation of privilege | A store owner calls confirm or reject on its own order | Supplier role middleware on status routes | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
