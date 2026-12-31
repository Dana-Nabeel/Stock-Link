# Threat model — story 17: See the Current Month in the Sidebar (one page, 20 minutes, before implementation)

What we protect: nothing new. The calendar shows a date the browser already knows; it sends no request, reads no account data and stores nothing.

| Threat (STRIDE)        | How it could happen here | Control | Test or check |
| :--------------------- | :----------------------- | :------ | :------------ |
| Spoofing | The calendar sends no request, so there is no identity to fake | Out of scope: nobody is identified here | Out of scope: no request to check |
| Tampering | The user changes the device's clock and the calendar shows another day | Accepted: the date is only shown (spec, Story 17); the server keeps using its own clock for orders and sessions | ac_17_2 |
| Repudiation | The calendar only shows a date, so there is no action to deny | Out of scope: no state change | Out of scope: no state change to record |
| Information disclosure | The calendar shows something of an account to the next person | It holds no orders, requests or names, and is on signed-in pages only | ac_17_1; code review |
| Denial of service | The check for a new day runs too often and slows the page | One check every 30 seconds and one when the page is shown again; the page is drawn anew only when the day has changed | ac_17_3; code review |
| Elevation of privilege | The calendar is the same for every role and opens nothing | Out of scope: no route and no role check | Out of scope: no permission to check |

Test names: `ac_<story>_<n>` are the acceptance tests of `02-spec.md`; `e2e_<story>_<topic>` are extra Playwright tests. Both are in `tests/e2e/story-17.spec.js`, because every criterion of this story is about the page.

Questions for the agent-written code review: Does the component send or store anything? Is every timer and listener removed when the sidebar leaves the page?
