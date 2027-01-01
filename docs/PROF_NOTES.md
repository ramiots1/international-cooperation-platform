# Professor's notes (verbatim, highest authority)

Source: the professor's latest clarifications, recorded by the student. They override the assignment PDF, the Dellys notes and the conception document.

> **What the platform is**
> - It's a supervision tool, not a management tool. It watches what happens and doesn't run the projects.
>
> **Roles**
> - Admin: all privileges. This role is for you, so a non-IT person could be handed the app.
> - Gestionnaire: the role for the client, meaning the ministry.
> - Porteur (researcher): opens an account and creates a project.
> - Institution (university): can be told a project was published in its name, and can publish projects itself (via email not necessarily through the platform).
>
> **Accounts**
> - Account validation happens at creation, but it's configurable. An institution can choose not to verify.
> - The ministry verifies institutions when they're created.
> - Public email domains (gmail, yahoo, etc.) are rejected. Only institutional emails are accepted.
>
> **Projects and publishing**
> - The project title is mandatory.
> - A researcher creates a project to say "I have an idea" and whether they need support. If it fails, they record the cause.
> - Some researchers publish without telling the university or ministry until the project ends. That's why the platform exists.
> - A university can publish a project and then assign it to a researcher. In that case the university publishes, not the researcher alone.
> - If the researcher never submits, the university can publish instead.
>
> **Decisions**
> - Acceptance or refusal is decided by the European Commission. The platform only updates the status, and nobody on it "decides".
>
> **Deletion**
> - The gestionnaire gets logical deletion, which means archiving. The client gets real deletion.

**Already decided by the student:** account registration is **validated by the institution in the platform, with no mailing system**. No email sending, SMTP, PHPMailer or verification links.

## Second session (reported by the student, 1 January 2027)

> Ga3da y9olona cryiw reusable function w f database diro connection w deconnection a chaque fois w fles requête 9al utiliser biparameter (ma3labalich wach 9asdo) w formulaire 9ali madirohach twila za3ma HTA y9ol j'ai besoin d'accompagnement bah taffichilo le champ li yda5al wach hab

In English (the student's words and explanations):
- Write **reusable functions**. He wants reusable components above all.
- In the database code, **connect and disconnect each time**.
- In the queries, use **"biparameter"**: the student did not catch what he meant; most likely PDO's `bindParam`.
- Keep the **forms short**: the support field appears only when the researcher says "I need support". (Already the case for each support type's details; the student decided to leave the forms as they are.)
- He dislikes files that are **too long or hard to understand**, since every class must be explained.
- The **SQL goes in functions in the models** (the selects and all the queries).

**Student's request after these notes:** before deleting something, abandoning a project or any other change that cannot be undone, ask the user to confirm.
