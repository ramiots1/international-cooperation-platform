# Phase A: gap report (30 December 2026)

What exists in the repository compared with the target rules of the full prompt (section 2), the professor's notes (`docs/PROF_NOTES.md`), the assignment PDF and the Dellys notes. **No code was changed in Phase A.**

How it was checked: I read every source (the PDF could now be read, all 7 pages); inspected the controllers, models, views, JS, CSS and SQL files; imported `schema.sql` + `seed.sql` into a **throwaway** MariaDB on port 3308 (your real `TDW` database was not touched) and queried `information_schema`.

Last commit: `5256497 phase 6, changes in the ui are required next`. Uncommitted in the working tree: the "registration approved by the manager, no email" change from the last session (see section 2.3).

---

## 1. Conflicts to decide first (they change the work)

| # | Conflict | Sources | My proposal |
|---|---|---|---|
| **C1** | **Interface language.** The new prompt says "interface text in French". Your earlier brief said "all user-visible text in English", and the whole UI, the seed and the defense guide are in English now. | prompt §3 vs earlier UI brief | Ask your professor if there is no preference. Translating is about one day of work (all views, flash messages, seed texts, status labels). If French: do it inside Phase B and C as each screen is touched, not as a separate big pass. |
| **C2** | **Real deletion.** PDF §1: "les suppressions ne sont pas possibles, seuls les archivages sont autorisés". Professor's note: "The client gets real deletion". | PDF vs prof notes | Professor's notes win (highest authority): admin-only real deletion of **already archived** projects, retype the reference to confirm, audit snapshot. Q1 is still open (is "the client" the admin?). |
| **C3** | **Project name.** The UI says "ARCO" (Algerian Research & Cooperation Observatory, chosen by the student). The prompt still says "TDW". | your rename vs prompt | ARCO; the database stays `TDW` (required). |
| **C4** | **Login by username only** (prompt §2.3) vs. the current login by username **or** email. | prompt vs code | Keep "username or email": it is a superset, safe, and already tested. Tell me if you want username only. |
| **C5** | **Account status.** I just built `users.approval_status` (pending/approved/rejected) + `is_active`. The prompt suggests one `account_status` ENUM(pending, active, rejected, disabled). | prompt vs last session | Merge into `account_status` (one column, one rule to explain). `approved_by` / `approved_at` stay. |
| **C6** | **Institution validation mode.** Phase 5 built `institutions.validation_mode` (none / before_submission / after_declaration): a **project-level** validation from the conception. The professor's "configurable validation" is **account** validation. | prof notes vs conception | Drop project validation (Q5 default): replace `validation_mode` with `requires_account_validation` (0/1); remove `projects.validation_*`. |
| **C7** | **Document file names.** The prompt cites `docs/Projet_TDW_2026-2027_final.pdf` and `docs/conception.md`; the real files are `docs/Projet TDW 2026-2027 final.pdf` and `docs/TDW 2026-2027 conception document.md`. | prompt vs repo | Keep the real names (no change needed); mentioned so nobody is confused. |

---

## 2. Done and correct (matches section 2, keep)

