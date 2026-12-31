# PRD: Speedrun Run Verification

## 1. Issue
Authenticated users can currently create, edit, and delete speedrun records (`spddatas`), but there is no way for reviewers to mark a run as **verified** or **rejected** with review notes. Without a verification record, unreviewed or invalid runs are indistinguishable from community-verified runs.

## 2. Who the User Is
Authenticated community reviewers (logged-in `users` via Sanctum bearer token) using the Speedrun Data Manager web interface or API.

## 3. Out of Scope
- Public (unauthenticated) verification or public leaderboard views.
- Editing or deleting a submitted verification record (`PUT`/`PATCH`/`DELETE` on verifications).
- Role-based admin/moderator permission tiers (any authenticated user may review runs, subject to the business rules below).
- Video replay uploads or external proof link validation.

## 4. Acceptance Criteria
1. **Valid Verification (201 Created)**: An authenticated reviewer submits `POST /api/spddatas/{spddata}/verifications` with `status: "verified"` (and optional `notes`). The API persists the verification linked to both `spddata_id` and `user_id` and returns `201 Created`.
2. **Rejection Requires Notes (422 Unprocessable Entity — Failable)**: Submitting `status: "rejected"` without `notes` (or with fewer than 5 characters) fails validation and returns `422`.
3. **One Verification Per Reviewer Per Run (409 Conflict — Failable)**: Submitting a second verification for the same `spddata` by the same authenticated `user` fails with `409 Conflict` (enforced by application check and database `UNIQUE(spddata_id, user_id)` constraint).
4. **No Self-Verification (422 Unprocessable Entity — Business Rule Not Guessable From Table Name)**: A reviewer cannot verify or reject a speedrun whose `Username` matches their own authenticated account `name` (case-insensitive, trimmed). Attempting to self-verify fails with `422 Unprocessable Entity`.
5. **Auth & Missing Resource Guards (401 / 404 — Failable)**: Unauthenticated requests return `401 Unauthorized`; requests targeting a non-existent `spddata` ID return `404 Not Found`.
