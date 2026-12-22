# Threat model — story 6: Submit Orders From the Cart (one page, 20 minutes, before implementation)

What we protect: orders and their frozen prices, the idempotency key, the order note shown to suppliers, and order references.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Submitting a cart as another store | `store_id` from the session; submission reads only that store's cart | sec_6_submits_only_session_store_cart |
| Tampering | Price or availability changed between the check and the insert; replay with a different note; double-click; oversized or malformed idempotency key | Product rows locked `FOR SHARE` while prices are re-read and orders inserted; `CartChanged` on any difference; key 8–100 characters of `A–Z a–z 0–9 - _`, unique per store with note hash; one transaction | ac_6_2, ac_6_5, ac_6_6, ac_6_7, ac_6_9; sec_6_invalid_key_returns_422; sec_6_price_change_during_submit_waits_for_lock |
| Repudiation | Store owner denies placing an order | First status change (`pending`, actor = store owner, time) written with the order; submission row keeps the key | ac_8_2; sec_6_first_status_change_has_actor |
| Information disclosure | The note carries a script shown to the supplier (stored XSS); a supplier sees another supplier's lines | Note at most 500 characters, rendered as text; each order holds only its supplier's lines (composite foreign keys) | ac_6_1, ac_6_3; e2e_6_script_in_note_rendered_as_text; sec_6_note_over_500_returns_422 |
| Denial of service | Flooding submissions; exhausting the daily reference sequence | 10 new submissions per minute per store (replays of a used key are not counted); past 999,999 per day answer `ReferenceSequenceExhausted` and create nothing | sec_6_rate_limit_returns_429; sec_6_replay_not_rate_limited; sec_6_sequence_exhausted_returns_503 |
| Elevation of privilege | A supplier submits orders | Store-owner role required on submission | NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
