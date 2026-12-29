# Architecture note

## Shape

One Laravel application serves both the JSON API and the Vue pages, so there is one thing to run and deploy, and login works with an ordinary session cookie.

| Part | Choice | Reason |
|---|---|---|
| Server | Laravel 13 | Login, validation, access policies and tests are built in |
| Pages | Vue 3 | The editor and save status are highly interactive |
| Editor | Tiptap 3 | Dependable rich text with a strict list of allowed content |
| Database | SQLite, or MySQL through `.env` | A reviewer can run it without setting up a server |

## Data

- `documents`: owner, title, content, a short excerpt for the list, and a `version` number.
- `document_shares`: document, person and role (`editor` or `viewer`), one row per person per document.

Content is stored as Tiptap's JSON, not HTML. The server accepts only a fixed list of blocks and formats, so a crafted request cannot store a script.

## Decisions

**Priority: never lose text, and never show it to the wrong person.** Most of the effort beyond basic editing went into these two points.

- **Access** is decided in one policy on the server. A person without access gets "not found", which does not reveal that the document exists. Only the owner can share or delete.
- **Saving** waits for a short pause in typing and sends one request at a time. If the connection fails, it keeps the text and tries again.
- **Two editors:** each content save says which version it started from. If the stored version is newer, the server answers 409 and the page offers "save mine as a copy" or "load the latest".
- **Import** runs in the browser and passes through the editor's own rules. The original file is never uploaded or stored.

## Left out on purpose

- **Live cursors and typing together.** This needs a WebSocket server and a merge method such as Yjs. The version check is a much smaller way to protect both people's work.
- **Registration and email invitations.** Seeded accounts show sharing without a mail service.
- **Images, tables and comments.** They would widen the editor before the basics were solid.

## Next, with 2 to 4 more hours

1. Version history with restore.
2. Export to Markdown and PDF.
3. A notice when someone else has the same document open.
4. Sharing with a person who has no account yet.
