# Quire

A small collaborative document editor: write rich text in the browser, import files, and share documents with other people as editors or viewers.

- **Live app:** ADD-LIVE-URL
- **Walkthrough video:** ADD-VIDEO-URL

![The editor, with formatting and sharing](docs/editor.webp)

| Documents | Login |
|---|---|
| ![Own and shared documents](docs/documents.webp) | ![Login page with demo accounts](docs/login.webp) |

**Built with:** Laravel 13, Vue 3, Tiptap 3, Tailwind CSS 4, and SQLite or MySQL.

## Demo accounts

The login page has one button for each account. The password for all of them is `password`.

| Person | Email | Starts with |
|---|---|---|
| Asha Rao | asha@example.com | Owns "Launch plan", can view "Interview notes" |
| Ben Carter | ben@example.com | Owns "Interview notes", can edit "Launch plan" |
| Chen Li | chen@example.com | Can view "Launch plan" |

To see sharing from both sides, log in as Asha in one browser and as Ben in a private window.

## What it does

- Create, rename, edit, reopen and delete documents.
- Bold, italic, underline, strikethrough, three heading levels, bulleted and numbered lists, quotes, undo and redo.
- Saves by itself about a second after you stop typing, and shows whether the text is saved.
- Imports **.txt, .md and .docx** files (up to 5 MB) as new, editable documents. Other types, including old `.doc` files, are refused with a message. Images are left out and tables become plain text; the app says so after such an import.
- Shares a document with another person who can edit or only view. The list separates "My documents" from "Shared with me".
- If two people change the same text, the second save is stopped instead of overwriting the first. That person can keep their version as a copy or load the latest.

## Run it locally

You need PHP 8.3 or newer with the SQLite extension, Composer, and a current Node.js LTS version. No paid service or API key is needed.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

On Windows Command Prompt use `copy .env.example .env` and `type nul > database\database.sqlite` for the two file commands.

Open http://localhost:8000. For MySQL, set the `DB_*` values in `.env` before the migrate command.

## Tests

```bash
php artisan test
npm test
```

The PHP tests cover saving and reopening, access rules, sharing, save conflicts and invalid input. The JavaScript tests cover file import.

## Other documents

- [ARCHITECTURE.md](ARCHITECTURE.md): how it is built, and why
- [AI_WORKFLOW.md](AI_WORKFLOW.md): how AI was used
- [SUBMISSION.md](SUBMISSION.md): what is included, what works and what does not
