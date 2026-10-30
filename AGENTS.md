# AGENTS.md — Coding Agent Instructions

> This file is located at the repository root and MUST be read before any work.
> If this file conflicts with a flow document or another source of truth, stop and report the conflict. Do not guess or silently choose one.

## 1. Project Overview

This is a passenger-car classifieds platform for the Iranian market. Users sign in with a mobile number and OTP, submit advertisements, and administrators manage the platform through a separate admin dashboard. The interface is Persian and RTL. Display dates use the Jalali calendar. Business-timezone logic uses `Asia/Tehran`.

Only passenger cars are in scope. The platform publishes advertisements; it does not handle transactions or provide internal chat unless a later approved document explicitly changes this scope.

| Code | Module | Documentation status |
|---|---|---|
| A | Core: settings, audit logging, terms, normalization | Documented |
| B | Identity and user accounts | Documented |
| C | Admin dashboard | Documented; Filament is the approved implementation |
| E | Advertisements | Documented |
| D, F, G, H, I, J, K, L, M, N, O | Catalog, moderation, public website, ranking, verification, user panels, reports, legal, billing, statistics, operations | Documentation status is defined by `docs/00-overview.md` and the relevant module documents |

For any module or behavior that is not documented, implement only contracts/interfaces explicitly referenced by existing documents (for example, `ModerationGate`). Do not invent business behavior, fields, constraints, messages, events, settings, or workflows.

## 2. Sources of Truth and Reading Order

Read and apply the following project documents:

1. `AGENTS.md` — repository-wide coding-agent rules.
2. `docs/00-overview.md` — module map, dependencies, advertisement state machine, and implementation slices.
3. `docs/flows/<X>.md` — behavioral source of truth: data model, tables, flows, rules, tests, and out-of-scope items. The documented flow sections include A, B, C, E, J, M, and N where present.
4. `docs/stories/<X>.stories.md` — actors, user stories, acceptance criteria, and test IDs.
5. `docs/stories/README.md` — slice order and Definition of Done.
6. `docs/decisions/` — approved architectural decisions, including `001-tech-stack.md` and subsequent decisions.
7. `docs/qa/QA-plan.md` — test strategy and release criteria.
8. `docs/security/SECURITY-RISKS-AND-TESTS.md` — security risks and required security tests.

The exact set of files present in the repository is authoritative. If a referenced file is missing, do not fabricate its contents; report that it is missing and ask how to proceed when it blocks the requested work.

Document markers:
- `Assumption`: proposed but unapproved assumption.
- `Legal`: requires final legal review.
- `P0`, `P1`, `P2`: priority levels.
- `[C]`: the UI is implemented in module C; the current module implements only the service/contract.

Check each relevant document's “Open Questions” section before coding. Unresolved questions block work on the affected behavior unless the project owner explicitly authorizes a documented assumption.

**No invention rule:** Every field, constraint, message, and setting must be defined in the project documents. Do not build anything marked out of scope. If an undocumented requirement appears necessary, ask the owner first.

## 3. Golden Rules — Never Violate

1. Work only inside this repository. Do not read or write files outside the project directory.
2. Never read, print, expose, or commit `.env` or any file containing real credentials/secrets. You may read `.env.example` only; it must contain dummy values.
3. There is no real user data in development. Use only local SQLite/MySQL and synthetic factory/seeder data. Test phone numbers must use the documented range, e.g. `0912000xxxx`.
4. SSH, cPanel, production databases, hosting accounts, and external network access are prohibited. The only permitted network-related commands are approved `composer`/`npm` package installation commands, subject to the package approval rule below.
5. Understand first, code second. Report your understanding, touched files/tables, contradictions, open questions, and security risks; wait for owner approval before implementation.
6. Tests first: write acceptance tests, run them, and demonstrate the expected red state before implementation. Never weaken, delete, skip, or bypass tests just to make them pass.
7. Implement only the requested slice/story. No unrelated cleanup, self-directed improvements, or broad rewrites.
8. Every route, write operation, and output must be protected/authorized server-side. Hiding a button is not security.
9. No permanent deletion (`forceDelete`, `DELETE FROM`, `truncate`, or equivalent) outside the approved Purger classes in module L.
10. Advertisement status may only be changed through `AdStateMachine::transition(...)`.
11. A new package requires technical justification, owner approval, and a decision record in `docs/decisions/`. Verify the package name and source against its official source. Do not install unknown packages or similarly named typosquatting packages.
12. Never run destructive commands without explicit owner approval, including `rm -rf`, `migrate:fresh`, `db:wipe`, `git push --force`, `git reset --hard`, `DROP`, or equivalent commands.

