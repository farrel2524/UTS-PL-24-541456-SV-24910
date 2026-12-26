# Implementation Plan: Run Verification Feature

Each step below is self-contained, independently verifiable, and corresponds to **exactly one Git commit**.

## Step 1 — Documentation & API Contract
- **Scope**: Add `PRD.md`, `erd.md`, `openapi.yaml`, and `plan.md`.
- **Done / Pass Criteria**: All 4 files exist and define the issue, user, out-of-scope items, 4+ acceptance criteria (including non-guessable self-verification rule), DB constraints, and OpenAPI responses (`201`, `401`, `404`, `409`, `422`).
- **Commit**: `docs: add PRD, ERD, OpenAPI contract, and plan for run verifications`

## Step 2 — Database Migration & Eloquent Models
- **Scope**: Create `run_verifications` migration (`spddata_id` FK cascade, `user_id` FK cascade, `status` not null, `notes` nullable, `unique(spddata_id, user_id)`), create `RunVerification` model, and add relationships to `Spddata` and `User`.
- **Done / Pass Criteria**: Migration runs cleanly on SQLite/MySQL and enforces foreign keys, nullability, and unique constraint.
- **Commit**: `feat(db): add run_verifications migration and Eloquent models`

## Step 3 — Acceptance Tests First (Red)
- **Scope**: Add `Backend/tests/Feature/Api/RunVerificationApiTest.php` covering all acceptance criteria (valid verification `201`, rejection requires notes `422`, duplicate review `409`, no self-verification `422`, auth `401`, missing run `404`).
- **Done / Pass Criteria**: Running `php artisan test` / `composer test` executes the new tests and fails (RED) because the endpoint is not implemented yet.
- **Commit**: `test: add failing acceptance tests for run verification endpoint`

## Step 4 — Backend Endpoint & Business Rules (Green)
- **Scope**: Implement `RunVerificationController@store`, register `POST /api/spddatas/{spddata}/verifications` in `Backend/routes/api.php`, and include verification counts/status in `spddataController@index`.
- **Done / Pass Criteria**: Running `php artisan test` / `composer test` passes all existing and new tests (GREEN).
- **Commit**: `feat(api): implement run verification endpoint and business rules`

## Step 5 — Frontend Verification UI & Docker Compose Verification
- **Scope**: Update `Frontend/src/views/SpddataManager.vue` to display verification counts/status and allow authenticated users to Verify or Reject runs (with notes prompt and error feedback). Verify end-to-end via `docker compose up --build`.
- **Done / Pass Criteria**: Docker Compose stack builds and runs cleanly; user can log in on the frontend, create a run, and verify/reject runs with live UI updates.
- **Commit**: `feat(ui): add run verification controls to SpddataManager`
