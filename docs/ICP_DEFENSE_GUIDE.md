# ICP — Defense & Presentation Guide

> **ICP** is a working name (the project name is still undecided). The MySQL database is called `TDW`, as the assignment requires.
> National platform for tracking international cooperation and research projects across Algerian universities.
> Stack: plain PHP (MVC with class-based views), MySQL/PDO, HTML/CSS/JS, local jQuery. No framework, no Composer, no Node, no autoloader, no `.htaccess`.

---

## 0. The project in 30 seconds

- A **holder** (researcher) records a project idea (an *intention*), turns it into a *draft*, then a *preparation*.
- The platform **never submits to a funder**. "Submit" means the holder **declares** that they submitted externally. ICP only records and tracks it.
- A **manager** supervises one institution (read-only on its projects, chooses a validation mode).
- The **admin** manages users and reference data. The **ministry** will get national statistics (placeholder for now).
- One `projects` table, **8 statuses**: intention, draft, preparation, submitted, evaluation, accepted, refused, abandoned. Every change is recorded in `project_status_history`.

### Demo accounts

| Username | Password | Role | After login |
|---|---|---|---|
| user | user | holder | `index.php?page=project&action=index` |
| manager | manager | manager (USTHB) | `index.php?page=manager&action=index` |
| admin | admin | admin | `index.php?page=admin&action=dashboard` |
| ministry | ministry | ministry | `index.php?page=ministry&action=dashboard` |

