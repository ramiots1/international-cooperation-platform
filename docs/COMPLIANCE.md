# ARCO — Compliance checklist

Each requirement of the assignment (PDF "Projet TDW 2026-2027") and each note of the professor is mapped to the code and to a way of showing it. ✅ = done and tested; ⚠️ = done, with a point to confirm with the professor.

Accounts: `admin/admin`, `user/user` (researcher, USTHB), `institution/institution` (USTHB), `gestionnaire/gestionnaire` (ministry).

## General requirements (PDF p. 1 and p. 4)

| Requirement | Where in the code | How to show it | |
|---|---|---|---|
| HTML5, CSS3, PHP, JavaScript, jQuery, Ajax | `public/css/*.css`, `public/js/*.js`, `public/js/vendor/jquery.min.js` | National table, reference data, partner autocomplete, map: all jQuery Ajax | ✅ |
| MVC with classes, **views included** | `core/` (Router, Controller, Model, View), `*/controllers`, `*/models`, `*/views` (every view is a class) | Open any view file: `class … extends View` | ✅ |
| Public interface for project holders | `app/views/home/HomeView.php`, `app/controllers/AuthController.php`, `ProjectController` | Landing page, registration, My projects | ✅ |
| Administrative interface; **every text and image dynamic** | `admin/`, `site_contents` table, `admin/controllers/ContentController.php` | Admin → Site contents: edit a slide's text and image, see the landing page change | ✅ |
| Database `TDW`, user `root`, empty password | `config/config.php`, `database/schema.sql` | phpMyAdmin | ✅ |
| Professor (2nd notes): reusable functions, connect/disconnect each time, bindParam, SQL in model functions | `core/Database.php`, `core/Model.php` (select, selectOne, selectValue, run, insertRow), all models | Every query goes through one of the five functions | ✅ |
| `utf8mb4_bin` on the database and every table (and column) | `database/schema.sql` | Query on `information_schema.TABLES` / `COLUMNS` returns no other collation (checked) | ✅ |
| `admin/admin` and `user/user` (lowercase) | `database/seed.sql` | Log in | ✅ |
| WAMP / XAMPP, import with phpMyAdmin | `database/schema.sql` then `database/seed.sql` | Import in phpMyAdmin | ✅ |
| No `.htaccess` | — | No such file in the project | ✅ |
| ≥ 3 meaningful rows per table | `database/seed.sql` (every table has 3 to 32 rows: real Algerian institutions, programmes, partners) | Row counts checked after a fresh import | ✅ |
| Reusable templates, modular CSS files | Three layouts sharing `Layout::head()` / `scripts()`; components (`StatusBadge`, `ThemeToggle`, `ChartView`...); 6 CSS files: `theme`, `app`, `landing`, `auth`, `dashboard`, `responsive` | Any page: same header, footer and components | ✅ |
| External libraries only with the teacher's approval | jQuery; **Leaflet** (suggested by the PDF); **Bootstrap 5.3.3** (Q11); local copies | `public/js/vendor/`, `public/vendor/bootstrap/` | ⚠️ Leaflet approval (Q8) |
| Innovation (1 point) | See "Innovation" below | | ✅ |

## 1. Project management and classification (3 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| Classification by type: national / international, research, cooperation, mobility, training | `projects.scope` + `project_types` (admin-managed) | Project form; national table filters | ✅ |
| Each project linked to its institution, region, programme and holder | `projects.institution_id` (institution → region), `programme_id`, `call_id`, `holder_id` | Project page | ✅ |
| Important dates, partners, budgets, documents | submission / decision dates, call dates; `project_partners`; `estimated_budget` (rule per type: ICM none and research estimate from the notes; the rest is our completion, Q9); `project_documents` (whitelisted upload) | Project page: Partners, Documents | ✅ |
| Declare an actual submission and record the final decision, through user accounts | `ProjectWorkflow::changeStatus`, `declareProject`; "Declare an already submitted project" | Project page: Declare the submission, Record the result | ✅ |
| Users follow their history | `project_status_history`, `ProjectShowView` | Status history on the project page | ✅ |
| Editable until submitted; no deletion, only archiving | `Project::updateEditable` (SQL refuses locked statuses); archiving in `ConsultationController` | Edit button disappears after submission; Archive | ✅ |

## 2. Lifecycle and failure analysis (3 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| Steps: intention, draft, preparation, submission, evaluation, accepted / refused | `ProjectWorkflow::$transitions` | History of P-2026-007 | ✅ |
| Identify unrealised intentions and drafts never submitted | `Project::findStalled`, KPI "Not submitted" / "Intentions not realised" | Institution dashboard; Statistics | ✅ |
| Record reasons for abandonment, non-submission, refusal | `project_failures` + `failure_reasons` (eligibility, partners, deadline, budget, scientific quality, evaluation criteria) | Record the abandonment / the result | ✅ |
| Keep evaluators' comments and recommendations | `project_evaluations` (comment / recommendation) | Evaluators' feedback on P-2026-007 | ✅ |
| Progress history of each project | `ProjectShowView` | Status history | ✅ |

## 3. National consultation and filtering (3 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| National table | `ConsultationController`, `Project::searchNational` | Gestionnaire → National table | ✅ |
| Search by title, institution, holder, programme | `LOWER(col) LIKE LOWER(?)` | Type "lund" | ✅ |
| Filter by type, status, period, region, institution, result; combined | `searchNational` (AND) | Several filters at once | ✅ |
| Detailed project page with comments | `consult&action=show` (read-only `ProjectShowView`) | Open a row | ✅ |
| Global results or one institution | Institution filter; the institution account sees only its own | Institution → Search projects | ✅ |
| Open calls first; closed calls of earlier years only on request | `ORDER BY CASE …`, "Show the closed calls of previous years" | Tick the box | ✅ |

