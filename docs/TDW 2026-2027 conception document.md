# TDW 2026-2027 — Conception document

Dec 12, 2026 · @HADJI SidAli

## 1. Executive summary

The platform is a **national tracking and decision-support register**: it does not submit applications to anybody. Holders record ideas (intentions) and projects, declare when they submitted them *outside* the platform, and record the external decision. Institution managers supervise and fill gaps. Ministry users read consolidated data, filter it and analyse why projects fail.

The conception rests on five decisions you can defend at the demo:

1. **One `projects` table, one `status` column, eight statuses** (intention, draft, preparation, submitted, evaluation, accepted, refused, abandoned). An intention is a project row in its earliest status, so converting it to a draft is a status change, not a copy.
2. **Paths are free, gates are data.** A project may start as an intention, a draft, or directly as *submitted*. What stops a transition is missing information (e.g. no call or no submission date), not a forced sequence.
3. **Every status change goes through one method** (`ProjectWorkflow::changeStatus()`), which writes the new status, a `project_status_history` row and, for abandonment or refusal, the failure reasons, in one transaction. History is what makes conversion rates and "never submitted" counts possible.
4. **Failure is typed by stage.** Abandoned from *intention* = intention never realised; abandoned from *draft/preparation* = never submitted; *refused* = submitted and rejected. The same `failure_reasons` list serves all three, with `stage_at_failure` keeping them apart.
5. **Budget depends on the project type.** `project_types.budget_rule` = `none` (ICM mobility, hidden), `optional`, or `required` (research, required only once submitted).

Scope is sized for one student and a demo on **17 January 2027**, about five weeks from today. The roadmap in section 12 therefore puts the graded core (P0/P1) first and keeps innovation ideas small.

Labels used throughout: **\[M\]** mandatory (official PDF) · **\[C\]** clarification (Dellys notes) · **\[R\]** recommended · **\[O\]** optional / future.

## 2. Problem and objectives

Today, information about international and research projects is scattered across institutions, so the ministry cannot see how many ideas never became applications, how many applications were never sent, or why submitted ones fail.

| # | Objective | Source |
| --- | --- | --- |
| O1 | Centralise project information from every Algerian institution in one database | \[M\] intro |
| O2 | Track each project's position in the lifecycle and its full history | \[M\] §1, §2 |
| O3 | Detect intentions never realised and drafts never submitted | \[M\] §2 |
| O4 | Record reasons for abandonment, non-submission and refusal, plus evaluator comments | \[M\] §2, §5 |
| O5 | Give the ministry a national table, a dashboard and failure analysis | \[M\] §3, §4, §5 |
| O6 | Map and analyse international partners | \[M\] §6, §7 |
| O7 | Identify holders who need support, so the institution can contact them outside the platform | \[M\] §5 + \[C\] |

**Non-objectives.** The platform does not send applications to funders \[C\], does not manage funding negotiation or financial execution \[C\], and is not a project-execution tool (tasks, deliverables, Gantt) \[C: "global supervision, not management"\].

## 3. Scope and business rules

### 3.1 Business concepts

| Concept | Meaning | Example | Source |
| --- | --- | --- | --- |
| Intention | An idea. The holder wants to take part in a programme but may not know how to apply. Only a title, a type and the institution are required. | Dr. Benali (USTHB) wants to join Erasmus+ with a Spanish university but has no partner yet; she ticks "I need help finding a partner". | \[M\] §2, \[C\] |
| Draft | The holder decides to turn the idea into a real project record and starts filling it. | Dr. Benali now has a partner (Univ. of Granada) and a programme, and enters a summary. | \[C\] |
| Preparation | The holder completes the record before the external deadline: partners, budget if needed, documents. | She uploads the draft proposal PDF and sets the estimated budget. | \[M\] §2, \[C\] |
| Submitted | The holder **declares** that the application was sent through the funder's own portal. The platform stores the date and external reference only. | "Submitted on 2027-02-14 via the EU Funding & Tenders portal, ref. 101234567". | \[M\] §1, \[C\] |
| Evaluation | The funder is evaluating. Optional step: a project may go from submitted straight to a decision. | Panel review announced. | \[M\] §2 |
| Accepted / Refused | The external decision. Recorded by the holder, or by the manager if the holder does not. A refusal needs at least one failure reason. | Refused: "insufficient partners" + evaluator comment. | \[M\] §1, §2, \[C\] |
| Abandoned | The project stopped before submission. The stage at which it stopped tells *intention not realised* from *never submitted*. | A draft abandoned because the call deadline passed. | \[M\] §2 |
| Archived | A flag, not a status. The row is hidden from working lists but never deleted, and still counts in statistics. | An accepted 2024 project is archived in 2026. | \[M\] §1 |
| Direct declaration | A project entered straight as *submitted* (or later) without earlier stages. | A professor registers a PHC Tassili project he already submitted last month. | \[C\] |

### 3.2 Business rules

| ID | Rule | Source |
| --- | --- | --- |
| BR1 | The platform never transmits an application to a funder; "submit" always means "declare an external submission". | \[C\] |
| BR2 | A project is editable only while its status is intention, draft or preparation. From submitted on, only the lifecycle, the decision, evaluator comments and evaluation documents can be added. | \[M\] §1 |
| BR3 | No project, document, partner or history row is ever deleted; archiving replaces deletion. | \[M\] §1 |
| BR4 | Every status change creates one history row (who, when, from, to, comment, on-behalf flag). | \[M\] §2 |
| BR5 | Abandonment and refusal require at least one reason from the reference list; a free comment is optional. | \[M\] §2 |
| BR6 | The holder controls intention → draft → preparation → submitted. | \[C\] |
| BR7 | The holder records acceptance/refusal; if not, the institution manager may record it, and the history shows it was done on the holder's behalf. | \[C\] |
| BR8 | A project may be declared submitted directly, without earlier stages. | \[C\] |
| BR9 | Budget visibility follows the project type: hidden, optional or required (required only from submission). Budget is an estimate only. | \[C\] |
| BR10 | A partner is created only if no partner with the same normalised name in the same country exists. | \[M\] §6 |
| BR11 | Each institution chooses whether its projects need manager validation before or after the submission declaration. | \[C\] |
| BR12 | An account that does not confirm its email within 24 hours is deleted. | \[C\] |
| BR13 | Projects of currently open calls are listed first; closed calls of earlier years appear only on request. | \[M\] §3 |
| BR14 | Public page texts and images come from the database. | \[M\] intro |

### 3.3 Contradictions and ambiguities between the sources

| # | Issue | How this conception handles it |
| --- | --- | --- |
| A1 | The PDF says institutions "prepare, classify and **submit**" projects; the notes say the platform does **not** submit. | The PDF itself says "déclarer une soumission effective". Both are consistent if "submit" = declare. No submission feature is built. |
| A2 | The PDF lists types "national, international, research, cooperation, mobility, training". National/international is a scope, the rest is a nature. | Two attributes: `project_types` (research, cooperation, mobility, training) and `projects.scope` (national / international). To confirm (Q1). |
| A3 | The PDF asks to record "budgets" for all projects; the notes say ICM projects need none. | `budget_rule` per type (BR9). |
| A4 | "Validation paramétrable" does not say *what* is validated. | Proposed: optional manager validation of a project before (or right after) the submission declaration. To confirm (Q2). |
| A5 | "If the holder does not want to say anything, the manager says the info." The holder may have no account. | The manager can create and edit projects on behalf of a holder; `holder_id` may be empty with a `holder_name` text. To confirm (Q3). |
| A6 | Partner field "établissement associé" is unclear: the partner's parent body, or the Algerian institution? | Stored as the partner's own parent organisation (`parent_organisation`); Algerian institutions come from the linked projects. To confirm (Q4). |
| A7 | "Drafts never submitted" vs abandoned: a forgotten draft is never explicitly abandoned. | Two indicators: *declared abandoned* and *stalled* (still before submission while its call is closed). |

## 4. User roles and permissions

Four roles, one per account, stored in `roles` and checked on the server in every controller action (`requireRole()`), never only by hiding buttons.

| Role | Scope of data | Main purpose | Demo account |
| --- | --- | --- | --- |
| Holder (porteur) | Own projects only | Declare intentions/projects, fill them, declare submission, record decision, see history | `user / user` \[M\] |
| Institution manager | Projects of **one** institution | Supervise, help holders, validate if configured, enter data on a holder's behalf, record missing decisions | `manager / manager` \[R\] |
| Ministry user | All institutions, **read-only** | National table, dashboard, failure analysis, partners, map | `ministry / ministry` \[R\] |
| Administrator | Whole system | Accounts, institutions, regions, reference lists, site content | `admin / admin` \[M\] |

### 4.1 Permission matrix

Own = the holder's projects; Inst = projects of the manager's institution; ✓ = allowed; – = not allowed.

