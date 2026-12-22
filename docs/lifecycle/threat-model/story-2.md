# Threat model — story 2: Approve or Reject a Registration (one page, 20 minutes, before implementation)

What we protect: applicants' business data and license numbers, the approval status that grants access, rejection reasons, and the administrator's session.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | A non-administrator approves; a cross-site request or a framed page (clickjacking) makes the administrator click approve or reject | Admin role middleware; session cookie plus CSRF token; `frame-ancestors 'none'` | ac_2_6; sec_2_approve_without_csrf_returns_419; sec_2_headers_forbid_framing |
| Tampering | Approve and reject at the same time; approving an already decided registration; setting `approval_status` through registration or re-application | Conditional `UPDATE ... WHERE approval_status = 'pending'`; `NotPending`; status written only by the approve and reject use cases | ac_2_5; ac_13_15; sec_2_concurrent_approve_and_reject_one_wins |
| Repudiation | An administrator denies approving or rejecting an account | `decided_by` and `decided_at` stored with every decision | sec_2_decision_records_admin_and_time |
| Information disclosure | Business name, name or license number from an unauthenticated registration carries a script into the admin queue (stored XSS); Markdown links injected into emails; approval email sent elsewhere or containing the password | React renders these fields as text; mail templates escape applicant fields and the reason, with no Markdown links from user text; mail only to the applicant's address; no password in mail | e2e_2_script_in_business_name_rendered_as_text; sec_2_mail_escapes_markdown_in_reason; ac_2_2 with `Mail::assertQueued` recipient check |
| Denial of service | Fake registrations with new emails flood the queue | Only verified registrations enter the queue (Story 13); 5 registrations per minute per IP; queue paginated by 50 | ac_13_3; sec_13_ip_rate_limit_returns_429; sec_2_queue_page_has_50 |
| Elevation of privilege | An applicant becomes approved without an administrator | Only the approve use case sets `approved`, and only for administrators | ac_2_6; ac_13_15 |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
