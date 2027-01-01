# ARCO — Defense & Presentation Guide

> **ARCO** — Algerian Research & Cooperation Observatory. The MySQL database is called `TDW`, as the assignment requires.
> National platform for tracking international cooperation and research projects across Algerian universities.
> Stack: plain PHP (MVC with class-based views), MySQL/PDO, HTML/CSS/JS, local jQuery. No framework, no Composer, no Node, no autoloader, no `.htaccess`.

---

## 0. The project in 30 seconds

- A **porteur** (project holder, a researcher) records a project idea (an *intention*), turns it into a *draft*, then a *preparation*.
- The platform **never submits to a funder**. "Submit" means the holder **declares** that they submitted externally. ARCO only records and tracks it.
- An **institution** account (a university) sees its projects, approves its new researchers if it chose to, and will create/declare projects itself.
- The **gestionnaire** (the ministry, the client) verifies new institutions and will get the national table, dashboard and map.
- The **admin** has all privileges (users, reference data, later real deletion).
- Role codes follow the professor's vocabulary since Phase B: `porteur`, `institution`, `gestionnaire`, `admin`. Phases 1–5 below were built with the old names (`holder`, `manager`, `ministry`) and are kept as history.
- One `projects` table, **8 statuses**: intention, draft, preparation, submitted, evaluation, accepted, refused, abandoned. Every change is recorded in `project_status_history`.

### Demo accounts

| Username | Password | Role | After login |
|---|---|---|---|
| user | user | porteur (USTHB) | `index.php?page=project&action=index` |
| institution | institution | institution (USTHB) | `index.php?page=institution&action=index` |
| gestionnaire | gestionnaire | gestionnaire (ministry) | `index.php?page=gestionnaire&action=dashboard` |
| admin | admin | admin | `index.php?page=admin&action=dashboard` |

Also in the seed: `ramiots` (the author's own account); `oran1` / `institution` (Oran 1's institution account); `y.saidi` (USTHB) and `n.kaci` (ESI) are **pending** researchers, `f.lounis` (USTHB) is **rejected** — password `user`; `uamb` / `institution` is the contact of the **pending institution** UAMB.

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
app/                 public site, auth and porteur module (controllers, models, views, layouts)
institution/         institution module (controllers, models, views; uses WorkspaceLayout)
gestionnaire/        gestionnaire (ministry) module (controllers, models, views, layouts)
admin/               admin module  (controllers, models, views, layouts)
public/css, js, img  assets (jQuery 3.7.1 in js/vendor)
database/            schema.sql, seed.sql, migrations/ (changes for an existing database)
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
| Privilege escalation | role checked at the start of every action; registration forces the porteur (or institution) role; the form has no role field | controllers |
| Data of another user/institution | ownership/institution always taken from the **session**, never from the request | `Project::findOwned`, `InstitutionController` |
| Silent data loss | no `DELETE` anywhere (deactivate with `is_active`; rejected registrations keep the status `rejected`) | models |
| Fake researchers / institutions | institutional emails only (`blocked_email_domains`); researchers wait for their institution if it validates accounts; institutions wait for the gestionnaire | `AuthController`, `User`, `Institution` |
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

**Goal:** safe login, registration approved by the institution manager, logout. **No e-mail and no library**: everything happens inside ARCO.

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
- **Whitelist array `$entities`** in `ReferenceForm` describes each entity: model, fields, type, required, max length, unique, case, select options, dates, numbers. Nothing outside the array can be read or written.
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

## 7b. Phase B — Alignment with the professor's notes (accounts and roles)

**Goal:** the professor's vocabulary and account rules. Database changes are in `database/migrations/001_prof_notes_alignment.sql` (for an existing database) and already in `schema.sql` / `seed.sql`.

**Roles** (`roles.code`): `porteur` (researcher), `institution` (a university's account), `gestionnaire` (the ministry), `admin`. Each has its home (`Auth::homeFor`) and menu (`WorkspaceLayout::menu`).

**One account state**: `users.account_status` ∈ `pending | active | rejected | disabled`. Only `active` can log in; the login message explains the other states (checked only **after** the password).

**Institutional emails only**: `BlockedEmailDomain::isBlocked($email)` takes the part after `@` and looks it up in `blocked_email_domains` (18 public providers, managed by the admin later). Used by both registrations and by the admin's account form.

**Researcher (porteur) registration** (`auth&action=register`): only **verified, active** institutions are listed (`Institution::findVerifiedActive` re-checks the posted id). Status = `pending` if `institutions.requires_account_validation = 1`, else `active` at once.

**Institution self-registration** (`auth&action=registerInstitution`): `Institution::registerWithContact()` inserts the institution (`verification_status = pending`) **and** its contact account (role `institution`, `pending`) in **one transaction**.

**Gestionnaire verification** (`gestionnaire&action=institutions` → POST `decideInstitution&id=…`): `Institution::decideVerification()` updates the institution (`WHERE id = ? AND verification_status = 'pending'`) and its pending contact account together, in one transaction. Verified → the account becomes `active` and researchers can register with it.

**Institution account** (`institution&action=index`): pending researchers of **its own** institution with Approve / Reject (`User::decideRegistration` — the `WHERE` requires a pending **porteur** of that institution), and the setting "Approve each new researcher / No approval" (`saveSettings`). The institution id always comes from the session.

**Admin**: creates institution or gestionnaire accounts (active at once, institutional email), enables/disables accounts (`active ↔ disabled`), approves pending researchers as a fallback; institutions created in the reference-data screen are verified at once.

**Removed**: project-level validation (`institutions.validation_mode`, `projects.validation_*`).

**Test evidence** (throwaway database + `php -S` + curl): 4 roles × 6 pages matrix (each role reaches only its pages; old `page=manager` / `page=ministry` → 404); gmail and YAHOO.FR refused; pending institution not selectable even with a forged id; USTHB researcher → pending, UFMC1 researcher → active at once; new institution → pending until verified; verify / reject / re-decide / no CSRF / bad decision / other roles (403); institution cannot approve another institution's researcher nor an institution account; settings change takes effect on the next registration; admin cannot create an account with a gmail address or for an unverified institution, nor an admin; disabled account refused at login; audit rows for every decision; zero PHP notices.

**Manual tests (browser, two different browsers or a private window)**: register with `@gmail.com` (refused); register at USTHB → log in as `institution` → approve; log in as `gestionnaire` → Pending institutions → verify UAMB → log in as `uamb`; register a new institution from the login page.

## 7c. Phase C — The complete project lifecycle

**Goal:** every status of the professor's lifecycle, recorded by the holder or by the institution on its behalf, with a complete history. ARCO never decides anything: it records what the funder communicated ("Record the communicated result", "(funder's decision)").

**The transition table** (`ProjectWorkflow::$transitions`, one array):

| From | Allowed to |
|---|---|
| (new) | intention, draft (forms) · submitted / evaluation / accepted / refused (direct declaration) |
| intention | draft (scope asked), abandoned |
| draft | preparation, submitted, abandoned |
| preparation | submitted, abandoned |
| submitted | evaluation, accepted, refused |
| evaluation | accepted, refused |
| accepted, refused, abandoned | nothing (final) |