| Action | Holder | Manager | Ministry | Admin |
| --- | --- | --- | --- | --- |
| Register, verify email, log in | ✓ | created by admin | created by admin | – (seeded) |
| Create intention / project / direct declaration | ✓ own | ✓ Inst, on behalf | – | – |
| Edit project (intention, draft, preparation only) | ✓ own | ✓ Inst, on behalf | – | – |
| Upload documents | ✓ own | ✓ Inst | – | – |
| Intention → draft → preparation | ✓ own | ✓ on behalf (logged) | – | – |
| Declare submitted | ✓ own | ✓ on behalf (logged) | – | – |
| Validate / reject a project (if institution requires it) | – | ✓ Inst | – | – |
| Record evaluation, accepted, refused + reasons | ✓ own | ✓ Inst, on behalf | – | – |
| Add evaluator comment / recommendation | ✓ own | ✓ Inst | – | – |
| Abandon (with reason) | ✓ own | ✓ Inst | – | – |
| Archive a finished project | ✓ own | ✓ Inst | – | ✓ |
| Restore from archive | – | – | – | ✓ |
| Register a partner / link it to a project | ✓ own | ✓ Inst | – | ✓ (merge duplicates) |
| Configure institution validation | – | ✓ own institution | – | ✓ |
| View institution projects and support requests | – | ✓ Inst | ✓ all | ✓ all |
| National table, dashboard, failure analysis, map | – | ✓ filtered to Inst \[R\] | ✓ | ✓ |
| Manage users, institutions, regions, types, programmes, calls, countries, failure reasons | – | – | – | ✓ |
| Manage public content and images | – | – | – | ✓ |
| Read audit log | – | own institution \[R\] | – | ✓ |

### 4.2 Institution-level validation \[C\]

Each institution stores one setting, `validation_mode`, chosen by its manager:

| Mode | Effect |
| --- | --- |
| `none` (default) | The holder declares submission alone. |
| `before_submission` | The holder must request validation in *preparation*; the manager validates or rejects with a comment; only a validated project can be declared submitted. A direct declaration enters as submitted with validation *pending*, and the manager confirms it. |
| `after_declaration` | The holder declares freely, then the manager confirms that the declaration is correct (catches false or mistaken declarations). |

Validation is a separate attribute (`validation_status`: not\_required, pending, validated, rejected), **not** a ninth lifecycle status, so the lifecycle stays exactly as in the PDF. A second optional setting, `validate_new_holders`, would let the manager approve holders who join the institution \[O\].

### 4.3 Manager entering data on a holder's behalf \[C\]

When a holder will not declare or update information, the manager of **the same institution** may do it. Safeguards:

- The manager cannot act outside their institution (checked with `project.institution_id = user.institution_id`).
- Every change made by someone other than the holder sets `on_behalf = 1` in the history row and writes an `audit_log` row with old and new values.
- The project page shows "recorded by the manager" next to the event, and the holder sees it in their history.
- If the holder has no account, `holder_id` stays empty and `holder_name` / `holder_email` hold the identity; an account created later can be linked by the admin.
- The decision rule (BR7) is implemented as: the manager may record a decision at any time, but the UI shows the button to the manager prominently only when the project has been in submitted/evaluation for more than 60 days or the call's result date has passed \[R\].

### 4.4 Registration and email verification \[C\]

1. The holder fills username, name, email, password, institution.
2. The account is stored with `email_verified_at = NULL` and a random token (only its SHA-256 hash is stored) with `verification_expires_at = now + 24 h`.
3. An email with the link `index.php?page=auth&action=verify&token=...` is sent.
4. Clicking the link sets `email_verified_at` and clears the token. Login refuses unverified accounts.
5. Unverified accounts older than 24 h are deleted. WAMP/XAMPP has no reliable scheduler, so a cleanup query runs at the start of each login and registration ("lazy cleanup") \[R\]; Windows Task Scheduler is the optional alternative \[O\].

These accounts never owned a project, so deleting them does not break BR3. Sending mail on XAMPP needs SMTP configuration; PHPMailer is an external library and needs the teacher's approval. In demo mode, the link is also written to `storage/mail.log` so the flow can be shown without a mail server (Q6).

## 5. Prioritized functional requirements

P0 makes the application work and carries the classroom penalties; P1 carries most of the graded points (§3, §4, §6, §7 of the PDF, 11 of 19 points); P2 finishes graded features and the UI; P3 is innovation. Every mandatory item stays in the list, even when its priority is P2.

| Priority | ID | Functionality | Description | Main user | Source | Dependencies |
| --- | --- | --- | --- | --- | --- | --- |
| P0 | F1 | Database and seed data | `TDW`, root/empty, utf8mb4\_bin, ≥3 meaningful rows per table, admin/admin and user/user | – | \[M\] rules | – |
| P0 | F2 | MVC skeleton | Front controller, router, request, base Controller/Model/View classes, layout | – | \[M\] | F1 |
| P0 | F3 | Authentication | Login/logout by username, password\_hash, sessions, CSRF tokens | All | \[M\] | F2 |
| P0 | F4 | Registration + email verification | Token link, 24 h expiry, lazy cleanup | Holder | \[C\] | F3 |
| P0 | F5 | Role-based access | `requireRole()` + institution scope check on every action | All | \[M\] | F3 |
| P0 | F6 | Reference data CRUD | Institutions, regions, types (with budget rule), programmes, calls, countries, failure reasons, support-need types | Admin | \[M\] §1 | F5 |
| P0 | F7 | Create intention | Minimal form + optional support needs | Holder, Manager | \[M\] §2, \[C\] | F6 |
| P0 | F8 | Create / edit project | Classification, institution, region (via institution), programme, call, holder, dates | Holder, Manager | \[M\] §1 | F6 |
| P0 | F9 | Conditional budget | Field hidden / optional / required from `budget_rule` | Holder | \[C\] | F8 |
| P0 | F10 | Lifecycle transitions + history | `changeStatus()` with transaction, history row, guards | Holder, Manager | \[M\] §2 | F8 |
| P0 | F11 | Declare external submission | Date, external reference, direct declaration allowed | Holder | \[M\] §1, \[C\] | F10 |
| P0 | F12 | Edit lock after submission | Server-side check of status before every update | – | \[M\] §1 | F10 |
| P0 | F13 | Record decision | Accepted / refused, holder or manager on behalf | Holder, Manager | \[M\] §1, \[C\] | F10 |
| P0 | F14 | Failure reasons | Abandon / refuse require reasons from the list + comment, stage recorded | Holder, Manager | \[M\] §2 | F10 |
| P0 | F15 | Archive only | Archive flag, no DELETE on business tables | Holder, Manager, Admin | \[M\] §1 | F8 |
| P0 | F16 | Personal history | Holder's projects and the timeline of each | Holder | \[M\] §1 | F10 |
| P1 | F17 | Project documents | Upload PDF/DOCX/XLSX with type, safe storage, permission-checked download | Holder | \[M\] §1 | F8 |
| P1 | F18 | Evaluator comments and recommendations | Stored per project, shown on the detail page | Holder, Manager | \[M\] §2, §5 | F13 |
| P1 | F19 | Institution validation settings | `validation_mode` + validate/reject screen | Manager | \[C\] | F10 |
| P1 | F20 | Manager workspace | Institution projects, support requests, stalled drafts, missing decisions | Manager | \[M\] §2, \[C\] | F10 |
| P1 | F21 | National table | All projects, open-call projects first, closed earlier calls on request, pagination | Ministry | \[M\] §3 | F10 |
| P1 | F22 | Search + combined filters (Ajax) | Title, institution, holder, programme; type, status, period, region, result | Ministry | \[M\] §3 | F21 |
| P1 | F23 | Project detail page | Data, partners, documents, history, reasons, evaluator comments | All | \[M\] §3 | F10 |
| P1 | F24 | National dashboard | Counts, rates, distributions, partners by region/country | Ministry | \[M\] §4 | F10, F27 |
| P1 | F25 | Partner directory | Name, country, continent, city, parent organisation; find-or-create | Holder, Admin | \[M\] §6 | F6 |
| P1 | F26 | Partner ↔ project link | Many-to-many with role (coordinator / partner) | Holder | \[M\] §6 | F25 |
| P1 | F27 | Partner analytics | Collaborations per country/continent, most active partners, submitted/accepted, filters | Ministry | \[M\] §6 | F26 |
| P1 | F28 | Interactive world map | Leaflet + OSM, markers per country, continent → country zoom, popup lists, links | Ministry | \[M\] §7 | F26 |
| P2 | F29 | Failure analysis page | Reasons by stage, top reasons, comparison by programme/institution, charts and tables | Ministry | \[M\] §5 | F14 |
| P2 | F30 | Support-needs analysis | Counts by need type, institution, stage | Ministry, Manager | \[M\] §5 | F7 |
| P2 | F31 | Dynamic public content | Home texts, slider images, news, managed by admin | Admin | \[M\] intro | F6 |
| P2 | F32 | Charts | Bar, pie, line, pipeline (library only with approval) | Ministry | \[M\] §4 | F24 |
| P2 | F33 | Institution comparison | Same KPIs side by side for 2–3 institutions | Ministry | \[M\] §3, §5 | F24 |
| P2 | F34 | Audit log screen | Who changed what, especially on-behalf edits | Admin | \[R\] | F10 |
| P3 | F35 | Readiness checklist | Percentage of required fields filled before submission | Holder | \[R\] | F8 |
| P3 | F36 | Pipeline (funnel) view | Counts per stage as a funnel | Ministry | \[R\], PDF "pipeline" | F24 |
| P3 | F37 | Stalled-project alerts | Highlight drafts whose call has closed | Manager | \[R\] | F20 |
| P3 | F38 | CSV export of the national table | Download filtered rows | Ministry | \[O\] | F22 |
| P3 | F39 | Duplicate-partner merge tool | Admin merges two similar partners | Admin | \[O\] | F25 |