| Area | What | Files |
|---|---|---|
| Architecture | One `index.php`, whitelist `Router` (page → module + class), manual `require_once`, no autoloader / `.htaccess` / Composer / framework. Modules `app/`, `manager/`, `admin/`, `ministry/`. | `index.php`, `core/Router.php` |
| MVC with classes | Models hold all SQL (PDO prepared), views are classes with a layout class, controllers check roles first. | `core/*`, every module |
| Database | `TDW`, `utf8mb4_bin` on the database, **all 21 tables and all text columns** (checked in `information_schema`: 0 exceptions), all InnoDB, FKs `ON DELETE RESTRICT`. | `database/schema.sql` |
| Seed | ≥ 3 rows in every table (audit_log 3, calls 8, countries 6, failure_reasons 8, institutions 5, partners 6, programmes 6, projects 9 in all 8 statuses, history 25, users 13…). Realistic institutions, programmes, partners incl. **Lund University (Sweden)**. | `database/seed.sql` |
| Security base | CSRF on every POST and Ajax POST, `e()` everywhere, `password_hash`, `session_regenerate_id(true)`, logout by POST, role check at the start of each action, ownership in SQL. | `core/Csrf.php`, `core/Auth.php`, controllers |
| No mailing | Email verification, `Mailer`, `mail.log`, `MAIL_MODE`, token columns and the 24 h DELETE were **removed** in the last session (uncommitted). Nothing left to remove. | see section 3.1 |
| Lifecycle core | One `projects` table, 8 statuses, `Project::missingFieldsFor()`, `Project::changeStatus()` in a PDO transaction with `SELECT … FOR UPDATE`, one history row per change, `on_behalf` column, `reference` P-YYYY-NNN. | `app/models/Project.php` |
| Holder workflow | Create intention, create draft, **direct declaration as submitted**, edit (locked server-side outside intention/draft/preparation), intention → draft → preparation, history timeline, support needs ticked with comment. | `app/controllers/ProjectController.php`, `app/views/projects/*` |
| Conditional budget | `project_types.budget_rule` none/optional/required, `data-budget-rule` + jQuery, re-checked on the server. | `public/js/project-form.js`, `ProjectController` |
| Partners table | `name_normalized` + `UNIQUE (name_normalized, country_id)` already in the schema. | `schema.sql` |
| Archiving columns | `projects.is_archived / archived_at / archived_by` and `project_documents.is_archived` already exist (no UI yet). | `schema.sql` |
| Holder without account | `projects.holder_name` / `holder_email` + CHECK (holder_id or holder_name) already exist. | `schema.sql` |
| Admin reference data | jQuery Ajax screens (list / save / toggleActive), JSON `{success,message,data,errors}`, whitelist of 8 entities, field errors without reload, audit log. | `admin/controllers/AdminController.php`, `public/js/admin.js` |
| Users admin | List, create manager/ministry, activate/deactivate (never self), approve/reject pending registrations (fallback). | `AdminController`, `admin/views/Users*` |
| Account validation by the institution | Pending registration, institution manager approves/rejects its own institution only (check inside the `UPDATE … WHERE institution_id = ?`), clear login messages, audit rows. | `manager/*`, `User::decideRegistration` |
| Public site | Landing page with the 4-slide CSS carousel, texts from `site_contents`, split-screen auth pages, responsive CSS. | `app/views/home/HomeView.php`, `public/css/*` |

---

## 3. Done but must change (because of the professor's notes)

