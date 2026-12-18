# TiketWar — Phase 5 Final QA Closure

Closure recorded: 15 December 2026. Features A, I, G and J remain implemented. This closure changes documentation only; application logic, UI, migrations and API contracts are unchanged.

> Historical report: workspace, publication status and test limitations below
> describe the closure on 15 December 2026. See the [README](README.md) for current
> setup and repository status, and [Stage 4 verification](docs/FINAL_RELEASE_STAGE4.md)
> for subsequent test results. Original evidence is retained below.

## Evidence and scope

Manual results below were supplied by the user following Phase 5 testing in the isolated demo environment. They were not repeated in a browser by the agent. Browser version, screenshots and a complete Postman assertion export were not supplied for independent review. Historical automated results remain in README and the checklist; no regression suite was rerun during this documentation closure.

The isolated application uses Laravel port 8001 and React port 5174 with a dedicated session cookie and API proxy. Preparation verified an empty new schema before applying all 14 migrations and synthetic seeders. Startup checks returned HTTP 200 for the React homepage, Blade login and direct/proxied catalogue API, with matching API responses. These startup checks are separate from manual acceptance tests.

## Verified manual results

| Area | Actual result reported by the user |
| --- | --- |
| A: category consistency | React and Blade prices and stocks match. Dewa 19 VIP Rp675.000; Reguler Rp450.000. |
| I: purchase limit | Maximum five tickets enforced by React and server-side API validation. |
| A/I: purchase | Two VIP tickets purchased for Rp1.350.000. VIP stock decreased from 5 to 3; Reguler stock remained 109. |
| G: public tracking | Public order tracking works. Administrator payment confirmation changes customer order status to paid. |
| A: cancellation | Cancellation restores stock to the selected ticket category. |
| J: mandatory events | concert.created, concert.updated, concert.deleted, order.paid and order.cancelled verified through Blade and REST API mutations. Activity records contain administrator identity, timestamp, subject and description. History is viewed through Blade; no REST history endpoint is claimed. |
| Paid report | PDF exported successfully with correct revenue Rp8.400.000 for the tested report. Other filter combinations and historical-price changes are not inferred from this total. |
| Mobile inspection | React homepage and administrator activity filters visually inspected at 440 × 956. This is limited page/viewport coverage. |
| Postman negatives | Expected 401, 403, 404, 409 and 422 responses observed. This does not establish every related scenario passed. |
| Postman 18/19/20 | Passed after correcting missing environment variables. No application fix was required or made during closure. |
| Postman 29 | Passed with a valid read-only token; the prohibited operation returned 403 Forbidden as expected. |

See [FINAL_QA_CHECKLIST.md](docs/FINAL_QA_CHECKLIST.md) for per-scenario scope. Combined rows remain PARTIAL where only some steps were confirmed. Unperformed tests retain NOT VERIFIED; successful status codes do not imply all collection assertions passed.

## Token cleanup and preservation

Before revocation, both the demo configuration and live SELECT DATABASE() were checked against the exact newly created isolated schema, and the development schema was confirmed different. Database URL and shell database overrides were checked. The fixture administrator was selected in that verified demo schema; all three remaining API tokens belonging to that account were deleted in a transaction, with zero remaining confirmed before commit. No credentials, token values, private order codes or idempotency keys are included here.

This revokes API tokens only. Browser sessions were not cleared, and an HTTP request reusing an old token was not performed or claimed. New API testing requires a newly issued fixture token.

Read-only snapshots of every development database table matched before and after cleanup, including row counts and canonical full-row hashes. The original `.env` hash also matched. Core development counts remain users 1, promotors 3, konsers 5, ticket_types 10, pesanans 7, activity_logs 0, migrations 14 and personal_access_tokens 0, consistent with the earlier UI polish report.

All 163 compared application, configuration, migration, Blade, React source, public asset, test and selected manifest/lock files matched the separate demo copy created before manual testing. Only README.md, docs/FINAL_QA_CHECKLIST.md and this new report are authorized closure changes. The original workspace therefore has intentional documentation changes; it is not claimed byte-for-byte unchanged. Before/after database hashes establish preservation during closure; no full database hash snapshot from immediately before the user's manual session was available to independently establish that entire interval. Core counts also agree with earlier recorded counts.

Sanitized cleanup results were saved locally outside this workspace in the isolated demo directory. Local fixture access files and runtime evidence must stay outside GitHub publication.

## Timestamp inspection

Demo Laravel app.timezone and PHP runtime timezone are UTC. ActivityLogService writes now(); ActivityLog casts created_at as immutable_datetime. The Blade history formats created_at directly with d-m-Y H:i:s and does not convert to Asia/Jakarta or display an explicit timezone label. The activity filter controller constructs date boundaries using the application's date interpretation without a Jakarta conversion.

An inspected activity timestamp of 14 December 2026 23:48:10 UTC corresponds to 15 December 2026 06:48:10 Asia/Jakarta (+07:00). This explains the apparent seven-hour and calendar-date difference. The database reports session/global timezone SYSTEM and system timezone Asia/Bangkok; this alone does not establish the semantics of every stored date column.

No timezone setting or rendering was changed. Intended display timezone and date-filter behavior around local midnight still require confirmation. The inspection explains the offset; it does not mark date-filter acceptance as passed.

## Remaining verification and GitHub integration gates

1. Independently review all 33 Postman assertion results. Preserve corrected environment setup locally; keep exports free of secrets. Selected passing requests do not close the whole collection.
2. Complete responsive coverage beyond the two inspected areas at 440 × 956, including the checklist's remaining viewport sizes, detail/checkout/tracking, admin tables, keyboard use and overflow behavior.
3. Confirm activity filter behavior for date/action/search/reset and pagination, including UTC versus Asia/Jakarta date boundaries. Visual inspection of filter controls is not functional confirmation.
4. Visually inspect every page of a multi-page synthetic PDF for repeated headers, clipping, margins, category labels and final totals. A successful paid export and earlier four-page generation do not close this check.
5. Retain other NOT VERIFIED/PARTIAL scenarios in the checklist, including retry/reload recovery and combined authentication/transition edge cases. Prior automated coverage is separate evidence.
6. Use the genuine original Git clone and review upstream branches, history, open changes, conflicts and migration compatibility following [GITHUB_INTEGRATION_GUIDE.md](docs/GITHUB_INTEGRATION_GUIDE.md). This workspace has no .git; current remote state was not inspected during closure.
7. Review publication hygiene and the actual proposed diff in that clone. Exclude environment/access files, tokens, dumps, logs, caches, dependencies and private test artifacts. Earlier Composer advisory verification remains unavailable; no new zero-vulnerability claim is made.

Documentation is ready for integration review, with the open QA items above recorded explicitly. Full manual QA sign-off is incomplete. No database reset, commit, push, merge or deployment was performed.