## 4. Mandatory Workflow for Every Request / Story

### Phase 1 — Understanding (No Code)

Read the requested story/slice and all relevant source documents. Then report:
- Your understanding (2–5 concise lines).
- Files and database tables likely to be touched.
- Contradictions between documents.
- Relevant unresolved questions/open ambiguities.
- Questions, ordered by importance (maximum 10).
- Security, privacy, legal, and data risks.

Wait for explicit owner approval before writing or changing implementation code.

### Phase 2 — Tests First

Write at least one test for every acceptance criterion, using the exact test IDs from the documents (for example, `B-T12`, `E-T15`). Run the tests and show that the new tests fail for the expected reason. Do not replace the documented test intent with weaker assertions.

### Phase 3 — Minimal Implementation

Implement only what is necessary to satisfy the approved acceptance criteria. Do not expand scope or implement undocumented modules/features.

### Phase 4 — Verification

Run the applicable checks, including:

```bash
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
 gitleaks detect
```

Also run architecture tests and any story/module-specific commands required by the QA plan. Do not claim a check passed unless it was actually run and passed.

### Phase 5 — Completion Report

Use the report format in Section 14. Include changed files, migrations/tables, tests and IDs, new configuration/env keys, audit events, risks, assumptions, and intentionally unimplemented items.

### Phase 6 — Commit

Create one independent commit per story, with the story ID in the commit message, e.g. `US-B-02: verify OTP`. Use the approved branch convention `module/<module-code>-<name>` when creating a story branch. The owner performs `push` and `merge`; the agent must not push or merge.

If a task is larger than one story, depends on an undocumented module, or has an unresolved blocking question, stop and ask.

## 5. Technology Stack and Runtime Constraints

| Area | Approved rule |
|---|---|
| PHP/framework | PHP >= 8.2; current stable Laravel version, subject to `docs/decisions/001-tech-stack.md` |
| Database | MySQL 8; `utf8mb4` / `utf8mb4_unicode_ci` |
| Hosting | Shared hosting. Do not assume a dedicated server, Redis, or Supervisor. |
| Queue | Use Laravel's `database` queue driver. Do not assume a persistent queue worker, Redis, or Supervisor is available on shared hosting. |
| Queue worker execution | Process queued jobs through a separate hosting cron entry, where the hosting plan permits it. Use a bounded worker invocation such as `php artisan queue:work database --stop-when-empty --max-time=45`. Adjust the time limit downward when the host's maximum execution time is shorter. The worker must exit after the queue is drained or its time limit is reached; do not configure an indefinitely running worker on shared hosting. Keep jobs bounded and idempotent. If the host cannot run this cron pattern, stop and ask the owner to choose a supported hosting-specific alternative; do not silently introduce Redis, Supervisor, or an external queue service. |
| Scheduler | Configure a separate hosting cron entry to run `php artisan schedule:run` every minute, where the hosting plan permits it. `schedule:run` triggers scheduled tasks; it does **not** process the database queue. Keep scheduled commands bounded (target approximately 45 seconds maximum, or less if required by the host) and make long-running work continue safely on a later run. |
| Cache | `file` driver (or `database` only where the approved decision specifies it); do not assume Redis. |
| User sessions | `database` driver |
| Admin sessions | Separate admin guard/cookie/session storage, using the documented `admin_session` / `admin_sessions` arrangement. |
| Public UI | Server-rendered Blade + Livewire + Alpine + Tailwind. Do not build an SPA or JSON-driven frontend unless a source document explicitly requires it. |
| Admin UI | **Filament is the approved and definitive admin-panel framework.** Do not treat Filament vs Blade as an open decision. Admin routes use the separate `admin` guard and the documented security middleware. |
| Authorization | `spatie/laravel-permission` may be used only as approved in the tech-stack decision; all actual authorization still requires server-side policies/permissions. |
| Tests/static tools | Pest, Larastan, and Pint as specified by the approved stack. Do not replace the test framework already installed in the project. |
| External assets | No analytics or fonts/scripts from third-party CDNs. Self-host required assets. |
| External SDKs | Firebase, AWS, Google SDKs, and other external SDKs are not approved by default. Require a documented decision and owner approval. |
| Production debugging | Telescope/Debugbar must not be enabled in production. |

