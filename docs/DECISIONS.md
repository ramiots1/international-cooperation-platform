# Decisions

Short log: date · decision · reason · source.

| Date | Decision | Reason | Source |
|---|---|---|---|
| Phases 1–4 | Database `TDW`, root / empty password, `utf8mb4_bin` everywhere, InnoDB, FKs `ON DELETE RESTRICT` | Graded constraint (1 point each) | PDF p. 4 |
| Phases 1–4 | Plain PHP MVC with class views, one `index.php`, whitelist `Router`, manual `require_once`, no `.htaccess` / Composer / framework | Course constraints, must be explainable line by line | PDF p. 1, p. 4 |
| Phases 1–4 | The platform never submits to a funder; "submit" = declare an external submission | Dellys notes, professor | DELLYS_NOTES, PROF_NOTES |
| Phases 1–4 | One `projects` table, 8 statuses, history table, `missingFieldsFor()`, `changeStatus()` in a transaction | One lifecycle, flow KPIs from history | Conception |
| Phases 1–4 | Conditional budget by `project_types.budget_rule` (ICM mobility = none, research = required to submit) | Dellys notes | DELLYS_NOTES |
| Phase 5 | Separate `admin/`, `ministry/`, then `manager/` module folders, same Router and login | UI/architecture brief; clearer structure | Student |
| Phase 5 | Working name **ICP** in the UI (database stays `TDW`) | Name not chosen yet | Student |
| 2026-12-30 | **No mailing system.** Self-registered accounts are validated by the institution inside the platform; the 24 h deletion and all email-verification code removed | Professor: configurable account validation; student's choice: no email | PROF_NOTES, Student |
| 2026-12-30 | The admin can also approve/reject pending registrations | Institutions without an account would block registrations forever | Student (proposed by Claude) |
| 2026-12-30 | Professor's notes override PDF, Dellys notes and conception (e.g. real deletion for the client despite PDF §1 "suppressions non possibles") | Order of authority | Full prompt §0 |

