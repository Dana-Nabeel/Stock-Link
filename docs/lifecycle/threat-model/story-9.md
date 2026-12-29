# Threat model — story 9: Receive and Read Notifications (one page, 20 minutes, before implementation)

What we protect: notifications (order references, rejection reasons, business names) and each user's private live channel.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | Subscribing to another user's private channel; a suspended user keeping an open socket | `/broadcasting/auth` behind the Sanctum session and CSRF header; channel id must equal session user id; that endpoint signs the user's id into the channel's data, so Reverb knows each connection's user (see the note below); deactivation calls Reverb's terminate-user-connections API | ac_9_8; sec_9_deactivation_terminates_connections (HTTP fake asserts the call); e2e_9_suspended_user_receives_nothing |
| Tampering | Marking another user's notification as read; a client publishing `client-*` events into a channel | Mark-read scoped by session user; Reverb `accept_client_events_from = none` | ac_9_3; sec_9_reverb_rejects_client_events (config test) |
| Repudiation | A user says they never got a notification | The stored row with `created_at` and `read_at` is the record; broadcast only after the transaction commits | ac_9_1, ac_9_2; sec_9_rolled_back_transaction_broadcasts_nothing |
| Information disclosure | An event reaches the wrong user; a reason text or business name runs as HTML inside the SweetAlert2 toast | Private channel per user; toasts use the `text` option only, never `title` or `html` with user text; list rendered as text | ac_9_6, ac_9_8; e2e_9_script_in_reason_rendered_as_text_in_toast_and_list |
| Denial of service | Thousands of open sockets; reconnect storms after a network drop | Reverb connection limit and open-file limit set; client reconnect backoff; 30-second polling only while the socket is down; one list reload per reconnect | ac_9_9; e2e_9_one_resync_per_reconnect |
| Elevation of privilege | A user reads administrators' registration notifications | Notifications always filtered by session user id | ac_9_3 |

Changed while building (2026-12-28): this page first named "Echo user sign-in" as the way Reverb learns who a connection
belongs to. Reverb 1.15 answers `pusher:signin` with "Unknown Pusher event", and it looks up the connections to
terminate by the `user_id` in the data of their channel subscription. `LiveChannelController` therefore returns
`channel_data` with the user's id, signed together with the socket and the channel, so a browser cannot change or leave
it out. `sec_9_channel_answer_signs_the_user` checks the signature and `e2e_9_suspended_user_receives_nothing` checks it
with a real Reverb.

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `sec_<story>_<topic>` are extra security tests in `tests/Feature`; `e2e_<story>_<topic>` are Playwright tests in `tests/e2e`. CSRF tests use a test-only CSRF middleware that does not skip the check under unit tests, and send an `Origin` header listed in `SANCTUM_STATEFUL_DOMAINS`. Limits and codes come from spec 4.1.

Questions for the agent-written code review: Is every input validated at the boundary? Is every query parameterised? Does any log or error include personal data?