### Time, money, identifiers, and data types

- Store timestamps in UTC. Use `datetime(6)` for audit/log timestamps where specified. Daily business logic (limits, ladders, expiration, etc.) must use the Tehran calendar day through `TehranClock`. Jalali conversion is presentation-only.
- Money is stored in **Toman** as `unsignedBigInteger`. Never use floating-point values. Convert to Rial only at a payment-gateway boundary if a documented payment feature is later approved.
- Use numeric auto-increment primary keys. Public user-facing URLs/outputs use `public_id` (ULID); never expose a user's sequential internal ID. Advertisement IDs may appear in URLs where documented.
- Use PHP backed string enums; database columns are `string(32)`, not MySQL `ENUM`.
- Use `SoftDeletes`. `forceDelete()` is allowed only inside the approved module L Purger classes.
- Multi-table operations use `DB::transaction(..., attempts: 3)`.
- Protect concurrent updates with `lockForUpdate()` or conditional updates such as `WHERE status = :from`. Counters must be atomic.
- Scheduled Jobs/Commands and callbacks must be idempotent. Repeated execution or double-clicking must not create duplicate effects.
- Use `env()` only inside `config/*.php`; application code must use `config()`. Every new environment key must be added to configuration and `.env.example` (with a dummy value), and reported to the owner.

### Package policy

Only approved, known packages may be used. Any new package requires a reason, official-source verification, owner approval, and a decision record in `docs/decisions/`. The package names listed in project documents are not blanket permission to add or upgrade packages without checking the approved stack and current repository state.

## 6. Repository Structure and Module Boundaries

Use the documented module structure and do not create undocumented business behavior merely because a directory exists.

```text
app/Modules/{Core,Identity,Admin,Catalog,Ads,Moderation,Public,Ranking,Verification,
             Panels,Reports,Legal,Billing,Stats,Blog,Ops}/
    Models/ Services/ Policies/ Events/ Listeners/ Http/ Console/ Contracts/ Support/
app/Support/                         # Shared classes without business logic
 database/migrations/                 # Prefix migration filenames with module code
lang/fa/                              # Persian user-facing messages

docs/00-overview.md
docs/flows/
docs/stories/
docs/decisions/
docs/qa/
docs/security/

tests/{Unit,Feature,Architecture}/<Module>/
```

- Each module writes only to its own tables.
- Modules must not instantiate or directly depend on another module's Eloquent models or write to another module's tables.
- Cross-module communication is allowed only through public `Contracts` (services, queries, interfaces), policies where appropriate, or events dispatched after commit.
- Admin module C defines Filament Resources/Pages/Actions only. Reads from other modules must go through their `*AdminQuery`; writes must go through their `*AdminService`. Code in C must not call `->create()`, `->update()`, or `->delete()` directly on another module's models.
- Module E must never depend on implementation classes in module F. It depends only on the `ModerationGate` interface. Until F is implemented, `NullModerationGate` may be bound only in `local/testing`; production must fail to boot if this null implementation is bound (see E-T50).
- Avoid circular dependencies.

## 7. Coding and Data Rules

### Input normalization

Normalize all textual input **before validation** using `Core\Support\Normalizer`: `digits`, `letters`, `whitespace`, `phone`, `number`, and `searchKey` as documented. Stored mobile numbers use the canonical `09xxxxxxxxx` format (11 digits). Mask phone numbers with `Phone::mask()` (example: `0912***6789`). For logs, use `Phone::hash()` (HMAC using `PHONE_PEPPER`); never log the full phone number.

### Persian text and localization

No Persian text in application code, controllers, Jobs, or Blade templates. All user-facing Persian text/messages belong in `lang/fa/*.php`. Architecture tests must enforce this rule.

### Settings

- Read settings only through `Settings::get(key)`; do not hardcode business limits, durations, weights, or thresholds.
- A new setting must first be registered with its type, default, min/max, `sensitive`, and `requires_second_confirm` attributes.
- Write settings only through `Settings::set(key, value, adminId, reason)`, with a reason of at least 10 characters. Do not write settings through Eloquent directly.
- Settings UI is out of scope for module A unless a story explicitly brings it into scope; admin UI belongs to module C.

### Audit logging

