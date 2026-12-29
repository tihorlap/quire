# Submission: Quire

Candidate: Rohit Pal

## Links

- Live app: ADD-LIVE-URL
- Walkthrough video: ADD-VIDEO-URL (also in `VIDEO_URL.txt`)

## Test accounts

`asha@example.com`, `ben@example.com` and `chen@example.com`, all with the password `password`. The login page has a button for each.

## What is included

| Item | Where |
|---|---|
| Source code | The project folder: `app`, `resources`, `routes`, `database`, `tests` |
| Setup and run instructions | `README.md` |
| Architecture note | `ARCHITECTURE.md` |
| AI workflow note | `AI_WORKFLOW.md` |
| Video link | `VIDEO_URL.txt` |
| Automated tests | `tests/Feature/DocumentTest.php`, `tests/js/importFile.test.js` |

## What works

- Creating, renaming, editing, reopening and deleting documents, with formatting kept
- Automatic saving, with retry after a lost connection
- Import of .txt, .md and .docx
- Sharing as editor or viewer, changing the role, and removing access
- Protection when two people edit the same document

## What is incomplete

- Two people do not see each other's typing live. New text appears when they return to the tab or reload.
- Imported images are left out, and tables become plain text.
- There is no registration or password reset. The app uses the three seeded accounts.

## What I would build next with 2 to 4 more hours

Version history with restore, export to Markdown and PDF, and a notice when someone else has the document open.