## 4. National dashboard (3 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| Number of intentions; drafts in preparation or not submitted; submitted; accepted / refused / pending | `Statistics::kpis` | Statistics → tiles | ✅ |
| Intention → submission rate; acceptance rate | `Statistics::kpis` | Tiles | ✅ |
| Distribution by programme, institution, region, year | `Statistics::distribution` | Bar charts | ✅ |
| Partners per region and per country | `partnersByRegion`, `partnersByCountry` | Partners section | ⚠️ "region" = Algerian region |
| Visuals: statistic tiles, histograms, pie, evolution line, pipeline | `app/views/components/ChartView.php` (hand-made SVG) | Statistics | ✅ |

## 5. Failure causes and support needs (2 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| Rank causes of non-submission and refusal; most frequent reasons | `Statistics::failureCauses` (split by stage) | Failure analysis → Causes, ranked | ✅ |
| Compare by programme and institution | `Statistics::failuresBy` | Programme × cause, Institution × cause | ✅ |
| Support needs expressed by holders | `project_support_needs`, `supportNeedsByType / ByInstitution` | Statistics; institution's Support requests | ✅ |
| Evaluators' comments and recommendations | `latestRecommendations` | Latest evaluator recommendations | ✅ |
| Charts and summary tables | `ChartView`, `StatisticsView` | Statistics | ✅ |

## 6. International partners (2 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| Name, country, continent, city, associated organisation | `partners` (+ `countries.continent`, `parent_organisation`) | Partner page | ✅ |
| (Extra) Contact person of a partner for one project | `project_partners.contact_name`, `contact_email` | Project page → Partners → "Contact: …" | ➕ Q10 |
| Link partners to projects; add a partner only if it does not exist | `Partner::normalize`, `UNIQUE (name_normalized, country_id)`, `findOrCreate`, autocomplete | Type "  LUND university " → Lund University is reused | ✅ |
| Collaborations per country and continent | Partner directory (country, continent filters), `partnersByCountry`, map | Partners; Map | ✅ |
| Most active partners (number of shared projects) | `Statistics::topPartners`, directory counts | Statistics → Most active partners | ✅ |
| Distinguish submitted / accepted collaborations | Directory columns Submitted / Accepted; map filter | Partners page | ✅ |
| Filter partners by country, programme, institution, period | `Partner::directory` | Partners → filters | ✅ |

## 7. Interactive world map (3 pts)

| Requirement | Where | How to show it | |
|---|---|---|---|
| World map with zoom and pan | `public/js/map.js` (Leaflet + OpenStreetMap) | Map | ✅ (needs internet for tiles) |
| Countries with partners; number of partners / projects | `map&action=countries`, circle size, tooltip | Map | ✅ |
| Continent → country navigation | Continent buttons (`fitBounds`) | Europe → Sweden | ✅ |
| Click → partners and projects | `map&action=country` | Side panel | ✅ |
| Open a partner or project page | Links in the panel | Lund University → project | ✅ |

## Professor's notes

| Note | Where | |
|---|---|---|
| Supervision tool, not a management tool; nobody "decides" acceptance | "Record the communicated result", "(funder's decision)" | ✅ |
| Roles admin, gestionnaire (ministry), porteur, institution | `roles`, `Router`, `requireRole` in every action | ✅ |
| Account validation at creation, configurable per institution | `institutions.requires_account_validation`; institution approves pending researchers | ✅ |
| The ministry verifies new institutions | Gestionnaire → Pending institutions | ✅ |
| Public email domains rejected | `blocked_email_domains` (admin-managed) | ✅ |
| Title mandatory; an idea with support needs; failure cause recorded | Intention form, support needs, failure reasons | ✅ |
| Researchers who declare late | "Declare an already submitted project"; origin statistics | ✅ |
| The institution publishes and assigns a researcher; publishes if the researcher does not | Institution: New project / Declare…, on behalf (history + audit log) | ✅ |
| Gestionnaire: logical deletion (archiving); client: real deletion | Archive / Restore; admin-only Delete permanently | ⚠️ Q1: "client" = admin |
| No mailing system | No mail code at all; validation inside the platform | ✅ |
| `echo` is outdated | Every view and layout is an HTML template with `<?= ... ?>`; no `echo` and no HTML built in strings | ✅ |

## Innovation (the 1 point)
- **Readiness checklist**: before each status change the app lists exactly the missing fields (`missingFieldsFor`).
- **Stalled projects and missing results**: computed from the call dates, shown to the institution and counted in the KPIs.
- **Snapshot vs flow KPIs** and a pipeline built from the history.
- **Partner deduplication** by normalized name (accents and punctuation ignored).
- **Late declarations** measured (origin of projects): the professor's own concern.
- **Audit log** of every sensitive action, including real deletions with a JSON snapshot.
- **Hand-made SVG charts**: no chart library.

## Open questions for the professor
Q1 real deletion = admin · Q2 no automatic deletion of accounts · Q3 the institution can create the record · Q4 email domain need not match the institution · Q6 the gestionnaire only consults, verifies, archives · Q7 no Chart.js · **Q8 Leaflet approval** · Q9 budget: required for research only at submission, optional for cooperation and training (our completion of the notes) · Q10 contact person per project partner (extra) · **Q11 Bootstrap approval**.