- Use only `AuditLogger::record(event, actor, subject, meta, critical)`. The event must exist in the catalog in module A and any approved module-specific additions (B/C/E). Add a new event to the catalog before using it.
- Critical event logging is fail-closed: if the critical audit log fails, roll back the business operation. Non-critical failures use `audit_fallback` and allow the operation to continue.
- Critical audit logging must occur inside the same database transaction as the operation.
- `meta` must contain only non-sensitive identifiers and field names, never field values, full phone numbers, ad text, messages, or secrets. Forbidden keys include `password`, `otp`, `code`, `token`, `secret`, `authorization`, `card`, and `national_id`.
- Audit logs are append-only. Updates/deletes on the audit model must throw. The only permitted pruning path is `audit:prune`.
- Application file logs are separate from `audit_logs`, use daily rotation with 14-day retention, and contain no personal data.

### Advertisement state machine

Change advertisement status only through `AdStateMachine::transition(...)`. Never assign `$ad->status` elsewhere. Each transition must lock the row (`lockForUpdate`), re-check the current state, insert one `ad_status_history` row, write the required audit event, and dispatch the event after commit. A transition not listed in the documented state table must throw `IllegalTransition`.

### OTP and sessions

- Generate OTPs with `random_int`.
- Store only `HMAC-SHA256(phone|code, OTP_PEPPER)`; compare using `hash_equals`.
- Attempt counters must be atomic; OTPs are single-use.
- Intermediate state is stored only in the server-side session, never in hidden form inputs.
- Regenerate the session after successful login (`session()->regenerate()`).
- Responses and delivery timing must not reveal whether a mobile number already exists.

### Images and uploads

- Detect actual file type with `finfo`.
- Check `getimagesize` and enforce documented size/pixel limits before decoding.
- Fully decode and re-encode images; apply orientation and remove EXIF/GPS metadata.
- Use random 40-character hexadecimal filenames. Never trust user-supplied filenames or paths.
- The `public_media` upload location must not execute PHP or other scripts.

## 8. Security Checklist — Required for Every Feature

Before marking any new route/action complete, verify all applicable items:

- Correct middleware and guard: `auth`, correct guard, `terms.accepted`, `user.active`, appropriate `throttle`, and `noindex/no-store` for private pages.
- Server-side Policy/authorization for every action, with positive and negative tests. UI hiding is not authorization.
- Route model binding is owner-scoped. Accessing another user's resource returns **404**, not 403, where specified.
- Validate all input with Form Requests or the documented equivalent. Use explicit `$fillable`; never use `$guarded = []`.
- Escape output with `{{ }}`. Never use `{!! !!}` for user content. User-supplied Markdown must not allow raw HTML.
- Use parameterized Eloquent/Query Builder queries. `DB::raw`/`whereRaw` with user input is prohibited.
- Upload validation follows the image rules in Section 7: real MIME type, size/pixel limits before decode, full re-encoding, EXIF removal, random names, no script execution.
- OTPs, passwords, and tokens must never appear in logs, exceptions, responses, or audit metadata; compare secrets using `hash_equals` where applicable.
- Public output must use an explicit allow-list such as `AdPublicResource`. Never expose `user_id`, `contact_phone`, `admin_note`, `reject_reason_*`, `needs_post_review`, `row_version`, internal labels, or private statistics.
- Sensitive admin actions require a reason of at least 10 characters, confirmation, re-authentication where specified by module C, and a critical audit event.
- CSRF protection applies to all POST/PUT/PATCH/DELETE actions, except a payment-gateway callback only when protected by the documented server-side verification mechanism.
- Error messages must be generic and must not disclose account/ad existence or technical details.
- Redirects after terms acceptance must be internal-only to prevent open redirects.
- Private routes (login, OTP, user panel, admin, `/e`, and `/pay/*` where applicable) must return `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store`.
- Apply `SecurityHeaders`; begin CSP in Report-Only mode. Trust forwarded proxy headers only when behind a specifically configured trusted proxy.

### Admin security

- Admin uses a separate guard, cookie, and session storage (`admin_session` / `admin_sessions`).
- Admin authentication is email + password + TOTP as documented. Every admin route must enforce `auth:admin`, 2FA, and the required permission.
- Sensitive actions require a reason (at least 10 characters), confirmation, re-authentication where applicable, and critical audit logging.
- Mask phone numbers in admin lists. Escape all user content. Self-host fonts and scripts.
- Admin routes and dashboards must not be indexed by search engines.