**Why the recommended features are realistic.** F34 is one table and one list screen. F35 is a PHP function counting filled fields per stage. F36 reuses the dashboard counts. F37 is one SQL condition on call close dates. F38 is `fputcsv()` on the existing filter query. F39 is the only one with real risk (re-pointing foreign keys) and is left for later.

## 6. Project lifecycle

The lifecycle has three entry points and four end states; the server only checks that the data needed for the target status is present.

```mermaid
stateDiagram-v2
    [*] --> intention : holder has an idea
    [*] --> draft : holder starts a project
    [*] --> submitted : direct declaration
    intention --> draft : holder
    intention --> abandoned : reason required
    draft --> preparation : holder
    draft --> submitted : declare (data complete)
    draft --> abandoned : reason required
    preparation --> submitted : declare (+ validation if required)
    preparation --> abandoned : reason required
    submitted --> evaluation : holder or manager
    submitted --> accepted : decision
    submitted --> refused : decision + reason
    evaluation --> accepted : decision
    evaluation --> refused : decision + reason
    accepted --> [*]
    refused --> [*]
    abandoned --> [*]
    note right of abandoned
        stage_at_failure = intention -> intention never realised
        stage_at_failure = draft/preparation -> never submitted
    end note
```

Intention → submitted is deliberately absent: a declared submission needs a programme, a call and a summary, so the holder passes through a draft form (it can be done in one sitting). Archiving is a flag allowed only on accepted, refused or abandoned projects.

### 6.1 Transition table

| From → To | Who | Required information | Editing after | Reasons recorded |
| --- | --- | --- | --- | --- |
| (new) → intention | Holder; manager on behalf | Title, type, institution; optional programme, support needs, idea text | Editable | – |
| (new) → draft | Holder; manager on behalf | Title, type, institution, scope | Editable | – |
| (new) → submitted | Holder; manager on behalf | All draft fields + programme, call, summary, ≥1 partner if international, budget if `required`, submission date, external reference (optional) | Locked | – |
| intention → draft | Holder (manager on behalf) | Scope, programme (may stay empty) | Editable | – |
| draft → preparation | Holder | Programme, call, summary | Editable | – |
| draft/preparation → submitted | Holder (manager on behalf) | Same as direct declaration; if `validation_mode = before_submission`, `validation_status = validated` | Locked | – |
| intention/draft/preparation → abandoned | Holder or manager | ≥1 failure reason, optional comment | Locked | Yes, `stage_at_failure` = previous status |
| submitted → evaluation | Holder or manager | Optional date | Locked | – |
| submitted/evaluation → accepted | Holder; manager if holder did not | Decision date; optional evaluator comment, awarded budget \[O\] | Locked | – |
| submitted/evaluation → refused | Holder; manager if holder did not | Decision date, ≥1 failure reason, optional evaluator comment | Locked | Yes, `stage_at_failure` = evaluation |
| accepted/refused/abandoned → archived (flag) | Holder, manager, admin | – | Read-only | – |

Backward moves (e.g. preparation → draft) and re-opening an abandoned project are **not** in the sources; they are left out and listed as Q5.

### 6.2 Which fields may be empty, by stage

| Field | intention | draft | preparation | submitted and after |
| --- | --- | --- | --- | --- |
| title, project\_type\_id, institution\_id | required | required | required | required |
| holder\_id **or** holder\_name | required | required | required | required |
| scope | empty | required | required | required |
| programme\_id | optional | optional | required | required |
| call\_id | empty | optional | required | required |
| summary | optional (idea text) | optional | required | required |
| estimated\_budget | hidden | per rule, optional | per rule, optional | required if `budget_rule = required` |
| partners | optional | optional | optional | ≥1 if scope = international |
| submission\_date | empty | empty | empty | required |
| decision\_date | empty | empty | empty | required for accepted/refused |

These rules live in one PHP method, `ProjectWorkflow::missingFieldsFor($targetStatus)`, so the database columns stay nullable and the same method feeds the readiness checklist (F35).

### 6.3 Conditional budget \[C\]

| Project type | `budget_rule` | Form behaviour |
| --- | --- | --- |
| Mobility (ICM, student and staff mobility) | `none` | Budget field hidden; any value sent is ignored and stored as NULL |
| Training | `optional` | Field shown, never required |
| Cooperation | `optional` | Field shown, never required |
| Research | `required` | Field shown, optional in draft/preparation, required to declare submission |

Source: the notes give only "ICM: no budget" and "research: an estimate". The `optional` rule for training and cooperation, and "required only from submission" for research, were added by Claude to complete them (to confirm with the professor, Q9).

The form reads the rule with jQuery when the type changes (rules sent in a `data-budget-rule` attribute on each `<option>`), and the server re-checks it in `missingFieldsFor()`. The value is an **estimate** (`DECIMAL(12,2)` + currency DZD/EUR); the platform does not track funding negotiation or spending.

## 7. Workflows

Each workflow lists its actors and the database operations; every status change below runs inside `ProjectWorkflow::changeStatus()` (one transaction).

### W1. Registration and email verification

```mermaid
flowchart LR
    A[Holder fills form] --> B{Username/email free?}
    B -- no --> A
    B -- yes --> C[INSERT users<br/>verified = NULL<br/>token hash, expires +24h]
    C --> D[Send email / write mail.log]
    D --> E{Link clicked within 24 h?}
    E -- yes --> F[UPDATE users<br/>email_verified_at = NOW]
    F --> G[Login allowed]
    E -- no --> H[Lazy cleanup:<br/>DELETE unverified users > 24 h]
```

Actors: holder, system. Tables: `users`, `audit_log` (account created).

### W2. Creating an intention and requesting assistance

```mermaid
flowchart LR
    A[Holder: New intention] --> B[Title, type, idea text,<br/>optional programme]
    B --> C[Tick support needs:<br/>partner search, writing, budget...]
    C --> D[INSERT projects status=intention<br/>INSERT project_status_history]
    D --> E[INSERT project_support_needs]
    E --> F[Manager dashboard lists<br/>intentions needing help]
    F --> G[Manager contacts holder<br/>outside the platform]
    G --> H[UPDATE project_support_needs<br/>handled_at, handled_by]
```

Actors: holder, manager. The help itself happens outside the platform \[C\]; the platform records the need and that it was handled.

### W3. Converting an intention into a draft

```mermaid
flowchart LR
    A[Holder opens intention] --> B[Click: Start project]
    B --> C{Status = intention<br/>and user is holder?}
    C -- no --> X[403]
    C -- yes --> D[Fill scope, programme]
    D --> E[UPDATE projects status=draft<br/>INSERT history intention->draft]
```

Same row, same id: the project keeps its creation date, so the time from idea to submission can be measured.

### W4. Completing project preparation

```mermaid
flowchart LR
    A[Draft] --> B[Choose programme + call,<br/>write summary]
    B --> C[UPDATE projects status=preparation<br/>INSERT history]
    C --> D[Add partners: find-or-create<br/>INSERT project_partners]
    D --> E[Upload documents<br/>INSERT project_documents]
    E --> F[Budget if type rule allows]
    F --> G[Readiness checklist shows<br/>missing fields]
```

### W5. Declaring an externally submitted project

```mermaid
flowchart TD
    A{Entry point} -->|existing draft/preparation| B[Click: Declare submission]
    A -->|new, already submitted| C[Direct declaration form]
    B --> D[Submission date, external ref]
    C --> D
    D --> E{missingFieldsFor submitted<br/>is empty?}
    E -- no --> F[Show missing fields]
    E -- yes --> G{Institution mode =<br/>before_submission and<br/>not validated?}
    G -- yes, from preparation --> H[Ask validation first]
    G -- no --> I[UPDATE projects status=submitted,<br/>submission_date, locked<br/>INSERT history]
    G -- direct declaration --> J[Status=submitted,<br/>validation_status=pending]
```

### W6. Recording evaluation and final decision

```mermaid
flowchart LR
    A[Submitted] --> B{Who records?}
    B -- holder --> C[Choose evaluation/accepted/refused]
    B -- manager, holder silent --> C2[Same form, on_behalf=1]
    C --> D{Refused?}
    C2 --> D
    D -- yes --> E[Select >=1 failure reason<br/>+ evaluator comment]
    D -- no --> F[Decision date,<br/>optional comment]
    E --> G[UPDATE projects<br/>INSERT history<br/>INSERT project_failures<br/>INSERT project_evaluations]
    F --> G
```

### W7. Abandoned intention or never-submitted project

```mermaid
flowchart LR
    A[Intention / draft / preparation] --> B[Holder or manager:<br/>Abandon]
    B --> C[Select >=1 reason:<br/>deadline, partners, budget...]
    C --> D[UPDATE projects status=abandoned<br/>INSERT history<br/>INSERT project_failures<br/>stage_at_failure = old status]
    A -.no action, call closed.-> S[Shown as stalled<br/>in manager + ministry views]
```

"Stalled" is computed, never stored: `status IN (intention, draft, preparation) AND call.close_date < CURDATE()`.

### W8. National manager consultation and analysis

