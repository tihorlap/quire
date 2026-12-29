# AI workflow note

## Tools

Claude (Anthropic), in chat. It had its own workspace where it could run code, tests and a browser.

## Where AI sped up the work

I gave Claude the assignment and asked it to build the project. **Claude wrote most of the code, the tests and the first draft of these notes.** The largest time savings were the save and conflict handling, the access tests, and the `.docx` import.

## What was changed or rejected during the work

- **Spaces between words.** Laravel trims every text value in a request. With content sent as nested JSON, "We must " before a bold word would lose its space. Content is now sent as one JSON string, with a test for it.
- **PHP version.** An early version used `array_all`, which needs PHP 8.4. The project targets PHP 8.3, so it was replaced with a plain loop.
- **Renaming on MySQL.** MySQL reports zero changed rows when a rename changes nothing. The first version would have treated that as a conflict. Now only a content save can conflict.
- **Live co-editing was not attempted.** It would have used most of the time and needed another server. A version check was used instead.

## How it was checked

- 10 PHP tests and 6 JavaScript tests.
- A scripted run in Chrome, done by Claude, with three users: formatting and reload, sharing, a save conflict, losing edit access while typing, a lost connection, `.docx` import, a refused file type and a phone-sized screen.

## My own checks and decisions

TO-DO (Rohit): replace this line with what you tested yourself, in which browser, what you found, and any choice you made or changed.