### Secrets, errors, and data minimization

- Never place passwords, keys, tokens, or secrets in source code, seeders, or `.env.example`.
- Create the first admin owner only through `php artisan admin:create-owner`; do not hardcode credentials.
- `gitleaks detect` must pass.
- `APP_DEBUG=false` in production. Persian error pages must not expose stack traces or technical internals.
- `LogSmsDriver` is allowed only in `local/testing`. The application must fail to start in production if this driver is configured.
- Collect only documented minimal data: mobile number, optional name, user type, and city; for business users, business name/address. Do not collect identity documents unless a later approved document explicitly changes this rule.

## 9. Database and Migrations

- Migration filenames must include the module code, following the documented convention, e.g. `2025_xx_xx_000001_a_create_settings_table.php`.
- Create indexes and unique constraints exactly as specified in the relevant flow. User phone uniqueness includes soft-deleted records.
- Concurrency/locking tests must run against MySQL. SQLite differs in locking and JSON behavior and is not sufficient for those tests.
- Append-only tables include `audit_logs`, `ad_status_history`, `settings_history`, `terms_acceptances`, `credit_ledger`, and `payments` where present. Their models must prevent updates/deletes through application code.
- Migrations must be reversible and implement `down()`. Production deployment is forward-only; do not run destructive rollback/reset commands without explicit owner approval.

## 10. Public Pages and SEO

- Public pages use server-rendered Blade/Livewire. Use clean ad URLs in the documented form `/ads/{id}-{slug}`.
- Implement `schema.org` and sitemap behavior only as defined in the relevant public-site documents.
- Only `active` ads are public. Inactive ads return 410; pending-review ads return 404 temporarily, as specified.
- User panel, admin, login/OTP, `/e`, and `/pay/*` pages must be `noindex, nofollow` and `no-store`.
- Phone numbers must never be present in public HTML or JSON. Reveal a phone number only through the documented `POST /ads/{ad}/phone` action with rate limiting.

## 11. Testing and Quality Assurance

- Use the test framework already installed in the repository; the approved stack specifies Pest. Do not switch frameworks.
- Each acceptance criterion needs at least one test. Use the exact document ID in the test name, e.g. `it('E-T15: ...')`; run a focused test with `php artisan test --filter="E-T15"`.
- Every Policy needs positive and negative tests. Every validation rule needs boundary-value tests.
- Add concurrency/race tests for OTP verification, duplicate submissions, simultaneous uploads, and concurrent registration where required by the source documents.
- Concurrency/locking tests must run on MySQL, not only SQLite.
- Use `Carbon::setTestNow` for time tests. Fake external services such as `SmsDriver` and payment gateways.
- Do not use `skip`, `todo`, `sleep`, or test bypasses to get a green result. Do not mock the class under test. Write database assertions (`assertDatabase*`) for write operations.
- Never weaken, delete, or skip a test to make the suite pass. If a documented test appears incorrect, explain why and wait for the owner's decision.

### Mandatory architecture tests

Architecture tests in `tests/Architecture/` must remain green and enforce at least:
- No `forceDelete()` except approved module L Purger classes.
- No `{!! !!}` in Blade except an explicitly documented allow-list.
- No cross-module Eloquent dependencies or writes.
- No direct advertisement status changes outside `AdStateMachine`.
- No direct `->create()`, `->update()`, or `->delete()` in module C against another module's models.
- No Persian text in `app/` (and the documented application-code locations).
- Every admin route has the full required middleware/guard stack.
- `env()` is used only in `config/`.
- `EnvContractTest`: every `env('KEY')` referenced under `config/` must have a corresponding key in `.env.example`.

## 12. Definition of Done — Every Story

A story is not complete until all applicable items are satisfied:

1. Related tests pass, with at least one test for every acceptance criterion and documented test IDs.
2. The full `php artisan test` suite passes, including architecture tests.
3. `pint --test` and `phpstan analyse` pass, as required by the QA plan.
4. Every action has server-side Policy/authorization.
5. Audit events follow the catalog and contain no sensitive data.
6. No Persian text exists in application code; user-facing messages are in `lang/fa`.
7. No secrets are in code/config examples; `gitleaks` passes.
8. Security/privacy/legal/data risks are reported; the `git diff` is small and reviewable.
9. Relevant open questions are resolved and documentation is updated with owner approval.
10. One independent commit exists with the story ID in its message.