Also in the seed: `ramiots` (the author's own account); `y.saidi` (USTHB) and `n.kaci` (ESI) are **pending** registrations, `f.lounis` (USTHB) is **rejected** — password `user` for all three.

---

## 1. Architecture (explain once, applies to every phase)

### Request flow
```
Browser → index.php (front controller)
        → session_start()
        → Router::dispatch(Request)
            - page  → whitelist array [module folder, Controller class]
            - action → must match /^[a-z][A-Za-z]*$/ and be a public method
        → Controller action (role/ownership check FIRST)
        → Model (PDO prepared statements)
        → View class (HTML) inside a Layout class
```
URLs always look like `index.php?page=...&action=...&id=...`.

### Folder layout
```
index.php            front controller
config/              config.php (DB, APP_NAME, errors, timezone)
core/                Router, Controller, Request, Model, Database, View, Csrf, Auth, Helpers
app/                 public site, auth and holder module (controllers, models, views, layouts)
manager/             institution manager module (controllers, models, views; uses WorkspaceLayout)
admin/               admin module  (controllers, models, views, layouts)
ministry/            ministry module (controllers, models, views, layouts)
public/css, js, img  assets (jQuery 3.7.1 in js/vendor)
database/            schema.sql, seed.sql
docs/                documentation
```

### Why these choices (likely questions)
- **Whitelist router**: a page that is not in the array does not exist. A protected/private method can never be called from the URL.
- **Class-based views**: HTML lives in classes (`render($data)`), no SQL in views, no HTML logic in controllers.
- **Models extend `Model`** (`find`, `all`, `insert`, `update`, `$fillable`): only whitelisted columns can be written.
- **Manual `require_once`**: required by the course (no autoloader).

### Security checklist (applies everywhere)
| Threat | Defence | Where |
|---|---|---|
| SQL injection | PDO prepared statements only | all models |
| XSS | `e()` / `$this->e()` on every output | all views |
| CSRF | token in session, hidden field `csrf_token`, checked on every POST and Ajax POST | `core/Csrf.php`, `Controller::csrfIsValid()` |
| Session fixation | `session_regenerate_id(true)` at login | `core/Auth.php` |
| Weak passwords at rest | `password_hash` / `password_verify` | `User`, `Auth` |
| Privilege escalation | role checked at the start of every action; registration forces the holder role | controllers |
| Data of another user/institution | ownership/institution always taken from the **session**, never from the request | `Project::findOwned`, `ManagerController` |
| Silent data loss | no `DELETE` anywhere (deactivate with `is_active`; rejected registrations keep the status `rejected`) | models |
| Fake researchers | self-registered accounts stay `pending` until the manager of their institution approves them | `User`, `ManagerController` |
| Search | `LOWER(col) LIKE LOWER(?)` | models |

---

## 2. Phase 1 — Foundation

**Goal:** a solid skeleton everything else is built on.

**What was built**
- Front controller `index.php`, `Router` (whitelist), `Request` (reads GET/POST, ignores invalid UTF-8), `Controller` base (`redirect`, `json`, `flash`, `requireLogin`, `requireRole`, `deny`, `csrfIsValid`), `View` base (`$layout`, `e`, `header`, `footer`), `Database` (PDO singleton, `utf8mb4`, exceptions on), `Model` base, `Csrf`, `Helpers`.
- Layout with header/footer, error pages (403, 404) through `ErrorController`/`ErrorView`.
- Config file with DB constants and `E_ALL` error reporting, timezone `Africa/Algiers`.

**Flow to explain**: URL → router → controller → view; an unknown page or action gives a 404 page, a forbidden one a 403 page.

**Defend**: why PDO exceptions (errors never silently ignored), why one `Request` object (no `$_GET`/`$_POST` scattered in code).

**Manual tests**: open `index.php`, then `?page=nothing` (404), then `?page=admin` while logged out (403/redirect).

---

## 3. Phase 2 — Database

**Goal:** the full schema and demo data.

**Schema** (`database/schema.sql`) — database `TDW`, `utf8mb4` / `utf8mb4_bin`, **InnoDB**, foreign keys, CHECK constraints. **20 tables**:

| Group | Tables |
|---|---|
| People & access | `roles`, `users`, `audit_log` |
| Reference data | `regions`, `institutions`, `project_types`, `programmes`, `calls`, `countries`, `failure_reasons`, `support_need_types` |
| Projects | `projects`, `project_status_history`, `project_support_needs`, `partners`, `project_partners`, `project_documents`, `project_evaluations`, `project_failures` |
| Public content | `site_contents` |

**Key design points**
- **One `projects` table** with a `status` column (8 values) rather than one table per stage. History is a separate table (`project_status_history`: from, to, who, when, comment, on-behalf flag).
- `projects.reference` is nullable, then set to `P-<year>-<id padded 3>` right after insert (e.g. `P-2026-004`).
- `project_types.budget_rule` ∈ `none | optional | required` drives the budget field.
- `institutions.validation_mode` ∈ `none | before_submission | after_declaration`.
- Institutional validation is **separate** from status.
- `is_active` on every reference table: nothing is deleted, rows are deactivated.
- Collation `utf8mb4_bin` is case-sensitive: this is why login lower-cases the username/e-mail.

**Seed** (`database/seed.sql`): ≥ 3 rows per table, the 4 demo accounts, 9 projects covering all 8 statuses with consistent history rows, landing page texts.

**Import order**: `schema.sql` then `seed.sql` (both in phpMyAdmin or `mysql < file`).

**Defend**: show the ER relationships (users→institutions→regions; projects→users/types/calls/programmes; history→projects/users).

---

## 4. Phase 3 — Authentication & registration

**Goal:** safe login, registration approved by the institution manager, logout. **No e-mail and no library**: everything happens inside ICP.

**Files**: `AuthController`, `User`, `Role`, `Auth`, views `LoginView`, `RegisterView`, `PendingApprovalView`; approval in `ManagerController` / `ManagerHomeView` (and `AdminController::decideRegistration` as fallback).

**Database**: `users.approval_status` ∈ `pending | approved | rejected` (default `pending`), `approved_by` (FK → users), `approved_at`.

**Flows**
- **Registration** (`page=auth&action=register`): full name, e-mail, username, institution, password + confirmation. Server-side validation; role is **forced to holder** (a forged `role` field is ignored). Password hashed. The account is created **pending** (`User::createPending`), then the user sees "Registration Received" (`auth&action=pending`).
- **Approval**: the manager's home lists "Registrations waiting for approval" of **their own institution** (`User::findPendingByInstitution`, institution id from the session). Approve / Reject = POST + CSRF to `manager&action=decideRegistration&id=…`. The security check is inside the SQL:
  `UPDATE users SET approval_status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND approval_status = 'pending' AND institution_id = ?`
  — an account of another institution, or one already decided, is simply not changed. Each decision is written to `audit_log`.
- **Fallback**: an institution may have no manager yet, so the admin can also approve/reject pending accounts on the Users page.
- **Login** (`page=auth&action=login`): username **or** e-mail (lower-cased). The password is checked **before** revealing the account state: deactivated, "waiting for approval by the manager of your institution", or "not approved". On success: `session_regenerate_id(true)`, redirect to the role's home (`Auth::homeFor`).
- **Accounts created by the admin** (manager, ministry) are approved immediately (`User::createApproved`).
- **Logout**: POST + CSRF only.
- **Rejected accounts are kept** (status `rejected`), never deleted: there is no `DELETE` anywhere in the application.

**Defend**: why the manager approves (they know who really belongs to the institution — no e-mail system needed, no external library); why the check is in the `WHERE` clause (one query, no race between check and update); why check the password first (no account enumeration); why logout is POST.

**Manual tests**: register at USTHB → "Registration Received"; try to log in → "waiting for approval"; log in as `manager` (incognito window) → approve → the researcher can log in. Log in as `f.lounis` → "not approved". As manager, change the `id` in the form URL to `12` (an ESI account) → "does not exist or has already been decided". Try registering with a forged `role=admin`.

---

## 5. Phase 4 — Holder workflow (projects)

**Goal:** the holder's project lifecycle up to preparation.

**Files**: `ProjectController`, `Project`, `ProjectStatusHistory`, `ProjectSupportNeed`, `ProjectType`, `Programme`, `Call`, `SupportNeedType`, `ProjectPartner`; views `MyProjectsView`, `ProjectShowView`, `IntentionForm`, `ProjectForm`, `DirectDeclarationView`; `project-form.js`.

**Key methods in `Project` (the heart to explain)**
- `missingFieldsFor($project, $target)` — pure function, lists the fields still missing for a target stage (rules by stage).
- `changeStatus($id, $to, $userId, $onBehalf, $comment, $fields)` — runs in a **PDO transaction**: `SELECT … FOR UPDATE` (lock the row), check the transition map, check missing fields, update, insert a history row. Currently implemented: intention → draft → preparation.
- `createProject` — insert, then set `reference`, history row (NULL → status), support needs.
- `updateEditable` — the SQL itself restricts to editable statuses (intention/draft/preparation), so editing is blocked **server-side**, not only in the UI.
- `isEditable`, `nextStage`, `findOwned` (project AND holder id), `findByHolder`, `countByStatus`.

**Business rules shown in the UI**
- Stages are not mandatory: a holder can **declare directly** a project already submitted elsewhere (`DirectDeclarationView`).
- **Conditional budget** from `project_types.budget_rule` (hidden / optional / required) — checked again on the server.
- Support needs are deactivated through `project_support_needs.is_active`, never deleted.
- A holder sees only **their own** projects (ownership check in the model query).

**Manual tests**: create an intention; move it to draft (missing fields are listed); edit a submitted project via URL (refused); open another holder's project id (403/404); history timeline on the project page.

---

## 6. Landing page, authentication design and module architecture (UI brief)

**Goal:** English-only UI, new visual identity, full landing page, split-screen auth pages, separate Admin and Ministry modules.

- **Design tokens**: navy `#10243A`, blue `#174C70`, teal `#238A91`, gold `#E7B75B`, background `#F4F6F8`, white; Inter/system font; status colours `badge-<status>`.
- **CSS split**: `global`, `layout`, `landing`, `auth`, `workspace`, `responsive` (always loaded last), `forms`, `tables`, `dashboard`. CSS3 only.
- **Landing page** (`HomeView`): sticky header, hero "Connecting Research. Empowering Cooperation. Tracking Impact." with a pure-CSS 4-image carousel (~4 s per image), intro, lifecycle section ("From an Idea to a Documented Outcome"), capabilities, call to action, dark footer. Texts come from `site_contents`. Images are SVG placeholders for now.
- **Auth pages**: `AuthLayout` — split screen, **no public header/footer**, show/hide password (`app.js`).
- **Layouts as classes**: `Layout` (public), `AuthLayout`, `WorkspaceLayout` (holder/manager), `AdminLayout`, `MinistryLayout`; each view picks one with `protected $layout`.
- **Modules**: `app/`, `admin/`, `ministry/`, each with controllers/models/views/layouts, **still one `index.php`, one Router, one authentication**. The Router maps `page → [module, class]` and requires `ROOT/<module>/controllers/<Class>.php`.
- **Authorization** is server-side in every protected action (`requireRole`), never only hidden menus.

**Defend**: why modules but a single front controller (one entry point to protect, one place for session/CSRF).

---

## 7. Phase 5 — Administration (dashboard, reference data, users, manager)

**Goal:** back-office for the admin, scoped home for the manager.

### 7.1 Admin dashboard
`AdminController::dashboard` + `AdminStats` (counts of users, institutions, projects by status) + links to Users and Reference data.

### 7.2 Reference data with jQuery Ajax
- **One screen** (`?page=admin&action=reference`) with a tab per entity: regions, institutions, project types (with `budget_rule`), programmes, calls, countries, failure reasons, support-need types.
- **Whitelist array `$entities`** in `AdminController` describes each entity: model, fields, type, required, max length, unique, case, select options, dates, numbers. Nothing outside the array can be read or written.
- **Endpoints**: `list` (GET → JSON), `save` (POST, create or update), `toggleActive` (POST). All answer
  `{ "success": bool, "message": "...", "data": ..., "errors": { "field": "message" } }`.
- **`admin.js`** (schema-driven): calls `list`, builds the table and the inline form from the JSON, sends `$.post` with the CSRF token, shows field errors without reloading, builds the DOM with `.text()` (no HTML injection). **No delete button** — "Deactivate/Reactivate" only.
- Non-admin callers get a **JSON 403**; non-POST on a POST endpoint gets 405.

### 7.3 Users
`users` (list with role, institution, registration status, active/inactive; pending accounts first), `createUser` (only manager and ministry; a manager **must** have an active institution; forged roles refused), `toggleUser` (activate/deactivate, **never yourself**), `decideRegistration` (approve/reject a pending registration of any institution — fallback when an institution has no manager). Passwords hashed, accounts created by the admin are approved at once.

### 7.4 Audit log
`AuditLog::record(userId, action, entity, entityId, old, new)` is called on every account and reference-data change (`create_user`, `toggle_user`, `create_reference`, `update_reference`, `toggle_reference`, `update_institution`, `approve_registration`, `reject_registration`). Passwords are never stored in it.

### 7.5 Manager (minimal and scoped)
- `ManagerController::index`: read-only list of **their institution's** projects + counts per status.
- **Registrations waiting for approval** of their institution, with Approve / Reject (`decideRegistration`, see Phase 3).
- `saveValidation` (POST + CSRF): choose `none` / `before_submission` / `after_declaration` (one-line explanation each).
- **Scope rule**: the institution id comes from `Auth::user()['institution_id']` (session). Any `institution_id`/`id` sent in the URL or form is ignored.

### 7.6 Test evidence (scratch database, `php -S` + curl)
- Role matrix: admin pages 200 for admin; 403 for manager, holder, ministry; manager page only for manager.
- Ajax: all 8 `list` calls OK; create/update/toggle OK; duplicates, required, invalid selects and unknown entity give field errors; missing CSRF refused; manager calling Ajax gets JSON 403.
- Users: manager/ministry creation OK; manager without institution, forged `admin`/`holder` role rejected; new manager can log in; self-deactivation refused.
- Manager tampering: forged `institution_id` in POST and URL changed only the manager's own institution; bad mode / no CSRF / GET changed nothing.
- No PHP notice or warning in the server log; Phase 3–4 pages still work.

**Manual tests (browser)**: add/edit/deactivate a record in each tab and provoke an error; create a manager and log in with them; as manager add `&institution_id=2` to the URL and verify nothing changes.

---

## 8. Honest status and limits (say this before the prof asks)

| Done | Not done yet |
|---|---|
| Foundation, DB, auth, holder workflow to preparation, landing/auth redesign, admin module, scoped manager home | Ministry dashboard (placeholder) |
| Audit log on admin changes | Separate Admin/Ministry login pages (one shared login) |
| Server-side authorization and CSRF everywhere | Declaring submission of an existing draft, evaluation decisions (accepted/refused + failure reasons), abandonment |
| | Partners and documents on projects; "≥ 1 partner for an international submission" not enforced |
| | Manager validation actually applied to submissions (the mode is stored, not yet enforced) |
| | Visual/responsive check in a real browser; carousel uses SVG placeholders |

The next step is the remaining project lifecycle (submitted → evaluation → accepted/refused/abandoned) because manager validation depends on it.

---

## 9. Likely questions and short answers

1. **Why one `projects` table?** One lifecycle, one history; statuses are data, not structure. Avoids duplicated columns and migrations between tables.
2. **How do you stop a holder editing a submitted project?** The `UPDATE` itself filters on editable statuses; the UI hiding is only cosmetic.
3. **How do you stop a manager reading another institution?** The institution id is read from the session and used in every query; request parameters are never trusted.
4. **Why no DELETE?** Traceability: records are deactivated and history is kept. Even refused registrations stay, with the status `rejected`.
5. **Where is SQL?** Only in models, always with prepared statements.
6. **What does "submit" mean?** The holder declares an external submission. ICP never contacts a funder.
7. **Why transactions in `changeStatus`?** Status update and history row must succeed or fail together; `FOR UPDATE` avoids two simultaneous changes.
8. **How does the Ajax admin stay safe?** Whitelist of entities and fields, server validation, CSRF on every POST, role check returning JSON 403, output built with `.text()`.
9. **Why no e-mail verification?** The manager of the institution approves each new researcher inside ICP. It proves the person really belongs to the institution (an e-mail link only proves they own a mailbox), and it needs no SMTP server or external library.

---

## 10. Run and reset

1. Start Apache and MySQL (XAMPP; MySQL runs on port **3307** on this machine — see `config/config.php`).
2. Import `database/schema.sql`, then `database/seed.sql`.
3. Open `http://localhost/TDW/`.
4. Log in with the demo accounts above.