```mermaid
flowchart LR
    A[Ministry login] --> B[Dashboard: KPIs, charts]
    B --> C[National table]
    C --> D[Type search + filters]
    D --> E[Ajax GET national/search<br/>SELECT with WHERE built<br/>from non-empty filters]
    E --> C
    C --> F[Project detail:<br/>history, reasons, comments]
    B --> G[Failure analysis]
    B --> H[Partners / map]
```

Read-only: only `SELECT` queries; filters arrive as GET parameters and are bound with prepared statements.

### W9. Partner registration and association

```mermaid
flowchart LR
    A[Holder types partner name] --> B[Ajax autocomplete:<br/>SELECT partners LIKE name]
    B --> C{Found?}
    C -- yes --> D[Pick existing partner]
    C -- no --> E[Enter country, city,<br/>parent organisation]
    E --> F{Same normalised name<br/>+ country exists?}
    F -- yes --> D
    F -- no --> G[INSERT partners]
    G --> D
    D --> H[INSERT project_partners<br/>role = coordinator/partner]
```

The database `UNIQUE (name_normalized, country_id)` is the final safety net if two users insert at the same moment.

### W10. Institutional validation

```mermaid
flowchart LR
    A[Manager sets validation_mode<br/>UPDATE institutions] --> B[Holder in preparation:<br/>Request validation]
    B --> C[UPDATE projects<br/>validation_status = pending]
    C --> D{Manager decision}
    D -- validate --> E[validation_status = validated<br/>validated_by, validated_at]
    D -- reject --> F[validation_status = rejected<br/>+ comment, holder edits again]
    E --> G[Holder may declare submission]
    F --> B
```

Each validation decision also writes an `audit_log` row.

## 8. Database conception

Twenty tables: 8 reference tables managed by the admin, 9 project tables, 1 partner table, 2 system tables. Institution validation settings are two columns on `institutions` rather than a separate table, because each institution has exactly one setting (a 1–1 table would add a join and nothing else).

### 8.1 Table inventory

| Table | Purpose | Main columns | PK / FKs | Constraints |
| --- | --- | --- | --- | --- |
| `roles` | The four roles | code (holder, manager, ministry, admin), label | id | UNIQUE code |
| `regions` | Algerian regions | name (Centre, Est, Ouest, Sud) | id | UNIQUE name |
| `institutions` | Universities, schools, research centres | name, acronym, type, wilaya, region\_id, validation\_mode ENUM(none, before\_submission, after\_declaration), validate\_new\_holders TINYINT, is\_active | id; region\_id → regions | UNIQUE acronym |
| `users` | All accounts | username, email, password\_hash, first\_name, last\_name, role\_id, institution\_id NULL, email\_verified\_at NULL, verification\_token\_hash NULL, verification\_expires\_at NULL, is\_active, created\_at | id; role\_id → roles; institution\_id → institutions | UNIQUE username, UNIQUE email; institution required for holder/manager (checked in PHP) |
| `project_types` | Nature of the project | name, code, budget\_rule ENUM(none, optional, required) | id | UNIQUE code |
| `programmes` | Funding programmes | name, acronym, funder, scope ENUM(national, international), website | id | UNIQUE acronym |
| `calls` | One call of a programme in a given year | programme\_id, title, year, open\_date, close\_date, result\_date NULL | id; programme\_id → programmes | UNIQUE (programme\_id, title) |
| `countries` | Countries for partners and the map | iso2, name\_fr, name\_en, continent ENUM(Africa, Europe, Asia, North America, South America, Oceania), lat, lng | id | UNIQUE iso2 |
| `projects` | Intentions and projects (one row each) | reference, title, summary, project\_type\_id, scope NULL, institution\_id, holder\_id NULL, holder\_name NULL, holder\_email NULL, programme\_id NULL, call\_id NULL, status ENUM(8 values), estimated\_budget DECIMAL(12,2) NULL, currency CHAR(3) NULL, submission\_date NULL, external\_reference NULL, decision\_date NULL, validation\_status ENUM(not\_required, pending, validated, rejected), validated\_by NULL, validated\_at NULL, validation\_comment NULL, is\_archived TINYINT, archived\_at NULL, archived\_by NULL, created\_by, created\_at, updated\_at | id; FKs to project\_types, institutions, users (holder, created\_by, validated\_by, archived\_by), programmes, calls | UNIQUE reference; CHECK estimated\_budget >= 0 |
| `project_status_history` | Every status change | project\_id, from\_status NULL, to\_status, changed\_by, on\_behalf TINYINT, comment NULL, changed\_at | id; project\_id → projects; changed\_by → users | INDEX (project\_id, changed\_at), INDEX (to\_status) |
| `failure_reasons` | Reference list of causes | code, label, category (eligibility, partners, deadline, budget, scientific quality, evaluation criteria, other) | id | UNIQUE code |
| `project_failures` | Reasons attached to an abandonment or refusal | project\_id, failure\_reason\_id, stage\_at\_failure ENUM(intention, draft, preparation, evaluation), comment NULL, recorded\_by, recorded\_at | id; FKs to projects, failure\_reasons, users | UNIQUE (project\_id, failure\_reason\_id, stage\_at\_failure) |
| `support_need_types` | Kinds of help a holder can ask for | code, label (partner search, proposal writing, budget estimate, administrative procedure, language) | id | UNIQUE code |
| `project_support_needs` | Help requested for a project | project\_id, support\_need\_type\_id, comment NULL, requested\_at, handled\_by NULL, handled\_at NULL | id; FKs to projects, support\_need\_types, users | UNIQUE (project\_id, support\_need\_type\_id) |
| `partners` | International partner organisations | name, name\_normalized, country\_id, city, parent\_organisation NULL, partner\_type ENUM(university, research centre, company, NGO, public body), website NULL, created\_by, created\_at | id; country\_id → countries | **UNIQUE (name\_normalized, country\_id)** |
| `project_partners` | Many-to-many projects ↔ partners | project\_id, partner\_id, role ENUM(coordinator, partner, associate), added\_at | id; FKs to projects, partners | UNIQUE (project\_id, partner\_id) |
| `project_documents` | Files attached to a project | project\_id, doc\_type ENUM(proposal, budget sheet, agreement letter, evaluation report, other), original\_name, stored\_name, mime\_type, size\_bytes, uploaded\_by, uploaded\_at, is\_archived | id; FKs to projects, users | UNIQUE stored\_name |
| `project_evaluations` | Evaluator comments and recommendations | project\_id, kind ENUM(comment, recommendation), content, score NULL, source NULL (panel, agency), received\_date NULL, recorded\_by, recorded\_at | id; FKs to projects, users | – |
| `site_contents` | Dynamic public texts and images | content\_key (home\_intro, about, slide\_1...), title, body, image\_path NULL, position, is\_active, updated\_by | id | UNIQUE content\_key |
| `audit_log` | Sensitive actions | user\_id, action, entity, entity\_id, old\_values TEXT NULL, new\_values TEXT NULL, ip, created\_at | id; user\_id → users | INDEX (entity, entity\_id) |

Countries carry the continent as an ENUM: a 6-row `continents` table would only add a join. Region is reached through the institution, never stored on the project (no duplicated data).

### 8.2 ER diagram

```mermaid
erDiagram
    regions ||--o{ institutions : contains
    roles ||--o{ users : has
    institutions ||--o{ users : employs
    institutions ||--o{ projects : owns
    users ||--o{ projects : holds
    project_types ||--o{ projects : classifies
    programmes ||--o{ calls : opens
    programmes ||--o{ projects : funds
    calls ||--o{ projects : targets
    projects ||--o{ project_status_history : logs
    users ||--o{ project_status_history : changes
    projects ||--o{ project_failures : explains
    failure_reasons ||--o{ project_failures : typed_by
    projects ||--o{ project_support_needs : requests
    support_need_types ||--o{ project_support_needs : typed_by
    projects ||--o{ project_partners : involves
    partners ||--o{ project_partners : joins
    countries ||--o{ partners : located_in
    projects ||--o{ project_documents : attaches
    projects ||--o{ project_evaluations : receives
    users ||--o{ audit_log : performs

    regions { int id PK
        varchar name }
    institutions { int id PK
        varchar name
        varchar acronym
        int region_id FK
        enum validation_mode
        tinyint validate_new_holders }
    roles { int id PK
        varchar code }
    users { int id PK
        varchar username
        varchar email
        varchar password_hash
        int role_id FK
        int institution_id FK
        datetime email_verified_at }
    project_types { int id PK
        varchar name
        enum budget_rule }
    programmes { int id PK
        varchar name
        enum scope }
    calls { int id PK
        int programme_id FK
        smallint year
        date close_date }
    countries { int id PK
        char iso2
        varchar name_fr
        enum continent
        decimal lat
        decimal lng }
    projects { int id PK
        varchar reference
        varchar title
        int project_type_id FK
        int institution_id FK
        int holder_id FK
        int programme_id FK
        int call_id FK
        enum status
        decimal estimated_budget
        enum validation_status
        tinyint is_archived }
    project_status_history { int id PK
        int project_id FK
        enum from_status
        enum to_status
        int changed_by FK
        tinyint on_behalf
        datetime changed_at }
    failure_reasons { int id PK
        varchar code
        varchar label }
    project_failures { int id PK
        int project_id FK
        int failure_reason_id FK
        enum stage_at_failure }
    support_need_types { int id PK
        varchar label }
    project_support_needs { int id PK
        int project_id FK
        int support_need_type_id FK
        datetime handled_at }
    partners { int id PK
        varchar name
        varchar name_normalized
        int country_id FK
        varchar city }
    project_partners { int id PK
        int project_id FK
        int partner_id FK
        enum role }
    project_documents { int id PK
        int project_id FK
        varchar stored_name
        enum doc_type }
    project_evaluations { int id PK
        int project_id FK
        enum kind
        text content }
    site_contents { int id PK
        varchar content_key
        varchar image_path }
    audit_log { int id PK
        int user_id FK
        varchar action
        varchar entity
        int entity_id }
```

