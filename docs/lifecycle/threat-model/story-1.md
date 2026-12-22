# Threat model — story 1: Log In With Role-Based Access (one page, 20 minutes, before implementation)

What we protect: passwords and their hashes, session cookies, the lockout counter per email, and the fact of whether an email has an account or is pending.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Credential stuffing or guessing; parallel wrong guesses racing past the lock; stealing or fixing a session id | bcrypt; 5 failures lock the email 15 min with an atomic counter; session id regenerated at login; cookie `HttpOnly`, `Secure`, `SameSite=Lax`; 120-minute idle timeout and no remember-me | ac_1_3, ac_1_7, ac_1_8, ac_1_9; ac_1_1 asserts cookie flags and a new session id; sec_1_concurrent_sixth_attempt_is_locked; sec_1_idle_session_expires |
| Tampering | Login request carries `role` or `user_id`; a cross-site page logs the victim into the attacker's account (login CSRF) | Role and user id come only from the stored account; login needs the Sanctum CSRF cookie and `X-XSRF-TOKEN` | sec_1_role_in_body_ignored; sec_1_login_without_csrf_returns_419 |
| Repudiation | A user denies logging in, or an attacker hides failed attempts | Log per attempt: time, result code, client IP and an HMAC of the email keyed by the app key; never the password | sec_1_auth_log_has_hmac_not_email_or_password |
| Information disclosure | Status, body or timing shows that an email exists or is pending (for example `NotApproved` returned for a wrong password); password in logs | Same 401 body for unknown email and wrong password; dummy bcrypt hash checked when there is no account; password checked before approval status; logger redacts `password` | ac_1_2; sec_1_pending_with_wrong_password_returns_invalid_credentials; sec_1_one_hash_check_per_request (hasher spy, fresh email each run); sec_1_logs_redact_password |
| Denial of service | Locking a victim out by failing 5 logins for their email; flooding login to burn CPU on bcrypt | Lock ends by itself after 15 min (accepted trade-off); 10 login requests per minute per IP answer `RateLimited` | ac_1_7; sec_1_ip_rate_limit_returns_429 |
| Elevation of privilege | A store owner calls supplier or admin endpoints; a pending, unverified, rejected or suspended account gets a session | Role middleware on every route group; login refuses `NotApproved` and `AccountSuspended` before creating a session; account re-read on every request | ac_1_5, ac_1_6, ac_1_10, ac_13_20; NFR-3 route × role matrix test |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
