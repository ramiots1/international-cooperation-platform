# ARCO — Demo script (about 10 minutes)

**Before the demo**
- Start Apache and MySQL in XAMPP.
- Import `database/schema.sql`, then `database/seed.sql`, in phpMyAdmin. This gives a clean database.
- Open `http://localhost/TDW/`.
- Keep an internet connection for the map tiles. Everything else works offline.
- Have one image ready (JPG or PNG, under 2 MB) for the carousel step.
- Use one browser window per account, or log out between accounts: there is one session per browser.

Accounts (all lowercase): `user/user` (researcher at USTHB), `institution/institution` (USTHB's cooperation office), `gestionnaire/gestionnaire` (ministry), `admin/admin`.

---

## 1. Public site (30 s)
1. Show the landing page. The carousel and the introduction text come from the `site_contents` table, which the admin edits in step 7.
2. Click **Register** and type a `@gmail.com` address. It is refused, because only institutional emails are accepted. Do not finish the registration.

## 2. The researcher records an idea that needs support (1 min 30) — `user`
1. Log in as `user`. Open **My projects**, then **New intention**.
2. Title: *Smart campus energy monitoring*, type **Cooperation**. Tick **Partner search** as a support need. Save.
3. Show the page: status **Intention** in the history, and the support request.

## 3. The institution sees it (1 min) — `institution`
1. Log in as `institution`. Open **My institution**.
2. Under **Projects declared in your name**, the new intention appears. Click **Acknowledge**.
3. Under **Support requests**, click **Mark as handled**.
4. Point to the stalled-project list and the "result not entered" list: computed from the call dates, nothing is stored.

## 4. The researcher moves the project forward, then records a refusal (2 min) — `user`
1. Open the intention. Under **Turn this intention into a draft**, choose scope **International** and programme **Horizon Europe**, then convert.
2. Click **Edit** and fill in:
   - call **Horizon Europe - 2027 call**;
   - a summary.
3. **Move to preparation**.
4. **Partners**: type `lund`, pick **Lund University** (it is reused, not created twice), role coordinator, then **Add the partner**.
5. Show the rule: **Declare the submission** is refused while a required field is missing. With an international scope, that includes having no partner.
6. **Declare the submission** with a submission date.
7. **Record the result**: **Refused**, with a decision date and the causes *Evaluation criteria not met* and *Budget not justified*. Optionally add an evaluator recommendation.
8. Show the history (one row per step, with the date) and the failure reasons.

## 5. An institution creates a project and assigns it (1 min) — `institution`
1. **Projects of the institution**, then **New project**.
2. Choose the researcher *Amina Benali* as holder, fill in the title and type, then save.
3. Show the history: **on behalf** of the researcher. The action is also in the audit log (step 7).

## 6. The ministry (3 min) — `gestionnaire`
1. **Pending institutions**: University of Bejaia waits. Click **Verify**.
2. **National table**:
   - type `lund`, then choose Status **Submitted**. The rows change without reloading and the URL keeps the filters.
   - Tick **Show the closed calls of previous years**: the projects of closed calls from earlier years appear (on 17 January 2027 this includes the 2026 calls). Keep it ticked for step 6.
3. Open P-2026-004 (read-only page: history, partners, documents).
4. **Statistics**:
   - the tiles (snapshot / flow), the funnel, the status pie and the line per year;
   - choose Programme **PRIMA** to show the failure analysis: causes ranked, programme × cause, the recommendations.
5. **Map**: click **Europe**, then **Sweden**. The panel shows Lund University, ESI and USTHB, and the shared projects. Click **Lund University** (partner page), then a project.
6. Back in the national table (box ticked), open **P-2026-008** and click **Archive this project**. It leaves the lists but still counts in the statistics.

## 7. The administrator (1 min 30) — `admin`
1. **Site contents**: on `slide_1`, change the title, choose the prepared image, then **Save**. Open the public site: the first slide changed.
2. **Projects**: choose **Archived projects** and open **P-2026-009**.
   - In **Delete permanently**, type a wrong reference: it is refused.
   - Type `P-2026-009`: the project is deleted, and a JSON copy goes to the audit log.
3. **Reference data**, **Regions**: **Delete** on *Centre* is refused (used); deactivation is offered instead.
4. **Audit log**: filter on *delete project*, then *status on behalf* and *archive project*.

---

## If something goes wrong
- **"Access denied" after switching accounts**: one session per browser. Log out, or use a private window.
- **The map background is grey**: no internet. The circles and the panel still work.
- **Reset everything**: re-import `schema.sql` then `seed.sql`.