The relationships to explain at the demo:

- **Institution → projects (1–N):** the key to every manager permission and every "by institution" statistic; region comes from the institution.
- **Project → history (1–N):** the current status is a column for fast filtering, history is the memory. Conversion rates and "was once an intention" questions read the history.
- **Projects ↔ partners (N–N through `project_partners`):** one partner can work with many projects and institutions, so it is stored once and linked; this is what deduplication protects.
- **Project → failures (1–N):** a refusal may have several causes, so reasons are rows, not one column.
- **Programme → calls (1–N):** the call's dates decide "current call first" (BR13) and "stalled" (A7).

### 8.3 Constraints and conventions

Mandatory \[M\]:

- Database `TDW`, user `root`, empty password; `CREATE DATABASE TDW CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;` and `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin` on **every** table (also check columns after phpMyAdmin edits).
- XAMPP or WAMP; import/export with phpMyAdmin; the dump is `sql/tdw.sql`.
- At least 3 meaningful rows per table; accounts `admin/admin` and `user/user`, stored with `password_hash()`.

Recommended \[R\]:

- InnoDB everywhere (foreign keys and transactions). FKs use `ON DELETE RESTRICT` on business tables, so a stray DELETE fails instead of losing history.
- `utf8mb4_bin` is **case-sensitive**: a search for "erasmus" will not match "Erasmus". Use `LOWER(title) LIKE LOWER(?)` in searches, and `name_normalized` (lower case, no accents, single spaces, computed in `Partner::normalize()`) for partner uniqueness.
- Indexes: `projects(status)`, `projects(institution_id, status)`, `projects(call_id)`, `projects(is_archived)`, `project_status_history(project_id, changed_at)`, `project_partners(partner_id)`.
- Types: `DATE` for business dates (submission, decision, call dates), `DATETIME` for events (history, uploads), `DECIMAL(12,2)` for budgets (never FLOAT), `DECIMAL(9,6)` for coordinates.
- Files: random `stored_name` (`bin2hex(random_bytes(16))` + extension), whitelist of extensions and MIME types, 10 MB limit, folder outside the web root if the setup allows it, otherwise `uploads/` with an empty `index.html`; downloads always go through `DocumentController::download()`, which checks permissions.
- No `DELETE` on projects, history, failures, partners, documents, evaluations. The only DELETE in the application is the cleanup of unverified users.

### 8.4 Example data

**Users and roles**

| username | role | institution | note |
| --- | --- | --- | --- |
| admin | admin | – | password admin \[M\] |
| user | holder | USTHB | password user \[M\]; Dr. Amina Benali |
| manager | manager | USTHB | validation\_mode = before\_submission |
| ministry | ministry | – | MESRS, Direction de la coopération |
| k.haddad | holder | Université Frères Mentouri Constantine 1 | Pr. Karim Haddad |
| s.meziane | holder | Université d'Oran 1 Ahmed Ben Bella | Dr. Sarah Meziane |

**Institutions and regions**

| Institution | Acronym | Wilaya | Region | validation\_mode |
| --- | --- | --- | --- | --- |
| Université des Sciences et de la Technologie Houari Boumediene | USTHB | Alger | Centre | before\_submission |
| École nationale Supérieure d'Informatique | ESI | Alger | Centre | none |
| Université Frères Mentouri Constantine 1 | UFMC1 | Constantine | Est | none |
| Université d'Oran 1 Ahmed Ben Bella | UO1 | Oran | Ouest | after\_declaration |
| Université Kasdi Merbah Ouargla | UKMO | Ouargla | Sud | none |

**Project types:** Recherche (required) · Coopération (optional) · Mobilité ICM (none) · Formation (optional).

**Programmes and calls:** Erasmus+ KA171 ICM (international) – call 2026, closes 2026-02-26 · Erasmus+ CBHE (international) – call 2027 · PHC Tassili (Algeria–France, international) – call 2027 · PRIMA (Mediterranean research) – call 2027 · Horizon Europe (international) – call 2027 · PRFU (national research projects, national) – call 2026. Exact call dates in the seed are illustrative and must be labelled as such.

**Projects at different stages**

| Ref | Title | Type | Institution | Status | Note |
| --- | --- | --- | --- | --- | --- |
| P-2027-001 | Smart irrigation for Saharan agriculture | Recherche | UKMO | intention | needs partner search |
| P-2027-002 | Mobilité doctorants USTHB–Granada | Mobilité ICM | USTHB | draft | no budget field |
| P-2027-003 | AI for early detection of olive tree diseases | Recherche | UFMC1 | preparation | PRIMA 2027, budget 450 000 EUR |
| P-2027-004 | Cybersecurity curriculum with Lund University | Formation | ESI | submitted | direct declaration |
| P-2026-005 | Renewable microgrids for rural Algeria | Recherche | USTHB | evaluation | PHC Tassili |
| P-2026-006 | Staff mobility Oran–Porto | Mobilité ICM | UO1 | accepted | Erasmus+ KA171 |
| P-2026-007 | Water desalination membranes | Recherche | UFMC1 | refused | reasons: insufficient partners, budget not justified |
| P-2026-008 | Digital humanities archive | Coopération | UO1 | abandoned | from draft: deadline missed |
| P-2026-009 | Joint master in data science | Formation | ESI | abandoned | from intention: no partner found |

**Countries and partners**

| Partner | Country | Continent | City |
| --- | --- | --- | --- |
| Universidad de Granada | Spain | Europe | Granada |
| Lund University | Sweden | Europe | Lund |
| Université Paris-Saclay | France | Europe | Gif-sur-Yvette |
| Universidade do Porto | Portugal | Europe | Porto |
| Université de Tunis El Manar | Tunisia | Africa | Tunis |
| Université Laval | Canada | North America | Québec |

**Failure reasons (from PDF §2):** ELIG ineligibility · PARTN insufficient or missing partners · DEADL deadline missed · BUDG budget not justified · SCIQ insufficient scientific quality · EVAL evaluation criteria not met · ADMIN incomplete administrative file · OTHER other (comment required).

## 9. MVC architecture

Plain PHP classes with one entry point (`index.php`), no framework, no Composer and no `.htaccess` (the PDF warns against it). URLs look like `index.php?page=project&action=show&id=12`.

### 9.1 Folder structure

```text
tdw/
├── index.php              front controller: session, config, autoloader, Router::dispatch()
├── config/config.php      DB settings (TDW, root, ''), base URL, upload limits, mail mode
├── core/                  reusable framework classes (written once)
│   ├── Database.php       one shared PDO connection
│   ├── Router.php         page/action -> Controller::method
│   ├── Request.php        wraps $_GET, $_POST, $_FILES, isAjax(), isPost()
│   ├── Controller.php     abstract: render(), json(), redirect(), requireRole()
│   ├── Model.php          abstract: find(), all(), insert(), update() with $fillable
│   ├── View.php           abstract: render(), e() for escaping, layout()
│   ├── Auth.php           login, logout, current user, role checks
│   ├── Csrf.php           token create / check
│   ├── Mailer.php         mail() or log-file mode
│   └── Helpers.php        dates, formatting, normalisation
├── app/
│   ├── controllers/       one class per feature area
│   ├── models/            one class per table (+ Statistics)
│   └── views/
│       ├── layouts/       MainLayout (header, menu by role, footer)
│       ├── components/    TableView, FormView, PaginationView, StatTileView, ChartView, StatusBadgeView
│       └── pages/         ProjectShowView, DashboardView, MapView...
├── public/
│   ├── css/               base.css, layout.css, components.css
│   ├── js/                jquery, app.js, filters.js, dashboard.js, map.js, project-form.js
│   └── img/               uploaded site images (paths stored in site_contents)
├── uploads/               project documents (random names, index.html inside)
├── storage/mail.log       demo copy of sent emails
└── sql/tdw.sql            schema + seed, imported with phpMyAdmin
```

### 9.2 Model, View, Controller in this project

| Layer | Rule | Example in this project |
| --- | --- | --- |
| Model | All SQL, prepared statements, business rules on data; no HTML, no `$_POST` | `ProjectWorkflow::changeStatus($id, $to, $userId, $reasons)` opens a transaction, checks the transition, updates `projects`, inserts history and failures, commits |
| View | A class that receives data and prints HTML; every value through `$this->e()`; no SQL | `ProjectShowView` prints the project card, the timeline from the history array and the reasons table |
| Controller | Reads the request, checks role and ownership, calls models, picks a view or returns JSON; no SQL, no HTML | `ProjectController::declareSubmission()` checks CSRF and role, calls `ProjectWorkflow::missingFieldsFor('submitted')`, then `changeStatus()`, then redirects |

