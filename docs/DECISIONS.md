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

Pending decisions (see `docs/GAP_REPORT.md` §1 and §6): UI language (C1), Q1–Q8.
