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

Pending decisions (see `docs/GAP_REPORT.md` §6): Q1–Q4, Q6–Q8.