| 2026-12-30 | **UI stays in English** (not French) | Student's answer to C1 | Student |
| 2026-12-30 | Role codes `porteur`, `institution`, `gestionnaire`, `admin`; module folders `institution/` and `gestionnaire/`; demo accounts `institution/institution`, `gestionnaire/gestionnaire` | Professor's vocabulary | PROF_NOTES, full prompt §2.2 |
| 2026-12-30 | One `users.account_status` (pending / active / rejected / disabled) replaces `approval_status` + `is_active` | One account state to check and explain | Gap report C5 |
| 2026-12-30 | `institutions.requires_account_validation` (0/1) replaces the project-level `validation_mode`; `projects.validation_*` dropped | "Configurable validation" = account validation | PROF_NOTES, Q5 default |
| 2026-12-30 | Institution self-registration (institution + contact account in one transaction, both pending); the gestionnaire verifies or rejects both together | "The ministry verifies institutions when they're created" | PROF_NOTES |
| 2026-12-30 | Institutions created by the admin (reference data) are verified at once | Admin = all privileges, trusted | Full prompt §2.3 |
| 2026-12-30 | Public email domains blocked (`blocked_email_domains`, 18 seeded) on every registration and on admin account creation | "Only institutional emails" | PROF_NOTES |
| 2026-12-30 | Login keeps "username or email" | Superset of "username", already tested (C4 default) | Gap report C4 |
| 2026-12-30 | An institution account can only approve **porteur** accounts of its own institution; institution contact accounts are only activated by the gestionnaire's verification | Each validation has one owner | Student (proposed by Claude) |
| 2026-12-30 | **One transition table** in `Project::$transitions`, the same for the holder and the institution; no backward move; accepted / refused / abandoned are final | Professor's lifecycle; one place to read the rules | Full prompt Phase C |
| 2026-12-30 | Who may change a project = its holder, or the account of the project's institution (`Project::canManage`, read from the database); `on_behalf = 1` whenever the author is not the holder | "The institution can act if the researcher never does" | PROF_NOTES, Q3 default |
| 2026-12-30 | The project screens are **shared** by the holder and the institution (`ProjectController`, scoped by `Project::findAccessible`); the institution's own lists stay in `InstitutionController` | No duplicated forms; the scope check is in one query | Student (proposed by Claude) |
| 2026-12-30 | An institution assigns a project to one of its **active researchers** or, for a researcher without an account, to a name + email; the holder is not changed after creation | Professor's "holder_name / holder_email" | Full prompt Phase C |
| 2026-12-30 | Direct declaration may record a later stage at once (under evaluation, accepted, refused); one history row per step, in one transaction. "Accepted" / "Refused" go straight from submitted (no invented evaluation step) | Projects declared after the fact | Full prompt Phase C |
| 2026-12-30 | History comments carry the key date ("Submitted on …", "Funder's decision of …") | History must show the dates of each step | Full prompt Phase C |
| 2026-12-30 | **Deferred to Phase D**: "≥ 1 partner to declare an international submission". There is no screen to add partners yet, so the rule would block every new international project | Avoid a gate nobody can satisfy | Student to confirm (proposed by Claude) |
| 2026-12-30 | "Stalled" = intention / draft / preparation whose call closed before today; "Results not entered" = submitted / evaluation whose call result date has passed. Both computed by SQL, nothing stored | Simple, always up to date | Student to confirm (proposed by Claude) |
| 2026-12-30 | Support needs on intentions **and** projects; unticking deactivates (no DELETE); ticking again after "handled" counts as a new request; open requests of abandoned projects are not listed for the institution | Professor: institution sees and handles needs | PROF_NOTES |
| 2026-12-30 | Seed: project P-2026-002 now targets the closed call KA171 2026 and asks for a budget estimate, so the USTHB demo shows a stalled project and a support request | Demo data for every list | Student (proposed by Claude) |
| 2026-12-30 | Partner rule now enforced: an international project needs ≥ 1 partner to be declared submitted (and for every later status). The direct declaration form has 3 partner rows, because partners cannot be changed once submitted | Professor's table (≥ 1 partner, submitted and after) | Full prompt §2.1 |
| 2026-12-30 | `Partner::normalize()` = lower case, accents removed, punctuation → space, single spaces ("Paris-Saclay" = "paris saclay"); seed `name_normalized` updated to match | One partner per name and country | Full prompt §2.6 |
| 2026-12-30 | Partners are linked / unlinked only while the project content is editable; unlinking deletes the link row only (the partner stays in the directory) | A link is not a record with history; content lock after submission | Student to confirm (proposed by Claude) |
| 2026-12-30 | Partner directory and partner page open to every logged-in role; counts are national; the project list of a partner shows only the projects the user may read (`Project::readScope`) | Researchers look for partners; project content stays scoped | Student to confirm (proposed by Claude) |
| 2026-12-30 | Documents: PDF / DOCX / XLSX / ODT, extension + MIME (finfo) whitelist, 10 MB, random stored name in `uploads/` (empty `index.html`), download only through `DocumentController::download` | Full prompt §2.4 | Full prompt |
| 2026-12-30 | Document types by stage: every type while editable; from submitted on only evaluation reports; nothing on abandoned. Archiving follows the same rule; archived files stay downloadable | "From submitted on only … evaluation documents" | Full prompt §2.4 |
| 2026-12-30 | Download allowed to the holder, the project's institution, the gestionnaire and the admin; upload / archive to the holder and the institution | National consultation reads everything; only the people in charge change it | Student to confirm (proposed by Claude) |
| 2026-12-30 | Without `.htaccess`, files in `uploads/` are not blocked by Apache; protection = unguessable 128-bit names + no listing + download controller. DOCX / XLSX / ODT are ZIP files, so `application/zip` is accepted for them | Course forbids `.htaccess` | Constraint |
| 2026-12-30 | `.gitignore` keeps test uploads out of Git (only `index.html` and the 3 demo PDFs of the seed are versioned) | Clean repository | Student (proposed by Claude) |
| 2026-12-30 | `Request::postArray()` now drops invalid UTF-8, like `post()` (found by a test: a Latin-1 name crashed the partner insert) | Bug fix | Test |
| 2026-12-30 | National table (`page=consult`) for the gestionnaire, the admin and the institution; the institution is forced to its own `institution_id` from the session | Brief §2.5 | Full prompt |
| 2026-12-30 | Search = title, institution name / acronym, holder, programme with `LOWER LIKE LOWER`; `%` and `_` escaped; filters combined with AND, unknown values ignored | Brief §2.5 | Full prompt |
| 2026-12-30 | Period filter uses the call year, or the creation year when the project has no call; "pending" = submitted or under evaluation | No year column on projects | Student to confirm (proposed by Claude) |
| 2026-12-30 | Order: open calls first (closing soonest), then projects without a call, then closed calls; closed calls of previous years hidden unless the box is ticked (computed with `CURDATE()`, so in January 2027 the 2026 closed calls are hidden by default) | Brief §2.5 | Full prompt |
| 2026-12-30 | Ajax refresh with jQuery GET → JSON, 20 rows per page, filters kept in the URL with `history.replaceState`; the form also works without JavaScript | Brief §2.7 | Full prompt |
| 2026-12-30 | Archive / restore by the gestionnaire and the admin, recorded in `audit_log`; an archived project is hidden from the holder and the institution (lists, page, documents) but still counted in the statistics | Brief Phase E | Full prompt |
| 2026-12-30 | Real deletion: admin only, archived project only, reference retyped, one transaction (dependent rows then project), JSON snapshot in `audit_log`, files removed after the commit; partners are kept | Brief Phase E, Q1 | Full prompt |
| 2026-12-30 | Deleting reference rows and unused accounts is left for Phase H (admin completeness) | Keep Phase E focused | Student to confirm (proposed by Claude) |
| 2026-12-30 | "Remove partner" (Phase D) is kept: it deletes only the link, as a correction while the project is still editable; the partner stays (option a) | The brief's "only the admin deletes" applies to records, not to correcting a link | Student |
| 2026-12-30 | Dashboard (`page=stats`) for the gestionnaire, the admin and the institution (forced to its own `institution_id`); the porteur has none | Brief §2.8 + Phase F | Full prompt |
| 2026-12-30 | Every figure is labelled snapshot (current status) or flow (status history); archived projects included; filters period / institution / region / programme / type, GET form | Brief §2.8 | Full prompt |
| 2026-12-30 | Stage of an abandonment = `from_status` of its history row; stalled = intention / draft / preparation whose call has closed | Brief §2.8 ("abandoned with stage …") | Student to confirm (proposed by Claude) |
| 2026-12-30 | Pipeline = projects that reached AT LEAST each stage (a direct declaration counts as having passed the earlier stages, so the funnel only goes down) | Brief: funnel intention → … → accepted | Student to confirm (proposed by Claude) |
| 2026-12-30 | Submissions per year = year of `projects.submission_date` (also filled for direct declarations entered after the fact) | The history date of a late declaration is not the submission date | Student to confirm (proposed by Claude) |
| 2026-12-30 | "Partners per region" = distinct foreign partners per **Algerian** region (continents come with the map in Phase G) | Region = the regions table used everywhere else | Student to confirm (proposed by Claude) |
| 2026-12-30 | Charts drawn in SVG by `ChartView` (bars, pie, line, funnel); no Chart.js (Q7) | Constraint | Full prompt |
| 2026-12-30 | Seed: two 2025 projects (P-2025-010 accepted, declared after the fact; P-2024-011 refused, full lifecycle) and two 2025 calls, so the yearly figures have more than one year and the "closed calls of previous years" option has something to show | Demo data | Student to confirm (proposed by Claude) |
| 2026-12-30 | Leaflet 1.9.4 copied locally (`public/js/vendor/leaflet.js`, `public/css/vendor/leaflet.css` + its `images/`), checked against the official SRI hashes; OpenStreetMap tiles need internet at the demo | PDF suggests Leaflet; brief §3 | **Q8: confirm with the professor** |
| 2026-12-30 | Leaflet's CSS is in `public/css/vendor/` (not `public/js/vendor/`) because the layout links every stylesheet from `public/css/` and the CSS finds its images relative to itself | Keep the layout unchanged | Student to confirm (proposed by Claude) |
| 2026-12-30 | Map for every logged-in user (like the partner directory). Counts per country / partner / institution are national; the list of shared projects follows `Project::readScope` (holder → own, institution → its own, gestionnaire / admin → all) | Same rule as the partner page (Phase D) | Student to confirm (proposed by Claude) |
| 2026-12-30 | Map filters: programme, Algerian institution, period, projects all / submitted or later / accepted; marker radius = 8 + 6 × √projects (area grows with the count) | Brief §2.6 | Full prompt |
| 2026-12-30 | Partner page: the gestionnaire and the admin now get links to the read-only consultation page of each shared project (Phase D showed plain titles because that page did not exist yet) | Demo path Europe → Sweden → Lund → project | Student (proposed by Claude) |

Pending decisions (see `docs/GAP_REPORT.md` §6): Q1–Q4, Q6–Q8.
