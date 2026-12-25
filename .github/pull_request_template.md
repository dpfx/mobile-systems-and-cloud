## Why


## What changes


## Checks


## Checklist
- [ ] All checks green
- [ ] No secrets or personal data in the diff
- [ ] AI prompt, answer schema, answer validation, model or test set changed? If so, start the workflow "Evaluation" after the merge (it runs only on `main`) and link its run here
- [ ] Migration added or changed? Old and new code must both work with it: the job `migrate` runs before the new revision, and the previous revision still serves requests in flight and after a rollback. So add new tables or columns next to the old ones, and remove old ones only in a later pull request, once no deployed code uses them (parallel change; review F6)
