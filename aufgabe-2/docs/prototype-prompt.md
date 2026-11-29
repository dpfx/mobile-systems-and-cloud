# Prototype prompt – Task 2

The prompt that generates the vibe-coded prototype (starting point for Part A). Drafted with Claude Code in this repo and agreed with the student on 2026-11-29 (choices: two-step flow with human confirmation, name and email in the form, priority plus a one-sentence reason, Anthropic PHP SDK, `claude-haiku-5-5` as the app's model, Blade + Tailwind, SQLite).

It is run word for word in a separate Claude Code session with Claude Opus 5.5, in a separate project outside this repo, so the session doesn't see this repo's instructions. The generated code is copied unchanged into `aufgabe-2/prototype/` and committed as "raw AI output: prototype". If the prompt changes before the run, this file is updated first.

```
I need a quick, working prototype of a small web app for reporting faults in
buildings and facilities, e.g. on a university campus (broken lights, heating,
Wi-Fi, a door that doesn't close). Build it as a new Laravel project in this
folder.

What the app does
- A form to report a fault: a short title, the location (building and room,
  free text), a description, and the reporter's name and email address.
- When the form is filled in, the person clicks "Suggest priority". The Laravel
  server sends the fault to Claude, which suggests a priority (high, medium or
  low) with a one-sentence reason.
- The suggestion is shown on the page. The person can keep it or pick another
  priority, then saves the report.
- A list of all reports, newest first, with title, location, priority and
  date. Clicking an entry shows the full report, including the AI's suggestion
  and reason.

Tech
- The current Laravel version, Blade views, the default Vite + Tailwind setup,
  SQLite as the database.
- Mobile-first layout: it will mainly be used in the browser on phones.
- Call Claude from the Laravel server with the official Anthropic PHP SDK,
  model claude-haiku-5-5. Read the API key from ANTHROPIC_API_KEY in .env and
  never hard-code it; add the variable with an empty value to .env.example.
- UI text, code and comments in English.

How to work
- It's a prototype: implement only what is described here, and keep the code
  plain and readable – I need to be able to explain every line.
- Local only: no deployment, no Docker.
- Don't send any request to the Claude API without asking me first; every call
  costs money. Don't commit anything to Git.
- Use invented sample data only.
- When you're done, write a short README with the steps to run it locally.
```