A simple way to say it at the demo: the controller *decides*, the model *knows the data*, the view *shows*.

### 9.3 Main classes

| Controller | Actions (examples) | Models used | Views |
| --- | --- | --- | --- |
| HomeController | index, page | SiteContent | HomeView |
| AuthController | login, logout, register, verify | User, Institution | LoginView, RegisterView |
| ProjectController (+ ProjectStatusController, ProjectPartnerController, common checks in ProjectBaseController, form reading in ProjectForm) | index, show, createIntention, createDraft, declareDirect, edit; convert, updateStatus, addEvaluation; addPartner, removePartner | Project, ProjectWorkflow, ProjectStatusHistory, ProjectFailure, ProjectSupportNeed, ProjectType, Programme, Call | MyProjectsView, ProjectFormView, ProjectShowView (+ ProjectSections, ProjectModals) |
| DocumentController | upload, download, archive | ProjectDocument | (redirect / file) |
| EvaluationController | add | ProjectEvaluation | (redirect) |
| PartnerController | index, search (Ajax), create, attach, show | Partner, Country, ProjectPartner | PartnerListView, PartnerShowView |
| ManagerController | index, validation, validate, reject, settings, supportRequests | Project, Institution, ProjectSupportNeed | ManagerHomeView, ValidationView |
| NationalController | table, search (Ajax JSON) | Project | NationalTableView |
| DashboardController | index, data (Ajax JSON) | Statistics | DashboardView |
| AnalysisController | failures, support | Statistics | FailureAnalysisView |
| MapController | index, countries (JSON), country (JSON) | Statistics, Partner | MapView |
| AdminController, ReferenceController (+ ReferenceForm), AdminUserController, ContentController, AuditController | dashboard, deleteProject; reference data through Ajax (regions, institutions, types, programmes, calls, countries, reasons, support needs, blocked domains); accounts; landing contents; audit | the matching models, AuditLog | AdminDashboardView, ReferenceView, UsersView, UserFormView... |

`Statistics` is a read-only model that holds every aggregate query of section 11, so the dashboard, analysis and map controllers stay thin.

### 9.4 Database connection

`Database::connect()` creates a PDO connection (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, real prepared statements, `charset=utf8mb4`) and `Database::disconnect()` closes it. The base `Model` has five reusable query functions (`select`, `selectOne`, `selectValue`, `run`, `insertRow`): each opens a connection, binds the values with `bindParam()`, runs the query and closes the connection. A transaction keeps one connection open from `beginTransaction()` to `commit()` and passes it to every query it contains, those of other models included.

### 9.5 How a request travels

```mermaid
sequenceDiagram
    participant B as Browser
    participant I as index.php
    participant R as Router
    participant C as ProjectController
    participant M as Project model
    participant D as MySQL TDW
    participant V as ProjectShowView
    B->>I: GET index.php?page=project&action=show&id=12
    I->>R: dispatch(Request)
    R->>C: show()
    C->>C: requireRole + canView(project)
    C->>M: findWithDetails(12)
    M->>D: prepared SELECT ... JOIN
    D-->>M: rows
    M-->>C: array
    C->>V: render(data)
    V-->>B: HTML (escaped)
```

Ajax requests take the same road; the controller calls `$this->json($data)` instead of a view, and jQuery redraws the table or chart.

## 10. Main screens

One layout for every page: a header with the role's menu, a content area, a footer. Status always shows as the same coloured badge (`StatusBadgeView`), and every list uses the same `TableView` with pagination.

| Area | Screen | Purpose | Essential components |
| --- | --- | --- | --- |
| Public | Home | Present the platform | Slider and texts from `site_contents`, key national figures (3 tiles), login/register buttons |
| Public | Login / Register / Verify | Access | Username + password; registration form with institution list; "check your email" and "link expired" pages |
| Holder | My projects | Personal workspace and history | Tiles by status, table of own projects with badge and next action, buttons *New intention*, *New project*, *Declare a submitted project* |
| Holder | Intention form | Capture an idea fast | Title, type, institution (pre-filled), idea text, optional programme, support-need checkboxes |
| Holder | Project form | Fill draft/preparation | Sections: identity, classification, programme and call, summary, budget (shown per type rule), partners (autocomplete), documents; readiness checklist on the side |
| Holder | Direct declaration | Register an already-submitted project | Full form + submission date and external reference on one page |
| All | Project detail | Single source of truth | Data card, status timeline from history (with "by manager" marks), partners, documents, failure reasons, evaluator comments; action buttons allowed for the current user and status only |
| Holder | Status dialogs | Change status safely | Abandon (reason checklist + comment), Record decision (accepted/refused, date, reasons if refused, evaluator comment) |
| Manager | Institution home | Supervise | Counters, *needs help* list, *awaiting validation* list, *stalled* list, *decision missing* list |
| Manager | Validation queue | Validate or reject | Project summary, Validate / Reject with comment |
| Manager | Institution settings | Configure validation | `validation_mode` radio buttons with an explanation of each |
| Ministry | National dashboard | Overview | KPI tiles, pipeline, charts by programme/institution/region/year, year and institution selector |
| Ministry | National table | Consult and filter | Search box, filters (type, status, period, region, institution, programme, result), "show closed calls of earlier years" checkbox, Ajax refresh, links to detail |
| Ministry | Failure analysis | Why projects fail | Reasons by stage (bar charts), top 5 reasons, programme × reason table, support needs, latest evaluator recommendations |
| Ministry | Partner directory | International dimension | Filters (country, programme, institution, period), table with project counts, submitted/accepted counts, partner detail page |
| Ministry | World map | Geography of collaborations | Leaflet map, continent buttons, country markers sized by count, side panel listing partners, Algerian institutions and projects with links |
| Admin | Users | Accounts | List, create manager/ministry accounts, activate/deactivate, link holder accounts |
| Admin | Reference data | Lists used everywhere | Generic list + form for institutions, regions, types, programmes, calls, countries, reasons, support needs |
| Admin | Site content | Dynamic texts and images | Edit text blocks, upload/replace images, order slides |
| Admin | Archive and audit | Control | Archived projects (restore), audit log with filters |

## 11. Dashboard and KPI definitions

Every KPI is either a **snapshot** ("how many projects are in this status now", read from `projects.status`) or a **flow** ("how many projects ever reached this stage", read from `project_status_history`). Showing both, labelled, is what prevents double counting: a project that went intention → draft → submitted is one project, counted once in each snapshot it currently occupies and once in each stage it ever reached.

Common filter for all KPIs: period (call year, or creation year when there is no call), institution, region, programme, type. Archived projects **are** counted: archiving hides, it does not erase.

| KPI | Definition | Calculation | Tables |
| --- | --- | --- | --- |
| Intentions (now) | Projects currently at intention | COUNT where status = intention | projects |
| Intentions (total) | Projects that were ever an intention | COUNT DISTINCT project\_id where to\_status = intention | history |
| Drafts / in preparation | Projects currently in draft or preparation | COUNT where status IN (draft, preparation) | projects |
| Not submitted | Abandoned before submission + stalled | COUNT abandoned with stage draft/preparation + COUNT stalled (call closed, still before submission) | projects, project\_failures, calls |
| Intentions not realised | Abandoned at intention + intentions whose call closed | same pattern with stage = intention | projects, project\_failures, calls |
| Submitted | Projects that reached submission (direct declarations included) | COUNT where status IN (submitted, evaluation, accepted, refused) — these statuses are only reachable after submission, so no history join is needed | projects |
| Awaiting decision | Submitted, no decision yet | COUNT where status IN (submitted, evaluation) | projects |
| Accepted / Refused | Final decisions | COUNT by status | projects |
| Conversion rate intention → submission | Of projects that **started** as an intention, the share that reached submission | numerator: started as intention AND status IN (submitted, evaluation, accepted, refused); denominator: projects whose first history row is to\_status = intention | projects, history |
| Acceptance rate | Of projects with a decision, the share accepted | accepted / (accepted + refused); pending projects are excluded | projects |
| Distribution by institution / region / programme / type / year | Counts per group, split by status | GROUP BY the dimension; region through institutions; year from calls.year | projects, institutions, regions, programmes, project\_types, calls |
| Top abandonment reasons | Reasons for intentions never realised | COUNT by reason where stage\_at\_failure = intention | project\_failures, failure\_reasons |
| Top non-submission reasons | Reasons for drafts never submitted | stage\_at\_failure IN (draft, preparation) | project\_failures, failure\_reasons |
| Top refusal reasons | Reasons given for refusals | stage\_at\_failure = evaluation | project\_failures, failure\_reasons |
| Support needs | Help requested, by type and institution; share handled | COUNT by need type; handled\_at IS NOT NULL / total | project\_support\_needs |
| Partners by country / continent | Distinct partners and distinct projects per country | COUNT DISTINCT partner\_id, COUNT DISTINCT project\_id, GROUP BY country (continent) | partners, project\_partners, countries |
| Partners by Algerian region | Distinct partners working with each region's institutions | COUNT DISTINCT partner\_id GROUP BY region | project\_partners, projects, institutions, regions |
| Most active partners | Partners ranked by number of shared projects, with submitted and accepted counts | COUNT DISTINCT project\_id per partner + conditional counts | partners, project\_partners, projects |
| Most active institutions | Institutions ranked by submitted projects, then acceptance rate | as above per institution | projects, institutions |

