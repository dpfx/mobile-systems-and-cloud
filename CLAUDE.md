# Praktikum Mobile Systeme und Cloud (WS 2026/27)

University lab course, HS Albstadt-Sigmaringen. Done solo, although the PDF assumes groups of two. The assignment PDFs are in the repo root (`aufgabe-1.pdf`, …). Each task has its own folder (`aufgabe-1/`, …) with its own `CLAUDE.md`. **Read that file before working on the task.**

## Course rules (apply to every task)
- The student must be able to explain every line of the submission, so prefer plain, readable code over clever code.
- No secrets in code or Git: API keys go in environment variables or `.env`, which is gitignored. Never put third-party personal data in prompts.
- Costs (course rule, PDF page 4): free offers suffice and come first. A paid service is allowed only after a budget limit or cost alert is set, plus a spend cap where the provider offers one. The LLM runs on the user's own Claude API account, approved for this course. Every call costs real money, so Claude makes no API call without the user's explicit go. Account details stay out of the repo.
- **Everything is in English**: code, comments, commit messages, docs and the submission PDF. Docs follow the course rule "as little as possible, as much as necessary": no background chapters; every claim backed by a screenshot, measurement or excerpt.
- Every submission includes an AI log (max. one page, template on page 4 of the PDF). Keep AI work traceable for it (see Git workflow).

## Working with Claude
- **Walk the user through first.** Before changing anything (creating or editing files, installing tools, running builds, driving the emulator), explain the plan step by step: what will happen, why, and which files are affected. Then wait for the user's go. Read-only checks (reading files or docs, `git status`) need no approval.
- **Decisions one at a time.** When decisions are needed, first give a short overview list, one line per decision. Then present them one by one, each in the same format (context, options table, recommendation), and wait for the user's answer before moving on to the next. Never ask for several decisions at once.
- **Missing tools: ask, don't improvise.** If a standard tool is missing (e.g. a PDF engine), name it, say why it's needed, and ask the user to install it instead of building a workaround.

## Git workflow
- **Claude never commits or pushes.** Claude stages the relevant files (`git add`), shows what is staged, and presents only the drafted commit message as plain text in a code block (subject line, blank line, body), with no `git commit` command. The user pastes it into VS Code's commit box and commits.
- For Task 3's pull-request workflow Claude may also create and switch local branches, open pull requests with `gh pr create`, watch their checks and pull `main`; committing, pushing and merging stay with the user (merge commits, no squash).
- Raw AI-generated code is committed **unchanged** first ("raw AI output: …"), then each review fix separately, naming the finding it fixes. The diffs are the evidence for the code review.
- Never commit `build/`, `.gradle/`, `local.properties`, `.env` or IDE files.

## Environment
- Code and builds run in WSL (Gradle, JDK 21, Android SDK at `~/Android/Sdk` via `local.properties`).
- The Android emulator runs on the Windows host. Control it from WSL with the **Windows** `adb.exe` from the Windows Android SDK; Linux `adb` can't reach it.
