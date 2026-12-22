# Threat model — story 13: Register a Supplier or Store Account With Email Verification (one page, 20 minutes, before implementation)

What we protect: applicants' personal and business data, passwords, verification and re-application links, and whether an email is registered.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Registering someone else's email; using a stolen or guessed link; using one link twice at once | Registration reaches the administrator only after the one-time, 24-hour verification link is used; tokens random (256-bit) and stored as hashes; links used with a conditional update; newest link revokes older ones | ac_13_1, ac_13_3, ac_13_4, ac_13_5, ac_13_10 |
| Tampering | Requesting `role = admin`; sending `approval_status`, `status` or `email_verified_at`; overwriting an existing account by registering again | Closed role list; only listed fields accepted; existing accounts never changed by registration | ac_13_14, ac_13_15, ac_13_6 |
| Repudiation | Applicant denies registering or re-applying | Registration and re-application store time and client IP; verification time stored | sec_13_registration_stores_time_and_ip |
| Information disclosure | Response, validation errors or timing reveal that an email exists; link tokens in queued mail payloads, web-server logs or the `Referer`; attacker-chosen names in `RegistrationAttemptEmail` used for phishing | Same 202 body; validation without a unique-email rule; same work for new and existing emails (hash and queue in both); encrypted queued mails (`ShouldBeEncrypted`); token in the URL path, posted to the API, `Referrer-Policy: no-referrer`; attempt email contains no visitor-supplied text | ac_13_6, ac_13_7, ac_13_13; sec_13_one_hash_per_registration_both_paths; sec_13_queued_mail_payload_is_encrypted; sec_13_attempt_email_has_no_visitor_text |
| Denial of service | Mail bombing a victim; using up a victim's 3 emails per hour to block their real link; flooding registrations | At most 3 registration emails per address per hour (accepted: a blocked applicant retries after the hour); 5 requests per minute per IP | ac_13_11; sec_13_ip_rate_limit_returns_429 |
| Elevation of privilege | Registration creates an approved, active or administrator account directly | Registration always creates `pending` and unverified; unverified accounts cannot log in; approval only by an administrator | ac_13_1, ac_13_2, ac_13_20; ac_1_5 |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