Three traps to explain at the demo:

- **Conversion denominator.** Direct declarations never were intentions; putting them in the numerator but not the denominator would give rates above 100 %. They are excluded from both.
- **Recent cohorts.** Intentions created last week have had no time to be submitted. Show the rate per call year and mark the current year as "in progress".
- **Joins multiply rows.** Joining projects to partners counts a project once per partner; every count over a join uses `COUNT(DISTINCT p.id)`.

Visuals \[M\] §4: KPI tiles; a pipeline (funnel) of the flow counts intention → draft → preparation → submitted → accepted; bar charts by programme, institution and reason; a pie of current statuses; a line of submissions per year. Chart.js would need the teacher's approval; the fallback is SVG or CSS bars drawn by `ChartView` (Q7).

## 12. Development roadmap

Five weeks remain before the demo on 17 January 2027, and progress is checked at every session, so each phase ends with something you can show. The plan keeps 4 days of buffer before the demo; if you fall behind, cut P2/P3 items, never a P0.

```mermaid
gantt
    title TDW roadmap to the 17 January 2027 demo
    dateFormat YYYY-MM-DD
    axisFormat %d %b
    section Conception
    1-3 Questions, lifecycle, ER       :a1, 2026-12-13, 2d
    section Foundations
    4-5 Database + seed                :a2, 2026-12-15, 2d
    6 MVC skeleton                     :a3, 2026-12-17, 1d
    7 Auth, verification, roles        :a4, 2026-12-18, 3d
    8 Reference data CRUD              :a5, 2026-12-21, 2d
    section Core business
    9 Intentions and projects          :a6, 2026-12-23, 4d
    10 Lifecycle and history           :a7, 2026-12-27, 3d
    11 Submission, locks, validation, documents :a8, 2026-12-30, 3d
    12 Partners                        :a9, 2027-01-02, 2d
    section National level
    13 National table and filters      :b1, 2027-01-04, 3d
    14 Dashboard and failure analysis  :b2, 2027-01-07, 3d
    15 World map                       :b3, 2027-01-10, 3d
    section Finish
    16 Tests, content, demo rehearsal  :b4, 2027-01-13, 4d
    Demo                               :milestone, 2027-01-17, 0d
```

| # | Phase | What to implement | Classes / tables | Done when | Deliverable |
| --- | --- | --- | --- | --- | --- |
| 1 | Confirm requirements | Ask the teacher the questions of section 14 | – | Answers written in a `DECISIONS.md` | Decision log |
| 2 | Lifecycle and permissions | Freeze sections 4 and 6 with the answers | – | Transition table final | Updated conception |
| 3 | ER diagram | Adjust section 8.2 | – | Every PDF field has a column | ER diagram |
| 4 | Create database | `TDW`, utf8mb4\_bin, 20 InnoDB tables, FKs, indexes | all tables | Export/import in phpMyAdmin works; collation checked on every table | `sql/tdw.sql` (schema) |
| 5 | Seed data | ≥3 meaningful rows per table, projects in all 8 statuses, history rows consistent with statuses | all tables | Every status and every failure stage appears; admin/admin and user/user log in later | `sql/tdw.sql` (data) |
| 6 | MVC skeleton | index.php, Router, Request, Database, base Controller/Model/View, MainLayout, autoloader | core/\* | `?page=home` renders a page from `site_contents` | Running empty site |
| 7 | Authentication and authorization | Login/logout, register, email token + 24 h cleanup, `requireRole`, CSRF, menu per role | AuthController, User, Auth, Csrf, Mailer | Four demo accounts see four different menus; a holder URL typed by a ministry user returns 403 | Secure login |
| 8 | Reference data | Generic admin list/form; institutions (with validation\_mode), types (with budget\_rule), programmes, calls, countries, reasons | Admin controllers, FormView, TableView | Admin can add a call and it appears in project forms | Admin area |
| 9 | Intentions and projects | Intention form, project form, direct declaration form, budget rule in JS + PHP, support needs, my projects, detail page | ProjectController, Project, ProjectSupportNeed | A holder creates an intention and a draft; budget hidden for mobility | Holder workspace |
| 10 | Lifecycle and history | `changeStatus()` transaction, `missingFieldsFor()`, abandon with reasons, timeline on detail page | Project, ProjectStatusHistory, ProjectFailure | Each transition of section 6.1 works; forbidden ones are refused by the server | Working lifecycle |
| 11 | Submission, locks, validation, documents | Declare submission, edit lock, decision recording (holder + manager on behalf), evaluator comments, validation queue, uploads, archive | ProjectController, ManagerController, DocumentController, EvaluationController, AuditLog | Editing a submitted project is refused even with a crafted POST; on-behalf actions show in history | Full project module (PDF §1, §2) |
| 12 | Partners | Autocomplete, find-or-create with normalisation, attach to project, directory with filters | PartnerController, Partner, ProjectPartner, Country | Entering "lund university " twice for Sweden creates one partner | Partner module |
| 13 | National search and filtering | National table, current calls first, closed calls on request, combined Ajax filters, pagination | NationalController, Project::search() | Any combination of 7 filters returns correct rows | PDF §3 |
| 14 | Dashboard and analytics | Statistics model, KPI tiles, charts, pipeline, failure analysis, support needs, partner analytics | DashboardController, AnalysisController, Statistics, ChartView | Each KPI matches a hand count on the seed data | PDF §4, §5, §6 |
| 15 | World map | Leaflet + OSM, country markers from JSON, continent buttons, side panel, links | MapController, map.js | Demo path Europe → Sweden → Lund → project works | PDF §7 |
| 16 | Testing and demo | Run the compliance checklist, role tests, transitions, dump re-import on a clean XAMPP, dynamic content and images, rehearse explaining code | all | Fresh import works; every checklist line ticked | Final deliverable + demo script |

A short demo script for the last day: log in as `user` → create an intention needing help → convert to draft → preparation → declare submission (validation by `manager`) → manager records refusal with reasons → `ministry` sees it in the table, dashboard, failure analysis and on the map → `admin` changes a home-page image.

## 13. Existing solutions and innovation proposals

### 13.1 What existing platforms do (inspiration, not requirements)