No slice is complete unless its Definition of Done is met and the owner approves moving forward.

## 13. Implementation Slices — Do Not Reorder

| Slice | Stories | Deliverable |
|---|---|---|
| S0 | US-A-04, A-05, A-06 | Skeleton, logging, normalization, security headers |
| S1 | US-A-01, A-02, A-03 | Settings and terms; no UI |
| S2 | US-B-01..B-04, B-10 | Registration and login with fake OTP |
| S3 | US-B-05, B-06, B-08, B-09 | Terms, profile, account status |
| S4 | US-E-01, E-02, E-05, E-06 | Ad submission through activation, using `NullModerationGate` only in local/testing |
| S5 | US-E-03, E-04, E-24 | Images |
| S6 | US-E-08..E-10, E-14, E-15 | Edit, reject, sold, delete |
| S7 | US-E-11, E-12, E-13, E-16, E-21 | Expiration, renewal, ladder, history |
| S8 | US-E-07, E-17, E-18, E-19 | Admin services; Filament UI in module C |
| S9 | US-E-20, E-22, E-23, A-07 | Cleanup and output security |

Do not start the next slice until the previous slice meets its DoD and the owner explicitly approves. Do not reorder slices without approval.

## 14. Out-of-Scope Items and Prohibitions

Unless an approved story/document explicitly changes scope, do not implement:
- Features marked out of scope in the flow/story documents.
- Settings UI in module A.
- Moderation implementation or limits logic belonging to module F inside module E.
- Password/email/OAuth login for ordinary users.
- Mobile-number changes.
- User self-service account deletion.
- Identity-document verification or document collection.
- Payments, internal chat, or real-time notifications.
- Any invented field, constraint, message, event, or setting key.
- Business thresholds/values hardcoded in application code instead of the settings registry.
- Logging full ad text, OTP, full phone number, password, or other sensitive data.
- Permanent deletion outside Purger; modifying/deleting `audit_logs`, published `terms_documents`, `terms_acceptances`, or `ad_status_history` outside their documented append-only/pruning rules.
- Editing the body of a published terms document.
- Changing folder structure, PHP/Laravel versions, or packages without documented approval.
- Bypassing hooks, tests, or linters (`--no-verify`, skip flags, `@ignore`, or equivalent).
- Production code that assumes `NullModerationGate` or `LogSmsDriver` is active.

## 15. When Uncertain or When Documents Conflict

- Ask; do not guess. Check the relevant document's open questions first.
- If two documents conflict, stop and report the conflict. Do not choose one silently.
- If a required assumption is explicitly authorized, label it `[Assumption]` in the implementation report.
- For `[Legal]` items, implement only the documented default, flag the issue in the report, and do not make legal decisions.
- If a security risk is not covered by the documents, report it even if outside the current story, but do not make an unapproved change.
- If a test appears wrong, do not weaken it. Explain the issue and wait for the owner.
- Do not edit source documents to resolve a contradiction without permission. Propose the change as a diff and wait for approval.

## 16. Completion Report Format

```text
Stories: US-...
Changed files:
New migrations/tables:
Tests: number written, test IDs, full-suite result (php artisan test):
New settings/env keys: (including .env.example and module A registry status)
New audit events:
Security/privacy/legal/data risks:
Items intentionally not implemented (out of scope/open ambiguity):
Assumptions made ([Assumption]):
Commit:
```

## 17. Useful Commands

```bash
php artisan test                      # Full test suite
php artisan test --testsuite=Architecture
php artisan schedule:list
php artisan audit:verify              # Audit hash-chain verification
php artisan ads:check-env             # Before deployment
php artisan admin:create-owner        # Interactive; no hardcoded password
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
gitleaks detect                        # Secret-leak scan
```

## 18. Final Self-Review Checklist

- [ ] Did I implement only the requested stories/slice?
- [ ] Did I read all relevant source documents and resolve blocking ambiguities?
- [ ] Did I write tests first and demonstrate the expected red state?
- [ ] Are all tests and architecture checks green?
- [ ] Is there no Persian text, secret, or hardcoded business value in application code?
- [ ] Does every action have server-side authorization/Policy?
- [ ] Are audit events catalogued and free of sensitive data?
- [ ] Are transactions, locks, and idempotency handled correctly?
- [ ] Did I report risks, changed files, and intentionally unimplemented items?
- [ ] Is the diff small and reviewable, with an independent story commit?