**`ProjectWorkflow::changeStatus($projectId, $toStatus, $userId, $data)`** — one transaction: lock the row (`FOR UPDATE`) → transition allowed? → user allowed (`canManage`: the holder, or the account of the project's institution)? → required data (`missingFieldsFor`, valid dates, failure reasons, comment) → `UPDATE` → one history row (`on_behalf = 1` if the author is not the holder) → `project_failures` rows (`stage_at_failure` = the old status) → evaluators' comment. Any error = rollback, nothing changes.

**Data required by each change** (`missingFieldsFor` + `applyChange`): title/type/institution/holder always; scope from draft; programme, call, summary from preparation; submission date (not in the future) and the budget when the type requires it, from submitted; date of the funder's decision (not before the submission) for accepted/refused; at least one failure reason for refused and abandoned; a comment for abandoned.

**Direct declaration after the fact** (`ProjectWorkflow::declareProject`): insert as submitted + history NULL → submitted, then one `applyChange()` step to evaluation / accepted / refused — all in **one** transaction, so a refusal without reasons leaves nothing behind.

**Edit lock**: content editable only in intention / draft / preparation, by the holder or the institution. Checked in the controller **and** in the `UPDATE` (`WHERE status IN (…)`).

**Institution** (`institution&action=index`): projects declared in your name + **Acknowledge** (`acknowledge`, scoped `UPDATE`), support requests + **Mark as handled** (`handleNeed`), stalled projects, results not entered yet, all projects with links. It creates projects in its own name (`origin = 'institution'`), assigned to one of its active researchers or to a name + email. The assigned researcher sees the project in "My projects", marked "Created by the institution". In the timeline: "(by the institution, on behalf of the holder)".

**New files**: `app/models/ProjectFailure.php`, `app/models/ProjectEvaluation.php`, `app/views/components/SupportNeedsFieldset.php`, `app/views/components/HolderFieldset.php`. Main changes: `Project.php`, `ProjectController.php` (shared by both roles; new actions `updateStatus`, `addEvaluation`), `ProjectShowView.php`, `DirectDeclarationView.php`, `InstitutionController.php`, `InstitutionHomeView.php`.

**Test evidence** (throwaway database + `php -S` + curl): role matrix (holder and institution reach only their projects; admin and gestionnaire 403); crafted POSTs refused (draft → accepted/evaluation/refused, submitted → abandoned, refused → accepted, abandoned → draft/preparation, unknown status, no CSRF, another holder → 403, another institution → 403); draft → submitted → evaluation → refused with reasons and evaluators' comment; institution records "accepted" on behalf (`on_behalf = 1`); submitted → accepted directly; abandonment needs a reason and a comment, `stage_at_failure = intention`; institution creation for a researcher, for a name + email, refused for another institution's researcher; four direct declarations (refused, evaluation, accepted, and three invalid ones rolled back); support needs handled, re-requested, scoped; acknowledge scoped and one-time; the edit lock refuses GET and crafted POST; two simultaneous submissions write one history row; zero PHP notices.

**Manual tests (browser)**: as `user` open P-2026-002 → Declare the submission → The project is under evaluation → Record the communicated result (refused, tick reasons) and check the history; as `institution` → New project → choose the researcher → log in as `user` and find it marked "Created by the institution"; as `institution` → Acknowledge, Mark as handled; as `user` → New intention → Record that the project is abandoned.

## 7d. Phase D — Documents and partners

**Partners.** `Partner::normalize()` turns "  LUND   University. " into `lund university` (lower case, no accents, punctuation → space, single spaces). The table has `UNIQUE (name_normalized, country_id)`, so the same partner can exist only once per country. `findOrCreate()` looks the normalized name up first, inserts only if it is new, and if two people create it at the same moment the UNIQUE key refuses the second insert and the existing row is used.

**Autocomplete** (`public/js/partners.js`): typing ≥ 2 letters calls `index.php?page=partner&action=search&q=…` (GET, JSON, any logged-in user); suggestions are built with `.text()` (no HTML injection). Picking one fills a hidden `partner_id`; otherwise the server finds or creates the partner from the typed name and country. The server re-checks everything (`Partner::checkInput`: name, active country, type, role, website starting with http(s)).

**Linking** (`project&action=addPartner` / `removePartner`): holder or institution, only while the content is editable; role coordinator / partner / associate; a partner already in the project is refused. Removing deletes the link only.

**Rule now enforced**: an international project needs at least one partner to be declared submitted (`missingFieldsFor` → "At least one partner"). The direct declaration form has three partner rows, linked inside the same transaction as the declaration (a refused declaration leaves no new partner behind).

**Directory and partner page** (`page=partner`): filters name / country / continent / type (GET, each value checked against a whitelist or the database); counts per partner: projects, submitted (submitted or later), accepted, Algerian institutions. The partner page lists the institutions involved and the projects **the user may read** (`Project::readScope`: holder → own projects, institution → its projects, gestionnaire / admin → all).

**Documents** (`page=document`): `upload` checks role + project access (`findAccessible`), CSRF, the type allowed at this stage (`ProjectDocument::typesAllowedFor`: everything while editable, evaluation reports from submitted on, nothing when abandoned), then `checkFile`: upload error, ≤ 10 MB, extension in the whitelist, MIME read from the content by `finfo` must match the extension. The file is moved to `uploads/<32 random hex>.<ext>`; the original name is kept only in the database. `download` finds the document **through its project's read scope**, re-checks the stored name's shape, then sends it with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`. `archive` = `is_archived = 1`, never deleted.

**New files**: `app/models/Partner.php`, `app/models/ProjectDocument.php`, `app/controllers/PartnerController.php`, `app/controllers/DocumentController.php`, `app/views/partners/PartnerDirectoryView.php`, `PartnerShowView.php`, `app/views/components/PartnerFields.php`, `public/js/partners.js`, `uploads/` (empty `index.html` + 3 demo PDFs for the seed).

**Test evidence** (throwaway database + `php -S` + curl): "lund university " then "  LUND   University. " for Sweden → still 6 partners, the second is refused as already linked; same name in Canada → a new partner; "Université Paris–Saclay!" = "UNIVERSITE paris saclay"; invalid country / website `javascript:` / role / type / punctuation-only name / unknown id refused; link removal scoped to the project; locked project refused; other institution's project 403. Partner gate: international draft without partner cannot be submitted, with one it can; national needs none; direct declaration with a typed "lund university " + a new partner → 1 new partner only, history NULL → submitted → accepted. Documents: download matrix (researcher of another institution → **403**; gestionnaire / admin → 200; anonymous → login); bytes and headers checked; PDF and DOCX accepted; PHP code named `.pdf`, `.php`, 11 MB, no file, bad kind, no CSRF refused; proposal on a submitted project refused, evaluation report accepted; abandoned project refused; archive scoped and one-time; `uploads/` shows an empty page; a `<script>` partner name is escaped; zero PHP notices.

**Manual tests (browser)**: as `user` open P-2026-002 → Partners → type "lund" → pick Lund University → Add; type "lund university " for Sweden without picking → "already in the project"; upload a PDF, download it, archive it. As `k.haddad` try `index.php?page=document&action=download&id=2` → access denied. Menu → Partners → filter Europe → Lund University.

---

## 7e. Phase E — National consultation, archiving and real deletion

**National table** (`page=consult`, `ConsultationController` + `ConsultationView` + `public/js/consultation.js`), for the gestionnaire, the admin and the institution. All the SQL is in `Project::searchNational($filters, $page)`:
- **Search** `q` over title, institution name and acronym, holder name, programme acronym and name, with `LOWER(col) LIKE LOWER(?)` (the `%` and `_` the user types are escaped).
- **Filters**, combined with `AND`: type, status, region, institution, programme, year from / to (year of the call, or the creation year when there is no call), and result (accepted / refused / pending = submitted or under evaluation). Every value is checked against a whitelist or the database before it reaches the query; an unknown value is ignored.
- **Open calls first**: `ORDER BY CASE WHEN c.close_date >= CURDATE() THEN 0 WHEN no call THEN 1 ELSE 2 END, close_date`. The closed calls **of previous years** are hidden unless "Show the closed calls of previous years" is ticked.
- **Ajax**: changing a filter (or typing, after 300 ms) calls `consult&action=rows` (GET, JSON). The rows are built with `.text()`, the pager is rebuilt, and `history.replaceState` writes the filters into the address bar, so the URL can be bookmarked and reloaded. Without JavaScript the same form works as a normal GET with a link for each page (20 rows per page, `LIMIT 20 OFFSET n` with a validated integer).
- **Institution scope**: for the institution, `institution_id` is **forced from the session**; the region, institution and archived filters are not even read. A typed `institution_id=3` in the URL changes nothing.

**Detail page** (`consult&action=show`): the gestionnaire and the admin see the same `ProjectShowView` as the holder, in read-only mode (history with comments, failure reasons, evaluator comments, partners, documents, support needs), plus the archive / restore buttons. The institution is redirected to its own project page.

**Archiving** (`consult&action=archive` / `restore`, POST + CSRF, gestionnaire and admin): `is_archived = 1, archived_by, archived_at`, written to `audit_log`. An archived project leaves **every working list** (My projects, the institution's lists, the national table unless "Archived projects" is chosen). The holder and the institution can no longer open, change or download it: `Project::findAccessible` and `Project::readScope` add `p.is_archived = 0` for them. It **still counts in the statistics** (`AdminStats` counts every project).

**Real deletion** (`admin&action=deleteProject`, admin only): only for an archived project, and only if the admin retypes its reference (`hash_equals`). `Project::deleteArchived` opens a transaction, locks the project (`FOR UPDATE`), copies the project and all its dependent rows into a JSON **snapshot written to `audit_log`**, deletes the dependent rows (history, failures, support needs, partner links, evaluations, documents) then the project, and commits. Files are removed from `uploads/` **after** the commit, so a failed commit loses no file. Partners themselves stay: they belong to other projects too.

**New files**: `app/controllers/ConsultationController.php`, `app/views/consultation/ConsultationView.php`, `public/js/consultation.js`. Changed: `Project.php` (search, archive, restore, deleteArchived, scopes), `ProjectShowView.php` (read-only mode + danger zone), `AdminController::deleteProject`, `Controller::layoutForRole`, Router, menus, CSS (filter grid, pager, `.btn-danger`), seed (P-2026-009 archived + its audit row).

**Test evidence** (throwaway database + `php -S` + curl), compared with counts made by hand on the seed:
- Access: gestionnaire / admin / institution 200, researcher 403, anonymous redirected to the login.
- Filters: `q=LUND` → 1 (case-insensitive), `q=haddad` → 2, `q=erasmus` → 3, `q=100%` and `q=_` → 0 (wildcards escaped); type 1 → 4, result pending → 2, region 1 → 3, years 2027+ → 2; three-filter combinations → the expected row; `status=bogus`, `type_id=abc`, `result=x` ignored.
- Closed calls: with call 1 moved to 2025, P-2026-002 and P-2026-006 disappear (8 → 6) and come back when the box is ticked.
- Pagination: with 28 rows → 20 + 8; `p=abc` and `p=-4` → page 1.
- Institution: sees only its 2 projects, even with `institution_id=3`, `region_id=2` or `archived=1` in the URL.
- Archiving: researcher, institution, no CSRF and GET refused; archiving twice refused. After archiving, P-2026-002 leaves My projects, the institution dashboard and the national table; the holder and the institution get 403 on its page, its documents, upload and status change; gestionnaire / admin still download. Restore clears the three columns. Every archive and restore is in `audit_log`.
- Deletion: a non-archived project, a wrong reference (`p-2026-005` in lower case), an empty reference, the gestionnaire, the researcher and a missing CSRF token are all refused, with nothing deleted. With the right reference, every dependent row and the file are gone and the snapshot is in `audit_log`. P-2026-007 (failures + evaluations + partner) was also deleted cleanly; the partners table was unchanged.
- `<script>` in a title is escaped; filters are kept in the form; Phase C/D pages unchanged; zero PHP notices.

**Manual tests (browser)**: as `gestionnaire` → National table → type "lund", then choose Status = Submitted (the table changes without reloading, the URL changes) → open P-2026-004 → Archive this project → it disappears from the list; choose "Archived projects" → it is there → Restore. As `admin` → Projects → Archived projects → P-2026-009 → Delete permanently → type a wrong reference (refused), then `P-2026-009` → deleted. As `institution` → Search projects → only USTHB projects.

---
## 7f. Phase F — Dashboard and analysis

**Page** `index.php?page=stats` (`StatisticsController` → `Statistics` model → `StatisticsView` + `ChartView`). The gestionnaire and the admin see national figures; the institution sees the same page limited to **its own institution** (id forced from the session, institution and region filters not even read). Filters: year from / to (call year, else creation year), institution, region, programme, type; a plain GET form, values checked against the database or a range.

**`Statistics` model** (read-only, all the aggregate SQL). One private `where($filters)` builds the condition (columns written in the code, values bound with `?`); every public method adds its own joins. Each figure is labelled:
- **snapshot** = the current `projects.status`;
- **flow** = read in `project_status_history`.
Archived projects are included (archiving hides, it does not erase).

| KPI | How it is computed |
|---|---|
| Intentions now / ever | `status = 'intention'` / projects with a history row `to_status = 'intention'` |
| Drafts and in preparation | `status IN (draft, preparation)` |
| Not submitted | abandoned whose abandonment row has `from_status` draft / preparation + stalled drafts (call closed) |
| Intentions not realised | abandoned from intention + stalled intentions |
| Submitted / awaiting / accepted / refused | `status IN (...)` |
| Intention → submission | among projects whose **first** history row is an intention, the share now submitted or later (direct declarations start at "submitted", so they are out of both sides) |
| Acceptance rate | accepted / (accepted + refused); "—" when nothing was decided yet |

Charts: **pipeline** (funnel, flow: projects that reached at least each stage, from the highest stage in their history), **pie of current statuses**, **line of submissions per year** (year of the submission date), **bars** for programme / institution / region / type / year / origin and partners per Algerian region. Tables: partners per country, most active partners and institutions, failure causes ranked and split by stage (idea not realised / not submitted / refused), programme × cause and institution × cause, support needs by type and institution (still open), latest evaluator recommendations.

**`ChartView`** draws SVG by hand: a bar is a `<rect>` whose width is value / max × 360 px; a pie slice is an SVG arc path computed with `cos` / `sin` (a single 100 % slice is a `<circle>`, an arc cannot draw a full turn); the line is a `<polyline>`; the funnel is centred bars. Colours are CSS classes, so the status colours are the badges' colours. Every label goes through `e()`.

**Bug found by the hand count**: in the programme × cause table, `GROUP BY label` grouped by the column `failure_reasons.label` instead of my alias (MySQL prefers a column name to an alias in GROUP BY). The alias is now `dim`.

**Counts checked by hand on the seed (11 projects, 1 archived)**: statuses 1 intention, 1 draft, 1 preparation, 1 submitted, 1 evaluation, 2 accepted, 2 refused, 2 abandoned. Intentions now / ever 1 / 6 (P1, P2, P5, P7, P9, P11). Drafts + preparation 2. Not submitted 2 (P8 abandoned as draft + P2 stalled: KA171 2026 call closed). Not realised 1 (P9). Submitted 6, awaiting 2. Intention → submission 3 / 6 = 50 % (P5, P7, P11). Acceptance 2 / 4 = 50 %. Pipeline 11 → 9 → 7 → 6 → 2. Submissions per year 2025: 2, 2026: 4. By programme PRIMA 4, KA171 3, CBHE / Tassili / PRFU / none 1. By region Centre 5, East / South / West 2. Origin porteur 9, institution 2. Partners per region Centre 3, South 2, East 1, West 1. Tunis El Manar 3 projects, Lund 2 (1 accepted), Granada 2. Causes: missing partners 2 (1 idea not realised, 1 refused); budget, deadline, evaluation criteria, scientific quality 1 each. Support: partner search 2, budget estimate 1, proposal writing 1. Recommendations: P-2026-007, then P-2024-011. **USTHB only**: 3 projects, intentions 0 / 2, not submitted 1, submitted 2, acceptance 100 %, pipeline 3 → 3 → 2 → 2 → 1. **2025 only**: P-2025-010 and P-2024-011. **PRIMA + research + East**: P-2026-003 and P-2026-007. Every figure matched.

**Other tests**: gestionnaire / admin / institution 200, researcher 403, anonymous → login; the institution stays on its 3 projects with `institution_id=3&region_id=2` in the URL and sees no institution / region comparison; invalid filter values ignored; `<script>` in a programme acronym and `<b>` in a partner name escaped; Phase E lists unchanged by default (8 rows, the 2025 projects appear with "Show the closed calls of previous years"); zero PHP notices.

**Manual tests (browser)**: as `gestionnaire` → Statistics → check the tiles, the funnel and the pie; choose Programme = PRIMA → Apply (URL keeps the filter); Year from 2025 to 2025. As `institution` → Statistics → only USTHB figures; type `&institution_id=3` in the URL → nothing changes. As `admin` → Dashboard → "Open the full dashboard and analysis".

---
## 7g. Phase G — World map of partners

**Page** `index.php?page=map` (menu "Map", every logged-in user). PHP (`MapController::index` → `MapView`) prints only the frame: the filter form, the continent buttons, an empty `<div id="map">` and the side panel. `public/js/map.js` does the rest with **Leaflet** (local copy, `public/js/vendor/leaflet.js`) and the OpenStreetMap tiles.

**Two JSON endpoints** (GET, read-only, so no CSRF token; logged-in users only, otherwise 403 JSON):
- `map&action=countries&<filters>` → one row per partner country: ISO2, name, continent, lat / lng, number of partners, number of projects. `map.js` draws an `L.circleMarker` per country, with radius `8 + 6 × √projects` (the area grows with the count), and a tooltip built with `textContent`.
- `map&action=country&iso2=SE&<filters>` → the side panel: partners (link to the partner page), Algerian institutions involved, shared projects. `iso2` must be two capital letters and exist in `countries`, otherwise 404.

**Filters** (same checks as the other forms): programme, Algerian institution, period (call year, else creation year), projects all / submitted or later / accepted. Changing one reloads the circles without reloading the page, and `history.replaceState` keeps them in the URL.

**Continent buttons**: fixed bounds in `map.js` (`Europe: [[34, -25], [71, 45]]`, …), `map.fitBounds(bounds)`.

**Who sees what**: the counts are national, like the partner directory; the **list of shared projects** goes through `Project::readScope` (the holder sees only theirs, the institution its own, the gestionnaire / admin all). Each project link goes to the page that user may open: `consult&action=show` for the gestionnaire / admin, `project&action=show` for the others.

**Model** `PartnerMap` (read-only): `countries`, `findCountry`, `partnersOf`, `institutionsOf`, `projectsOf`; one private `where($filters)` as in `Statistics`.

**Demo path**: Map → **Europe** → click **Sweden** → panel: Lund University (2 projects, 1 accepted), ESI and USTHB, projects P-2026-004 and P-2025-010 → click **Lund University** (partner page) or a project → its page.

**Test evidence** (throwaway database + `php -S` + curl), compared with counts by hand:
- Markers: France 1 / 1, Portugal 1 / 1, Spain 1 / 2, Sweden 1 / 2, Tunisia 1 / 3 (partners / projects); Canada has a partner but no project, so no marker.
- Filters: accepted → Portugal, Sweden; PRIMA → Spain 1, Tunisia 3; USTHB → France, Spain, Sweden; 2025 → Spain, Sweden, Tunisia. Invalid values ignored.
- Sweden panel:
  - gestionnaire / admin: both projects, linked to the consultation page;
  - institution and `user`: only P-2025-010, linked to the project page;
  - `k.haddad`: no project.
- Every link on the path returns 200. `iso2=XX`, `se` and an injection attempt → 404; anonymous → login / 403 JSON.
- A partner named `<img src=x onerror=…>` is returned as data and inserted with `.text()`.
- The Leaflet files are served and match the official SRI hashes; `map.js` parses; zero PHP notices.

**Manual tests (browser, needs internet for the tiles)**: as `gestionnaire` → Map → Europe → Sweden → Lund University → a project. Choose "Accepted" → only Portugal and Sweden remain. As `user` → Map → Sweden → only P-2025-010.

---
## 7h. Phase H — Admin completeness, final checks, compliance and demo

**Real deletion of unused rows** (admin only). `Model::deleteIfUnused($id)` runs `DELETE … WHERE id = ?` inside `try / catch`. Every reference between tables is a foreign key with `ON DELETE RESTRICT`, so if the row is used anywhere MySQL refuses with error 23000 and the method returns `false`. The admin then sees "used by other data, deactivate it instead". Used by:
- `ReferenceController::deleteRow` (Ajax, POST + CSRF): reference rows, including blocked domains;
- `AdminUserController::deleteUser` (POST + CSRF): accounts; never one's own; the password hash is removed from the audit copy.
The deleted row is written to `audit_log`. With `deleteProject` (Phase E), these are the **only** DELETE statements of the application, besides removing a partner link while a project is editable.

**Blocked email domains**: one more entry in the `ReferenceForm::$entities` whitelist, so the generic Ajax screen handles it. The domain is lower-cased and must match `^[a-z0-9-]+(\.[a-z0-9-]+)+$`. A domain added here is refused at registration at once.

**Site contents** (`page=content`, `ContentController` + `SiteContentsView`): one form per block (4 slides + introduction text). For a slide, an optional new image:
- extension in {jpg, jpeg, png, webp}, at most 2 MB;
- `finfo` must read the same type from the content, and `getimagesize` must succeed;
- SVG is refused because it can carry JavaScript.
The file gets a random name in `public/img/carousel/uploads/`. The old image is removed only if it was itself uploaded there, never the seed's placeholders. Each save is audited.

**Audit log** (`page=audit`, `AuditController` + `AuditLogView`): read-only, newest first, 50 per page. Filters: action, data, author; each value must be one that exists in the log. The action filter is called `filter_action` because `action` is the router's parameter. Long JSON (for example the snapshot of a deleted project) is folded in a `<details>`. On-behalf status changes now also write a `status_on_behalf` row.

**Partner directory**: programme, Algerian institution and period filters (PDF §6). The conditions are on the joined projects, so only partners with a matching project remain and their counts cover those projects.

**Final checks on a fresh import**:
- collation query on `information_schema` (database, tables, columns): only `utf8mb4_bin`, only InnoDB;
- every foreign key is `RESTRICT`;
- rows per table: 3 to 32;
- the 4 demo accounts are active.

**Documents**: `docs/COMPLIANCE.md` (every PDF requirement and professor's note → file → how to show it) and `docs/DEMO.md` (10-minute demo script).

**Test evidence**:
- Access: every new screen is admin only (gestionnaire / institution / researcher 403, anonymous → login).
- Blocked domains: `Mail.COM` → saved as `mail.com`; `gmail.com` duplicate, `@x.com` and `localhost` refused; registering `t.person@mail.com` then refused.
- Deletion of reference rows: an unused domain and an unused support type deleted; region *Centre* and country *Canada* (used) refused; unknown data set, GET, no CSRF and gestionnaire refused.
- Deletion of accounts: `y.saidi` (unused) deleted, no password hash in the audit copy; `user` (used) refused; own account refused.
- Carousel: a PNG replaced slide 1 and the landing page showed it at once; a second upload removed the first uploaded file; SVG, PHP code named `.png`, 2.2 MB file and empty title refused; an image sent with the introduction block is ignored; `<b>` / `<img onerror>` in titles escaped.
- Audit log: institution creating a project for `user` → `status_on_behalf` row; filters and pagination (77 rows → 50 + 27).
- Partner filters: PRIMA → Tunis El Manar 3, Granada 1; USTHB → Lund, Paris-Saclay, Granada; 2025 → Lund, Granada, Tunis El Manar.
- Earlier phases unchanged; zero PHP notices.

**Manual tests (browser)**: as `admin`:
- Reference data → Blocked email domains → add `mail.com`, then delete it.
- Regions → Delete *Centre* (refused).
- Users → Delete `n.kaci` (pending, unused).
- Site contents → replace slide 1 with a JPG → see the landing page.
- Audit log → filter "delete user".

### Phase U, step 1: Bootstrap, theme and layouts

**Files.** `public/vendor/bootstrap/` (5.3.3, hashes checked); `public/css/theme.css` (tokens) and `app.css` (shared components) replace `global`, `layout`, `workspace`, `forms`, `tables`; `dashboard.css` and `responsive.css` rewritten on the tokens; `ThemeToggle` component; `Layout::head()` and `Layout::scripts()` shared by the three layouts; `app.js` (toggle, `showToast()`); `StatusBadge` prints `status-chip status-<status>`; name ARCO.

**Load order.** Bootstrap → `theme` → `app` → page file(s) → `responsive`; scripts: jQuery → Bootstrap bundle → `app.js` → page scripts.

**How the theme overrides Bootstrap.** Bootstrap reads its own variables (`--bs-body-bg`, `--bs-btn-bg`...). `theme.css` defines our tokens twice (`[data-bs-theme=light]`, `[data-bs-theme=dark]`) and gives Bootstrap's variables our values; `app.css` (loaded after Bootstrap) sets the button, modal and toast variables. No Sass, no Node.

**How the toggle works.**
1. The 8-line script at the top of `<head>` reads `localStorage.theme`; if it is neither `light` nor `dark` it asks `matchMedia('(prefers-color-scheme: dark)')`; then it sets `data-bs-theme` on `<html>`, before any CSS is painted (no flash).
2. The button has both icons; CSS shows the moon in light mode and the sun in dark mode.
3. On click, `app.js` flips the attribute, saves the choice (inside `try/catch`: storage can be blocked) and updates `aria-pressed` / `aria-label`.

**Tests.** 50 pages × 5 roles return 200, every linked CSS/JS file exists, zero PHP notices; headless Chrome screenshots at 1280 and 375 px (in a 375 px iframe: Chrome cannot make a narrower window) in light and dark; the toggle switches and the choice survives a reload, even against the system setting; the navbar button opens the menu; Ajax endpoints unchanged.

### Phase U, step 2: landing page

`HomeView` follows the mockup: centred hero (headline `clamp()` 44–72 px), the carousel, a grey lifecycle band with the 8 status chips (the same `StatusBadge` component as the workspace), the about band (dynamic `home_intro` + 3 soft cards), the platform band, the call to action. `landing.css` defines the 4 slide colours as tokens per theme.

**Carousel, without JavaScript.** Each slide is absolutely positioned on top of the others with `opacity: 0`; one keyframe animation of 16 s fades a slide in (0 → 5%), keeps it (until 25%), fades it out (30%). The 4 slides use the same animation with delays 0, 4, 8, 12 s, so exactly one is visible at a time. The thin bars use a second animation that fills during the same 4 s. With `prefers-reduced-motion`, animations are off and only slide 1 is shown. Texts and images come from `site_contents` (admin → Site contents).

**Tests.** Headless Chrome at 1280, 768 and 375 px in light and dark, and with reduced motion forced; all 50 pages still 200, zero PHP notices. The public footer shows Login / Create an account to guests only.

### Phase U, step 3: login and registration

The 4 public account pages (login, researcher registration, institution registration, "registration received") share `AuthLayout`, so one layout and one file (`auth.css`) restyle them all; the views did not change.
- Left: a tonal panel (`--app-accent-soft`) with the name, the headline and a small inline SVG of the 5 lifecycle steps. Inline, not an `<img>`, because only inline SVG can use `currentColor` and follow the theme.
- Right: the form, centred, 420 px wide; the theme toggle sits in the top-right corner; the submit button is full width.
- Password fields reserve room for the Show button with a CSS variable, `--field-pad-right`, read by the shared field rule in `app.css`.
- The field border is also a variable, `--field-border`: a row in error sets it to red, a focused field to blue. Before, the shared field selector was more specific than the error rule, so the red border never showed.
- Below 800 px the panel becomes a short header (name + headline) above the form.
- The temporary old colour names in `theme.css` are gone; a search shows no CSS uses them.

**Tests.** Headless Chrome, light and dark, 1280 px and 375 px: login, login with a wrong password, registration with every field in error, institution registration, registration received. All 50 pages still 200, zero PHP notices.

### Phase U, step 4: My projects

- Page head: a grey context line ("Project holder workspace"), the title, and the 3 actions on the right; the main one (New intention) is the filled button, last.
- 4 tiles instead of 8: each adds up some statuses (`$tiles` in `MyProjectsView`). The table chip still gives the exact status.
- Table: first column = title + a grey line (reference · type · "Created by the institution"), then programme ("Not chosen" if none), status chip, date, next step on the right. Finished projects only offer a quieter "View".
- On narrow screens the table keeps its columns and scrolls sideways (the title column keeps 260 px, dates and links do not wrap).
- Under the table: "A project stays editable until its submission is declared", which matches `ProjectWorkflow::isEditable()`.

**Browser cache.** After the restyle, a browser could keep the old CSS/JS/images (Apache sends no cache rule), so the landing looked unstyled and the theme button did nothing. Now every file is linked through `asset()`, which adds the file's last-modified time: `app.css?v=1798678692`. A changed file gets a new URL, so the browser downloads it.

**Tests.** Headless Chrome at 1280, 768 and 375 px, light and dark, two researchers; the live XAMPP page checked with a fresh browser (theme button switches, hero centred). All 50 pages 200, zero PHP notices.

### Phase U, step 5: project forms

No mockup shows the forms, so they follow the pages already done. Only classes and the page head changed: the field names, the checks and the routes are the same.
- `ProjectFormView::renderHead()` prints "← Back", the title and one sentence; `IntentionFormView` and `DirectDeclarationView` extend `ProjectFormView` and reuse it.
- Each section (`fieldset`) is a white card; its `legend` is floated so it is drawn inside the card as a title.
- `.form-grid` puts two short fields side by side (type + scope, programme + call, submission date + reference, partner details); one column below 560 px.
- The "To move to the next stage" list is an `<aside>` in a CSS grid next to the form, and stays visible while scrolling (`position: sticky`). It comes first in the HTML, so on a phone it is shown above the form.
- Support needs: the details box is hidden until the box is ticked, with CSS only (`input:not(:checked) ~ .need-comment`). The server already keeps a comment only for a ticked need.
- A section in error (partners) gets a thin red outline; before, the rule set a border on a fieldset that has none.

**Tests.** Headless Chrome, light and dark, 1280 and 375 px: edit a draft, new intention, the institution's new project (holder fields), direct declaration sent empty (every error shown). An intention saved through the new form keeps its need and comment. All 50 pages 200, zero PHP notices.

### Phase U, step 6: project page

`ProjectShowView` follows the mockup. The rules did not move: which buttons and forms appear still depends on the status (`ProjectWorkflow::canMove()`, `isEditable()`, `isDeclared()`), and the server checks everything again.
- Head: "← Back", a context line (reference · type · scope · created by the institution), the title, the status chip with a short note ("Funder's decision", "Result expected from the funder"), and the buttons on the right.
- Buttons by status: editable project → Record the abandonment, Move to preparation, Edit; declared → Add evaluators' feedback, Update the status; abandoned → none; gestionnaire/admin → Archive, or Restore / Delete permanently.
- Modals: a button with `data-bs-toggle="modal" data-bs-target="#status-modal"` opens the matching `<div class="modal">`; Bootstrap's JavaScript (already loaded) does the opening, the closing and the keyboard focus. Inside is the same `<form method="post">` as before. `openModal()` / `closeModal()` print the frame so each modal only writes its fields.
- Left column: next-step panels (convert, readiness, declare the submission) at the top, then the sections, each with a small grey uppercase title (`.section-label`) above a white card. Partners, documents, support, reasons and feedback are rows (`.list-row`): text on the left, role/status/button on the right.
- Right column: the history, newest first (`array_reverse`). Each step sets `style="--dot: var(--status-accepted-dot)"` and the CSS draws the dot with `background: var(--dot)`: one rule for all 8 colours.
- Below 960 px the history goes under the sections.

**Tests.** Headless Chrome, light and dark, 1280 and 375 px: draft, preparation, under evaluation (with the modal open), refused, an archived project seen by the admin. A modal opens on click (checked in the browser), and an abandonment posted with the modal's fields is saved. All 50 pages 200, zero PHP notices.

### Phase U, step 7: admin reference screens and menu

- **Reference data** (`ReferenceView` + `public/js/admin.js`): page head like the other pages, the tabs as pills, a section head with "Add a record". The form is now inside a Bootstrap modal: `bootstrap.Modal.getOrCreateInstance(...)` gives the modal object, `modal.show()` opens it for a new or edited record, `modal.hide()` closes it after a successful save. The cursor goes to the first field on `shown.bs.modal`.
- Messages: `showMessage()` now calls `showToast(text, isError)` from `app.js` (a Bootstrap toast, text inserted with `.text()`). A refused save keeps the modal open with the error under the field and a red toast.
- Nothing changed on the server: same `list`, `save`, `toggleActive`, `deleteRow` JSON actions, same CSRF token, same checks.
- **Admin menu**: 10 entries did not fit on one line. A menu entry can now be a group (`label => array(label => target, ...)`); `WorkspaceLayout::header()` prints a group as a Bootstrap dropdown (`data-bs-toggle="dropdown"`). The admin's group is "Manage": Users, Reference data, Site contents, Audit log. On a phone it opens inside the collapsed menu.
- **Landing**: sections now follow the menu order (About, The Platform, Project Lifecycle).

**Tests.** In a real browser (a test page served on the same address, logged in as admin): the list loads, an empty save shows the field error and a red toast, a valid save closes the modal, shows "Record created." and reloads the table, Deactivate shows a toast and the Inactive chip, Edit opens the modal with the values. Dropdown checked open on desktop and inside the phone menu. All 50 pages 200, zero PHP notices.

### Phase U, step 8: the remaining screens

No mockup covers these screens, so they reuse the components of the four approved ones. Only the HTML of the views and `consultation.js` changed; controllers, models, routes and SQL are untouched.

- **Same page head everywhere**: a grey context line ("Ministry", "Administration", "Institution workspace · USTHB", "International cooperation"), the title, one sentence that explains the page, buttons on the right with the main one last.
- **Tables**: the first column shows the title with a grey details line under it (`.cell-title` + `.cell-meta`); related values share one cell (programme + call on the national table, contact name + email on pending institutions); counts are right-aligned (`.col-num`); row buttons sit side by side on the right (`.row-actions`).
- **National table**: `consultation.js` builds each Ajax row with the same structure as the server (helper `twoLineCell()`), so a filtered table looks exactly like the first one. The total and the pager are now in one line under the table (`.table-foot`).
- **Ministry home**: the tools as four cards (`.link-cards`, 2 per row, 1 on phones); the partner directory card was added.
- **Institution home**: 8 status tiles, then each list is a section with a one-line explanation (`.section-help`).
- **Users**: the account state is a chip (`.state-chip.state-pending`, `state-rejected`, `state-disabled`; active keeps the green). `.btn-small` is 36 px high (normal buttons keep the 44 px touch size), so Reject, Approve and Delete fit on one line.
- **New CSS** in `app.css`: `.link-cards`, `.row-actions`, `.table-foot`, `.col-num`, `.col-side`, `.section-help`, the account state chips; one line in `responsive.css` (link cards in one column on phones).

**Tests.** Screenshots at 1280 px (light and dark) and 375 px of the ministry home, admin dashboard, pending institutions, institution home, national table, partner directory and partner page, map, statistics, users, user form, site contents and audit log. National table in a real browser: typing "Lund" gives 1 row through Ajax with the same cells as the server; clearing it gives the 8 rows back. All 50 pages 200, zero PHP notices.

### Long files split (professor's second notes, R3)

**Why.** The professor dislikes files too long to explain. The four files over 700 lines became classes with one job each. The code was moved, not rewritten: same SQL, same checks, same messages.

| Before | Now | What each one does |
|---|---|---|
| `ProjectController` (936 lines) | `ProjectBaseController` (78) | the checks every project action starts with: logged in, right role, project accessible to this account, POST, CSRF |
| | `ProjectForm` (290, `app/forms/`) | reads what was posted, cleans it, validates it (`validate()`), dropdown contents (`options()`); never writes to the database |
| | `ProjectController` (441) | list, project page, create (intention, draft, direct declaration), edit |
| | `ProjectStatusController` (122) | convert, updateStatus, addEvaluation |
| | `ProjectPartnerController` (57) | addPartner, removePartner |
| `Project` model (741) | `Project` (375) | the projects table: reading (access rules inside the queries), create, edit, archive, real deletion |
| | `ProjectWorkflow` (387) | the life cycle: transition table, `isEditable`, `canMove`, `missingFieldsFor`, and the only code that changes a status (`changeStatus`, `declareProject`) |
| `ProjectShowView` (770) | `ProjectShowView` (282) | head of the page, its buttons, the "next step" panels |
| | `ProjectSections` (301) | information, summary, partners, documents, support, failures, feedback, history |
| | `ProjectModals` (204) | the windows: abandon, update the status, feedback, archive, delete |
| `AdminController` (715) | `AdminController` (68) | dashboard, real deletion of a project |
| | `ReferenceController` (198) | reference-data screen and its Ajax endpoints (list, save, toggleActive, deleteRow) |
| | `ReferenceForm` (260, `admin/forms/`) | the whitelist of reference tables and the checking of a posted row |
| | `AdminUserController` (244) | accounts: list, create, activate / deactivate, decide a registration, delete |

**URLs did not change.** The Router still maps a page to its controller; a short list says which actions of a page belong to a second controller of the same module:

```php
private static $actionControllers = array(
    'project' => array('updateStatus' => 'ProjectStatusController', 'addPartner' => 'ProjectPartnerController', ...),
    'admin'   => array('list' => 'ReferenceController', 'users' => 'AdminUserController', ...),
);
```

So `index.php?page=project&action=updateStatus&id=5` still works, and every form and Ajax call kept its address. Helpers are `protected` / `private`, so the URL still cannot reach them (`page=project&action=requireCsrf` → 404).

**Reuse.** The three project controllers inherit the same checks from `ProjectBaseController` (written once), and each gets a `ProjectForm` in `$this->form`. The view parts follow the component style of the project (`StatusBadge::render()`): static functions, values printed with `e()`.

**Tests.** 50 pages 200, zero PHP notices; all write paths through the forms (same 16-step script as R1, plus reference data through Ajax and an admin decision on a registration); rollback test; browser tests of the project page windows and the confirmation window (researcher, institution, admin); page sweep with no JavaScript error for the three roles; helper names still 404 from the URL.

### Database access: reusable functions, one connection per query, bindParam (professor's second notes)

**What the professor asked.** Reusable functions; connect and disconnect each time; "biparameter" (PDO `bindParam`); the SQL in functions of the models.

**`core/Database.php`.** Two functions: `connect()` returns a new PDO connection (errors become exceptions, rows as `column => value`, real prepared statements on the MySQL side); `disconnect(&$pdo)` sets the variable to `null`, and PDO closes the connection when nothing points to it any more.

**`core/Model.php`: the five reusable functions.** Every model method only writes its SQL and calls one of them:

| Function | For | Returns |
|---|---|---|
| `select($sql, $params)` | a list | all rows |
| `selectOne($sql, $params)` | one record | the row or `null` |
| `selectValue($sql, $params)` | a count, one column | the value or `null` |
| `run($sql, $params)` | UPDATE / DELETE / INSERT | number of rows changed |
| `insertRow($sql, $params)` | INSERT | the new id |

All five go through one private function, `query()`: **connect → prepare → bindParam each value → execute → read the result → disconnect** (the disconnect is in `finally`, so it happens even after an SQL error). Example:

```php
// Role.php
public function findByCode($code)
{
    return $this->selectOne('SELECT * FROM roles WHERE code = ?', array($code));
}
```

**bindParam.** `bindAll()` binds the 1st value to the 1st `?`, the 2nd to the 2nd, and so on, with its type: an integer as `PDO::PARAM_INT`, `null` as `PDO::PARAM_NULL`, everything else as text. The values never enter the SQL text, which is what stops SQL injection. `bindParam()` binds a *variable* (by reference), so it is given `$params[$i]`, which stays alive until `execute()`.

**Transactions: why one connection is passed along.** A transaction belongs to one connection. If each query of a status change opened its own connection: the history row would not be part of the transaction (no rollback), and a second connection would wait on the row the first one locked (`FOR UPDATE`). So the method that starts a transaction does:

```php
$pdo = $this->connect();
$pdo->beginTransaction();
try {
    $this->run('UPDATE projects SET ... WHERE id = ?', $values, $pdo);     // same connection
    $history->add($projectId, $from, $to, $userId, $onBehalf, $note, $pdo); // other model, same connection
    $pdo->commit();
    $this->disconnect($pdo);
} catch (Exception $e) {
    $pdo->rollBack();
    $this->disconnect($pdo);
    throw $e;
}
```

The functions take this connection as an optional last argument: given, they use it and do not close it; not given, they open and close their own. Transactions: create an intention/draft, declare a project, edit, change status (`Project`), delete an archived project, register a university with its account, verify a university (`Institution`). Example of why it matters: declaring an international project links its partner, then checks "an international project needs a partner"; that count must run on the transaction's connection, because the new link is not committed yet and another connection would not see it.

**`localhost` → `127.0.0.1`** in `config/config.php`: on Windows, `localhost` may try IPv6 first and wait; with one connection per query that wait would happen many times per page.

**Cost.** Opening a local connection takes about a millisecond; the 50 test pages load in 14 seconds in total, the statistics page (about 20 queries) in 0.2 s.

**Tests.** All 50 pages 200 with zero PHP notices; every write path through the real forms: intention with support needs, edit, convert, add/remove partner, abandon, the 4 status steps up to a refusal with reason and evaluators' comment, direct declaration with a new partner, evaluation note, institution acknowledge / handle need / approve / settings, university self-registration + verification, researcher registration, admin create / disable / delete account, real deletion of an archived project. Rollback checked by calling the model: a declaration refused in its last step leaves no project, no partner, no history row; a database error inside a transaction is rolled back and rethrown. No connection left open afterwards.

### Confirmation before changes that cannot be undone

**One window for the whole site.** `ConfirmDialog` (app/views/components) prints a single Bootstrap window "Are you sure?" on every page (from `Layout::scripts()`). A form or a button asks for it with attributes, without any JavaScript of its own:

```html
<form method="post" action="..." data-confirm="Record the abandonment? An abandoned project cannot be reopened."
      data-confirm-button="Record the abandonment" data-confirm-danger>
<button type="submit" name="decision" value="reject" data-confirm="Reject this registration? ...">Reject</button>
```

**How it works (`public/js/app.js`).**
1. `askConfirmation(message, buttonLabel, isDanger, onYes, onCancel)` writes the message with `.text()`, sets the button and opens the window. "Confirm" runs `onYes`; closing the window any other way runs `onCancel`.
2. A submit **button** with `data-confirm` (Reject next to Approve): its click is stopped (`preventDefault`), the window opens, and on Confirm `form.requestSubmit(button)` sends the form with that button, so the server still receives `decision=reject`.
3. A **form** with `data-confirm`: its submit is stopped; on Confirm a flag `data-confirmed` lets the second submit go through.
4. A form inside a window (abandon, status update): that window is hidden first, because Bootstrap cannot show two windows at once, and shown again with what was typed if the user cancels.
5. The reference screen's Delete (Ajax) calls `askConfirmation()` directly instead of the browser's `confirm()`.

The server checks stay the same: the confirmation protects against a wrong click, the server protects against everything else (CSRF, role, ownership, allowed status move).

**Tests.** In a real browser: abandon (the window hides the abandon form, Cancel brings it back with the text kept, Confirm records the abandonment); institution Reject (Cancel sends nothing, Confirm rejects); admin reference Delete (Cancel keeps the row, Confirm sends the request). All 50 pages 200, zero PHP notices.

**Manual tests (XAMPP).** As `user`: P-2026-002 → Record the abandonment → fill → the "Are you sure?" window → Cancel → fill kept → again → Confirm. As `institution`: Reject a registration → Cancel → nothing happens. As `admin`: Manage → Users → Delete → Cancel.

### Phase U: final check and manual tests in XAMPP

**Final check (automatic).** A test page opened every one of the 50 pages for each role in a real browser, at 375 px (light) and 768 px (dark), and checked that the page does not scroll sideways, that no text is below 12 px, that the theme is the chosen one and that no JavaScript error happens while the page loads. It found three pages wider than a phone, all fixed in CSS:
- the statistics page and site contents: a card inside a grid grew to the width of its table or file field. A grid cell is by default at least as wide as its content; `min-width: 0` lets the table scroll inside its card instead;
- the partner page: a long website address now breaks (`overflow-wrap: anywhere`).
The "snapshot/flow" labels of the statistics page went from 11 to 12 px.

**Manual tests (XAMPP, Chrome; press Ctrl+F5 once after updating the files).**
1. Theme: on the landing page click the moon → dark; reload → still dark; open the login page → dark too. Click again → light. Clear the site data → the page follows the system setting.
2. Phone size: F12 → device toolbar → 375 px. The menu folds behind the ☰ button and opens on click; no page scrolls sideways; wide tables scroll inside their card.
3. Landing: the carousel changes slide every 4 s; with "reduce motion" turned on in Windows (Settings → Accessibility → Visual effects → Animation effects off) only the first slide is shown.
4. Login with a wrong password → message under the form; register with an empty form → each field shows its error in red.
5. As `user`: My projects → open P-2026-005 → "Update the status" opens a window (modal) → Cancel closes it. Open P-2026-002 → Partners → "Add a partner" opens below.
6. As `admin`: Manage → Reference data → "Add a record" → Save empty (red message under the field and a red toast at the bottom right) → fill and Save (the window closes, green toast, the row appears) → Deactivate (Inactive chip). Manage → Users: Reject / Approve / Delete on one line.
7. As `gestionnaire`: National table → type "lund" (the table changes without reloading, 1 project) → clear it. Statistics on a phone size: the tables scroll inside their cards.
8. Every page above once in dark mode: text readable, chips coloured, no white box left.

### Partner contact person (after Phase H)

Each partner of a project can carry an optional contact person: name and email, typed in the partner row (also when an existing partner is picked in the autocomplete).
- Stored on `project_partners`, the link, not on `partners`: Lund University is one shared row, but project A may work with Anna Berg and project B with Erik Lindqvist.
- Checked in `ProjectPartner::checkContact()` (150 / 190 characters, `FILTER_VALIDATE_EMAIL`), saved by `ProjectPartner::link()`, shown on the project page as plain text. No mail is sent.
- Seen only by those who can read the project (holder, institution, gestionnaire, admin); not in the partner directory or on the map.
- Seed contacts are fictional, with `.example` addresses (a domain reserved for examples).
- Existing database: `database/migrations/002_partner_contact.sql`.

Tests: add with contact (escaped `<b>` shown as text), invalid email and 151-character name refused, locked project refused, direct declaration saves the contact and keeps the typed values on error; migration 002 run on the previous schema; pages unchanged, zero PHP notices.

### Views as templates (after Phase H)

The professor considers `echo` outdated, so every view and layout was rewritten in template style:
- a value is printed with `<?= $this->e($x) ?>` (the short echo tag, always available since PHP 5.4);
- loops and conditions stay in `<?php foreach (...) { ?> ... <?php } ?>`;
- no HTML is built inside a PHP string any more (`StatusBadge`, `ChartView`, the statistics tables, the audit pager, the institution's project links, `fieldError`...);
- `ChartView` first computes the numbers (positions, widths, the pie arcs in `pieSlices()`), then prints one SVG template.

Check: 50 pages for 5 roles were saved before and after. With CSRF tokens and the whitespace between tags removed, all 50 are identical; the form-error and long-JSON cases were checked separately. Zero PHP notices.

---
## 8. Honest status and limits

| Done | Not done yet |
|---|---|
| Foundation, DB, auth, landing/auth redesign, admin module, account and institution validation (Phase B), complete lifecycle by holder or institution (Phase C), documents and partners (Phase D), national table with Ajax filters, archiving and the admin's real deletion (Phase E), dashboard and analysis with SVG charts (Phase F), world map of partners with Leaflet (Phase G), admin completeness, compliance checklist and demo script (Phase H) | Map tiles need internet (OpenStreetMap) |
| Audit log of every sensitive action, with a read-only screen | Separate Admin/Ministry login pages (one shared login) |
| Server-side authorization and CSRF everywhere | Leaflet (Q8) and Bootstrap (Q11) approval, and the other open questions to confirm with the professor |
| | Files in `uploads/` are reachable by URL if their random name is known (no `.htaccess` allowed) |
| | Visual/responsive check in a real browser; the seed carousel images are SVG placeholders (replace them from Site contents) |

All phases are done. Before the demo: fresh import, rehearse `docs/DEMO.md`, ask the professor the open questions (`docs/COMPLIANCE.md`, last section).

---

## 9. Likely questions and short answers

1. **Why one `projects` table?** One lifecycle, one history; statuses are data, not structure. Avoids duplicated columns and migrations between tables.
2. **How do you stop a holder editing a submitted project?** The `UPDATE` itself filters on editable statuses; the UI hiding is only cosmetic.
3. **How do you stop an institution reading another institution?** The institution id is read from the session and used in every query; request parameters are never trusted.
4. **Why no DELETE?** Traceability: records are deactivated and history is kept. Even refused registrations stay, with the status `rejected`.
5. **Where is SQL?** Only in models, always with prepared statements.
6. **What does "submit" mean?** The holder declares an external submission. ARCO never contacts a funder.
7. **Why transactions in `changeStatus`?** Status update and history row must succeed or fail together; `FOR UPDATE` avoids two simultaneous changes.
8. **How does the Ajax admin stay safe?** Whitelist of entities and fields, server validation, CSRF on every POST, role check returning JSON 403, output built with `.text()`.
9. **Why no e-mail verification?** The institution approves each new researcher inside ARCO. It proves the person really belongs to the institution (an e-mail link only proves they own a mailbox), and it needs no SMTP server or external library.
10. **Who decides that a project is accepted?** The funder. ARCO only records the result that was communicated, with its date; the screens say "Record the communicated result" and "(funder's decision)".
11. **Can a refused project be reopened?** No. Final statuses have no entry in the transition table, so `changeStatus` refuses any move, even from a crafted POST.
12. **How do you avoid duplicate partners?** `name_normalized` + `UNIQUE (name_normalized, country_id)`; the autocomplete proposes existing partners and `findOrCreate` reuses them.
13. **Can someone download a file by guessing its URL?** Downloads go through `DocumentController`, which checks the project's read scope. The stored names are 32 random hex characters and `uploads/` has an empty `index.html`, so files cannot be listed or guessed.
14. **Can a gestionnaire delete a project?** No. The gestionnaire can only archive. Real deletion is an admin action, only for an archived project, after retyping its reference, inside one transaction, with a JSON copy of everything kept in `audit_log`.
15. **Why do archived projects still count in the statistics?** Archiving hides a project from the working lists; it does not erase its history. The statistics count every project row, and archived ones are rows.
16. **How is the national search protected against SQL injection?** Values are bound with `?`. Column names come from a fixed array in the model, never from the request; every filter is checked against a whitelist or the database first.
17. **What if JavaScript is off?** The filter form is a normal GET form and the pager has real links, so the table works without Ajax.
18. **Snapshot or flow, what is the difference?** A snapshot counts projects by their status now (`projects.status`). A flow counts what happened, read in the status history: for example "ever an intention" or the pipeline.
19. **Why are there no chart libraries?** Chart.js was not approved, so `ChartView` draws SVG by hand: a bar is a rectangle, a pie slice is an arc computed with sine and cosine.
20. **Can an institution see another institution's figures?** No. For the institution the controller takes `institution_id` from the session and ignores the institution and region filters in the URL.
21. **Is Leaflet allowed?** The PDF suggests it; it is the only library besides jQuery, copied locally (no CDN), and checked against the official hashes. The background tiles come from OpenStreetMap, so they need internet; the circles and the panel come from our own JSON.
22. **How is the map protected against injected HTML?** The server returns JSON; `map.js` writes every value with `.text()` or `textContent` and only uses URLs built by the server.
23. **How do you know a reference row is "unused" before deleting it?** I let the database decide: every reference is a foreign key with ON DELETE RESTRICT, so the DELETE fails if anything points to the row. The code catches that error and proposes deactivation instead. No list of tables to maintain by hand.
24. **Why not accept SVG for the carousel?** An SVG file is XML that can contain `<script>`. Only JPG, PNG and WEBP are accepted, checked by extension and by content.
25. **Why `<?= ?>` and not `echo`?** The view is an HTML file with holes: the markup stays readable as HTML, and each hole prints one escaped value. Building HTML in PHP strings mixes quotes from two languages and makes it easy to forget `e()`.
26. **Where does the budget rule come from?** From the professor's notes: ICM mobility needs no budget, research only an estimate. I completed the rest myself: training and cooperation optional, and the research budget required only to declare the submission. It is stored in `project_types.budget_rule`, so the admin can change it per type without touching code (open question Q9).
27. **Why is the partner's contact on the link and not on the partner?** A partner is one shared row reused by every project ("add only if it does not exist"). The contact person depends on the project, so it lives on `project_partners`, next to the role. It also keeps personal data inside the project's read scope.
28. **How does dark mode work without a flash?** A tiny script at the very top of `<head>` sets `data-bs-theme` on `<html>` before the CSS is applied: the saved choice, otherwise the system setting. All our colours are CSS variables defined once per theme, so changing that one attribute recolours the whole page.
29. **Why Bootstrap if you write your own CSS?** Bootstrap gives tested structure and behaviour (grid, collapsing menu, modals, toasts) with accessibility built in; the look is ours, through its CSS variables. Without Sass or Node: we only override variables.

---

## 10. Run and reset

1. Start Apache and MySQL (XAMPP; MySQL runs on port **3307** on this machine — see `config/config.php`).
2. Import `database/schema.sql`, then `database/seed.sql`.
3. Open `http://localhost/TDW/`.
4. Log in with the demo accounts above.