| Platform | What it does | Idea taken | Where it lands here |
| --- | --- | --- | --- |
| University pre-award systems (InfoEd, Kuali, Cayuse in US universities) | Proposals are entered in an institutional system and routed for internal approval before they go to the sponsor; [Indiana University](https://research.iu.edu/funding-proposals/routing-submission/index.html) requires review of every proposal before submission, and [UMass](https://www.umass.edu/research/pre-award/proposal-preparation-guide/route-internal-approvals-review-submission) reports proposal status live in Kuali | Optional institutional validation before submission; early notice of an *intention to submit* ([University of Nevada, Reno](https://www.unr.edu/sponsored-projects/proposals/routing-approval) asks researchers to inform the pre-award office as soon as possible) | `validation_mode = before_submission` (4.2); intentions with support needs (W2) |
| Erasmus+ Project Results Platform | Public database of funded Erasmus+ projects with keyword search and filters ([EC wiki](https://wikis.ec.europa.eu/spaces/NAITDOC/pages/121442219/Searching+in+Erasmus+Project+results+platform)); Creative Europe's search can filter organisations by coordinator or partner role ([FAQ](https://culture.ec.europa.eu/creative-europe/projects/frequently-asked-questions)) | Search box + filter panel; partner role coordinator/partner | National table (F21–F22); `project_partners.role` |
| Horizon Europe statistics and country dashboards | Success rates per call and per country (e.g. [call-level success rates](https://www.businessfinland.fi/globalassets/finnish-customers/horizon-europe/tilastotietoa/call_specific_success_rates_11022026.pdf) list eligible vs retained proposals); the [CBE JU dashboard](https://www.cbe.europa.eu/country-participation) filters projects by country | Acceptance rate per programme/call with a clear denominator (decided proposals); country filter on the map | KPIs in section 11; map (F28) |

What was **not** taken: grant budgeting, sponsor e-submission (grants.gov-style), post-award financial tracking. They contradict BR1 and the "supervision, not management" note.

### 13.2 Innovation proposals (1 point in the grading)

| Idea | Value | Complexity | When |
| --- | --- | --- | --- |
| Support-needs checklist on intentions + "handled" mark for managers | Turns "I need help" into data the ministry can analyse (PDF §5) and the institution can act on | Low: 2 tables already in the schema | **Now** (it also covers a mandatory point) |
| Readiness checklist (% of fields required for submission) | Holder sees what is missing before the deadline; reuses `missingFieldsFor()` | Low | **Now** |
| Visual pipeline (funnel) on the dashboard | Shows at a glance where projects are lost; the PDF names a "pipeline" | Low: reuses flow counts | **Now** |
| Stalled-project alerts (call closed, not submitted) | Makes "drafts never submitted" visible even when nobody declares abandonment | Low: one SQL condition | **Now** |
| Recurring failure patterns: programme × reason matrix with highlighted cells | Answers "why does programme X fail?" in one table | Medium: one GROUP BY, coloured cells | If time allows (week 4) |
| Institution comparison (2–3 side by side) | Benchmarking for the ministry | Medium: reuses KPI queries with a filter | If time allows |
| Partner discovery: "partners who already work with Algerian institutions in your field and country" on the project form | Helps holders who lack partners, the most common failure cause in the seed | Medium | Later |
| Email reminders before a call closes | Fewer missed deadlines | Medium (mail + scheduler) | Later |
| QR code on the project sheet linking to its detail page | Echoes the PDF's skills list (QR codes) | Low but needs a library or approval | Optional |

## 14. Unresolved questions and assumptions

The PDF says the client's interpretation decides, not yours, so ask these at the next session. Each row gives the assumption used in this document until the teacher answers; changing one affects only the parts listed.

| # | Question for the teacher | Assumption used | Affects |
| --- | --- | --- | --- |
| Q1 | Are national/international a project *type* or a separate *scope*? | Separate `scope` column; types = research, cooperation, mobility, training | projects, filters |
| Q2 | What exactly does institutional validation validate, and when? | Three modes: none, before submission, after declaration | institutions, W5, W10 |
| Q3 | When the manager enters data for a silent holder, must that holder have an account? | No: `holder_id` optional with `holder_name` | projects, permissions |
| Q4 | In "partner: établissement associé", is it the partner's parent organisation or the Algerian institution? | Parent organisation; Algerian institutions come from projects | partners |
| Q5 | Can a project go back (preparation → draft) or an abandoned one be reopened? | No in V1 | lifecycle |
| Q6 | May I use PHPMailer, or must email use PHP `mail()`? Is a mail log acceptable in the demo? | `mail()` + log file | F4 |
| Q7 | Are Chart.js and Leaflet approved (the PDF suggests Leaflet)? | Leaflet yes; charts in SVG/CSS if Chart.js is refused | F28, F32 |
| Q8 | Can the manager record a decision at any time, or only after a delay? | Any time, marked "on behalf"; highlighted after 60 days | BR7 |
| Q9 | Do archived projects count in national statistics? | Yes | KPIs |
| Q10 | Interface language: French, English or both? | French interface, English code | views |
| Q11 | Should managers see national statistics, or only their institution's? | Only their institution | permissions |
| Q12 | Is "région" the four broad regions or the 58 wilayas? | Broad regions + wilaya text on the institution | regions, map |

Other assumptions: one role per account; one institution per holder; one call per project; currency stored per project (DZD or EUR); "period" filters use the call year, falling back on creation year.

## 15. Compliance checklist

Every requirement of the PDF and the notes maps to at least one feature and one section; tick each line during phase 16.

| Source | Requirement | Feature | Section | Checked |
| --- | --- | --- | --- | --- |
| PDF intro | Public interface for holders | Home, register, holder workspace | 10 | \[ \] |
| PDF intro | Admin interface, all information and images dynamic | F6, F31 | 4.1, 8.1 (`site_contents`), 10 | \[ \] |
| PDF intro + rules | MVC with classes, including views | F2 | 9 | \[ \] |
| PDF intro | HTML5, CSS3, PHP, JS, jQuery, Ajax | Ajax filters, dashboard, autocomplete, map JSON | 7, 9 | \[ \] |
| PDF §1 | Classification by type | F8, `project_types` + `scope` | 3.3 A2, 8.1 | \[ \] |
| PDF §1 | Link to institution, region, programme, holder | F8 | 8.1, 8.2 | \[ \] |
| PDF §1 | Dates, partners, budgets, documents | F8, F9, F17, F26 | 6.2, 6.3, 8.1 | \[ \] |
| PDF §1 | Declare submission and final decision through user accounts | F11, F13 | 6.1, W5, W6 | \[ \] |
| PDF §1 | Users follow their history | F16 | 10 | \[ \] |
| PDF §1 | Editable until submitted; no deletion, archive only | F12, F15 | BR2, BR3, 8.3 | \[ \] |
| PDF §2 | Stages intention → accepted/refused | F10 | 6 | \[ \] |
| PDF §2 | Identify intentions not realised and drafts never submitted | stage\_at\_failure + stalled | 3.3 A7, W7, 11 | \[ \] |
| PDF §2 | Reasons for abandonment, non-submission, refusal | F14 | 6.1, 8.1 | \[ \] |
| PDF §2 | Evaluator comments and recommendations | F18 | 8.1, W6 | \[ \] |
| PDF §2 | Progress history per project | F10, F23 | W3, 10 | \[ \] |
| PDF §3 | National table | F21 | 10 | \[ \] |
| PDF §3 | Search by title, institution, holder, programme | F22 | W8 | \[ \] |
| PDF §3 | Filters by type, status, period, region, institution, result; combined | F22 | W8, 10 | \[ \] |
| PDF §3 | Detail page with comments | F23 | 10 | \[ \] |
| PDF §3 | Global results or one institution's | F24 filter, F33 | 11 | \[ \] |
| PDF §3 | Current calls first, closed earlier calls on request | F21 | BR13, 8.1 (`calls`) | \[ \] |
| PDF §4 | Counts: intentions, drafts, submitted, accepted, refused, pending | F24 | 11 | \[ \] |
| PDF §4 | Conversion rate and acceptance rate | F24 | 11 | \[ \] |
| PDF §4 | Distribution by programme, institution, region, year | F24 | 11 | \[ \] |
| PDF §4 | Partners by region and country | F27 | 11 | \[ \] |
| PDF §4 | Charts, histograms, pies, curves, pipeline | F32, F36 | 11 | \[ \] |
| PDF §5 | Classify and rank causes; compare by programme and institution | F29 | 11, 13.2 | \[ \] |
| PDF §5 | Support needs expressed by holders | F7, F30 | W2, 11 | \[ \] |
| PDF §5 | Evaluator comments and summary charts | F18, F29 | 10 | \[ \] |
| PDF §6 | Partner name, country, continent, city, associated institution | F25 | 8.1, Q4 | \[ \] |
| PDF §6 | Link partners to projects, no duplicates | F26, BR10 | W9, 8.3 | \[ \] |
| PDF §6 | Collaborations by country and continent; most active partners; submitted/accepted | F27 | 11 | \[ \] |
| PDF §6 | Filter partners by country, programme, institution, period | F27 | 10 | \[ \] |
| PDF §7 | Interactive map, zoom, pan, countries, counts, continent → country, click lists, links | F28 | 10, 12 (phase 15) | \[ \] |
| PDF rules | DB `TDW`, root, empty password | F1 | 8.3 | \[ \] |
| PDF rules | utf8mb4\_bin on database and every table | F1 | 8.3 | \[ \] |
| PDF rules | WAMP/XAMPP, phpMyAdmin import/export | F1 | 8.3, 12 | \[ \] |
| PDF rules | admin/admin and user/user | F1 | 4, 8.4 | \[ \] |
| PDF rules | ≥3 meaningful rows per table | F1 | 8.4, 12 (phase 5) | \[ \] |
| PDF rules | No .htaccess unless mastered; external libraries only with approval | – | 9, Q6, Q7 | \[ \] |
| PDF rules | Innovation (1 point) | F35–F37 | 13.2 | \[ \] |
| Notes | Platform does not submit applications | BR1 | 1, 3 | \[ \] |
| Notes | ICM projects without budget; research with estimate | F9 | 6.3 | \[ \] |
| Notes | Holder records decision, manager if not | F13 | BR7, 4.3 | \[ \] |
| Notes | Goal is supervision and failure reasons, not management | scope | 2 | \[ \] |
| Notes | Intention → draft → preparation controlled by holder | BR6 | 6.1 | \[ \] |
| Notes | Intention = idea needing help; external help process | F7, W2 | 3.1 | \[ \] |
| Notes | Project can be declared submitted directly | BR8 | 6, W5 | \[ \] |
| Notes | Manager provides information if the holder does not | 4.3 | 4.3, Q3 | \[ \] |
| Notes | Institution-configurable validation | F19 | 4.2, W10 | \[ \] |
| Notes | Email confirmation, deletion after 24 h | F4 | 4.4, W1 | \[ \] |

## 16. References

Primary sources: *Projet TDW-2CSSIL 2026/2027* (official specification, ESI) and *DELLYS\_NOTES.txt* (clarifications).

External inspiration (section 13.1 only, not requirements):

- [Indiana University – Proposal Routing & Submission (Kuali Coeus)](https://research.iu.edu/funding-proposals/routing-submission/index.html)
- [UMass Amherst – Route for internal approvals, review and submission](https://www.umass.edu/research/pre-award/proposal-preparation-guide/route-internal-approvals-review-submission)
- [University of Nevada, Reno – Proposal routing and review](https://www.unr.edu/sponsored-projects/proposals/routing-approval)
- [European Commission wiki – Searching in the Erasmus+ Project Results Platform](https://wikis.ec.europa.eu/spaces/NAITDOC/pages/121442219/Searching+in+Erasmus+Project+results+platform)
- [Creative Europe – Projects FAQ (search by organisation role)](https://culture.ec.europa.eu/creative-europe/projects/frequently-asked-questions)
- [Business Finland – Horizon Europe call-specific success rates](https://www.businessfinland.fi/globalassets/finnish-customers/horizon-europe/tilastotietoa/call_specific_success_rates_11022026.pdf)
- [CBE JU – Country participation dashboard](https://www.cbe.europa.eu/country-participation)