### 3.1 Roles and vocabulary
| Now | Target | Where it appears |
|---|---|---|
| `holder` | `porteur` | `roles`, `requireRole('holder')` ×5 in `ProjectController`, `Auth::homeFor`, seed, views |
| `manager` (one person per institution) | `institution` (the institution's account) | `roles`, `manager/` module and route `page=manager`, seed users `manager`, `m.oran` |
| `ministry` | `gestionnaire` | `roles`, `ministry/` module and route, `MinistryLayout`, seed user `ministry` |
| `admin` | `admin` (unchanged) | — |

Proposal: one migration (`UPDATE roles SET code = …`), rename the module folders/routes to `institution/` and `gestionnaire/` (`page=institution`, `page=gestionnaire`), rename the demo accounts to `institution/institution` (USTHB) and `gestionnaire/gestionnaire`. `user/user` and `admin/admin` stay (PDF requirement). The `user` account's email becomes `user@usthb.dz` as the prompt asks.

### 3.2 Accounts
- `users.approval_status` + `is_active` → `account_status` ENUM(pending, active, rejected, disabled) (C5).
- Registration: add the **blocked public domains** check; list only **verified, active** institutions; account `active` at once when the institution does not require validation.
- Institutions: add **self-registration** (institution + contact account in one transaction) and **verification by the gestionnaire**; none of this exists.
- The admin "Approve/Reject" fallback stays (useful while an institution has no account).

### 3.3 Project-level validation (from the conception) → removed
- `institutions.validation_mode` + the radio form on the manager home → replaced by "Validate new researcher accounts: yes / no" (`requires_account_validation`).
- `projects.validation_status / validated_by / validated_at / validation_comment` → dropped; references in `ProjectController` (lines ~87, 119, 153), `Project` (fillable, two SELECTs), `ProjectShowView` ("Institution validation" row).

### 3.4 Wording "decision"
- No screen says "Décider / Accept the project / Refuse the project" today (checked). The status labels for accepted/refused must get "(décision de l'organisme financeur)" / "(funder's decision)" once those transitions exist.

### 3.5 Who creates a project
- Today only the holder creates projects, always as holder. Missing: `projects.origin` (porteur / institution) and institution creation with assignment.

### 3.6 Deletion
- The defense guide says "no DELETE anywhere". With the professor's note, the admin gets real deletion (C2). The guide will be updated in the phase that builds it.

---

## 4. Missing (grouped by the build phases)

**Phase B: accounts and roles**
- Migration of role codes, folders, routes, menus, demo accounts (3.1).
- `blocked_email_domains` table + check on every registration + admin screen (screen can wait for H).
- Porteur registration with configurable validation; institution self-registration; "Comptes en attente" (institution) and "Établissements en attente" (gestionnaire); audit rows.
- A home page per role (gestionnaire home is a placeholder today).

**Phase C: complete lifecycle**
- Transitions still missing in `Project::$transitions`: draft/preparation → submitted, submitted → evaluation, submitted/evaluation → accepted/refused, intention/draft/preparation → abandoned (with failure reasons), plus permission per role and `on_behalf`.
- Direct declaration entering **after the fact** as evaluation / accepted / refused, writing the history rows of every step.
- Institution creating a project and assigning a porteur or `holder_name`/`holder_email`; "créé par l'établissement" marker.
- Abandonment and refusal forms with `failure_reasons`; evaluator comments/recommendations (`project_evaluations` table exists, no screen).
- Institution lists: projects declared in its name + "Pris connaissance" (`institution_acknowledged_at`), support needs to mark handled, stalled projects, results not entered.
- Readiness checklist from `missingFieldsFor()` (partly there: the "missing fields" list on convert).
- `missingFieldsFor`: add "≥ 1 partner if international" and "decision date for accepted/refused".

**Phase D: documents and partners**
- Upload / download (permission-checked controller) / archive; `uploads/` folder with an empty `index.html` (does not exist yet). Seed rows of `project_documents` point to files that do not exist.
- `Partner::normalize()`, Ajax autocomplete, find-or-create, link with role, partner directory and partner page. Only the tables exist.

**Phase E: national consultation, archiving, deletion**
- National table (search, combined filters, open calls first, closed earlier calls on request, Ajax, pagination 20, filters in URL), project detail for the gestionnaire, institution-scoped version.
- Archive / restore UI (gestionnaire, admin); admin real deletion with retyped reference and audit snapshot.

**Phase F: dashboard and analysis**
- `Statistics` model, `ChartView` (SVG/CSS), KPI tiles, pipeline, distributions, partners per region/country, origin split, failure analysis, support-needs analysis, evaluator recommendations, filters. Nothing exists yet.

**Phase G: world map**
- Leaflet (local copy in `public/js/vendor/`, not present yet), `map.js`, JSON endpoints, continent buttons, side panel, demo path Europe → Sweden → Lund University → project. OSM tiles need internet at the demo.

**Phase H: admin completeness and demo**
- Site contents editing with **image upload** for the 4 slides (today the slides are SVG placeholders and there is no edit screen; the PDF says every information and image must be dynamic).
- Blocked domains screen, audit log screen, institutions verification fields in the admin.
- `docs/COMPLIANCE.md`, `docs/DEMO.md`, final fresh import check.

---

## 5. Proposed schema changes (one migration `database/migrations/001_prof_notes_alignment.sql`, plus `schema.sql`/`seed.sql` updated to the final state)

| Table | Change | Reason |
|---|---|---|
| `roles` | codes `holder→porteur`, `manager→institution`, `ministry→gestionnaire`; labels updated | professor's vocabulary |
| `users` | **add** `account_status ENUM('pending','active','rejected','disabled') NOT NULL DEFAULT 'pending'`; **drop** `approval_status`, `is_active` (values migrated: approved+active → active, approved+inactive → disabled, pending → pending, rejected → rejected); keep `approved_by`, `approved_at` | one account state (C5) |
| `institutions` | **add** `verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending'`, `verified_by` (FK users), `verified_at`, `requires_account_validation TINYINT(1) NOT NULL DEFAULT 1`; **drop** `validation_mode` | gestionnaire verifies institutions; configurable account validation (C6) |
| `projects` | **add** `origin ENUM('porteur','institution') NOT NULL DEFAULT 'porteur'`, `institution_acknowledged_at DATETIME NULL`; **drop** `validation_status`, `validated_by`, `validated_at`, `validation_comment` | institution creates/assigns; "projects declared in your name"; project validation dropped |
| `project_failures` | `stage_at_failure` ENUM **add** `'submitted'` | refusal straight from `submitted` must store the old status |
| **new** `blocked_email_domains` | `id`, `domain VARCHAR(100) UNIQUE`, `is_active`; seeded with the 18 domains of the prompt | public emails refused |
| `site_contents`, `project_documents` | no change; files move to `uploads/` and `public/img/carousel/` | — |

Not needed: email-token columns (already removed), `holder_email` (already exists), archive columns (already exist).

Note for your XAMPP database: after Phase B, re-import `schema.sql` + `seed.sql` (simplest) or run the migration on your current data.

---

## 6. Open questions (defaults used until you answer)

| # | Question | Default |
|---|---|---|
| **C1** | UI in French or English? | **Blocking: please answer before Phase B.** |
| Q1 | "The client gets real deletion": is the client the admin role? | Real deletion = admin only; gestionnaire = archiving only |
| Q2 | 24 h deletion of unvalidated accounts? | No automatic deletion (already removed) |
| Q3 | "Publish" = declare the external submission, or also create the record? | Institution can create the record (assigning a researcher) and declare the submission |
| Q4 | Must the researcher's email domain match the institution's? | No; only public domains are refused |
| Q5 | Project-level validation dropped? | Dropped (C6) |
| Q6 | Can the gestionnaire update statuses? | No: consult, verify institutions, archive/restore |
| Q7 | Chart.js approved? | No; hand-made SVG/CSS charts |
| Q8 | Leaflet: the PDF "suggests" it, but also says every external library needs prior approval. Did the professor approve Leaflet? | Assume yes (suggested by the PDF); confirm with him |
| Q9 | Budget: the notes say ICM needs none and research an estimate. Is the research budget required, and from which stage? What about cooperation and training? | Research: required only to declare the submission; cooperation and training: optional (Claude's completion, not in the notes) |
| Q10 | May each project partner carry a contact person (name, email)? Not in the PDF's partner fields | Added as an option on the project–partner link, visible only to those who can read the project |
| Q11 | Bootstrap 5.3 (local copy) for the grid, navbar, modals and toasts: approved? | Used; our look stays in our own CSS, so refusing it only means replacing the navbar, modal and toast markup |

---

## 7. Risks for the 17 January demo

- **Time:** Phases C, E, F and G are each large. If we fall behind, cut innovation items first (prompt rule), never a PDF requirement (PDF §1–§7 are all graded).
- **Language (C1):** answering late means translating twice.
- **Map tiles** need internet in the demo room.
