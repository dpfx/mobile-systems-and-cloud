# Research – Task 3

Facts from official sources for Task 3 (pipeline, monitoring, experiment), read on 2026-12-12 by four research sub-agents working in parallel (Claude Opus 5.5; pages fetched with plain `curl` and saved). Each topic has its own source IDs: GH (GitHub), GC (Google Cloud), PT (PHP and frontend tooling), AN (Anthropic). Topic 5 (CI sources) was added on 2026-12-13 during step 3 (the CI workflow), read by Claude in the main session; it has its own quote check (49 quotes). Topic 6 (OP sources) was added on 2026-12-19, for the GitHub settings, the PHP version and the security releases of 2026-12-16/17, read the same way (46 quotes). Topic 7 (DR sources) was added on 2026-12-19, for keeping Dependabot away from Task 2's folders (decision 3q), read the same way (33 quotes). Topic 8 (TV sources) was added on 2026-12-19, for whether Trivy is legitimate and the decision against an image scan for now (decision 3r), read the same way (29 quotes). Topic 9 (DP sources) was added on 2026-12-19, for step 4 (decisions 4a–4f) and the setup that followed, read the same way (27 quotes). Topic 10 (CD sources) was added on 2026-12-19, for step 5 (decisions 5c–5g), the review of the Deploy job and the first deployment by the pipeline, read the same way (22 quotes). Topic 11 (PF sources) was added on 2026-12-19, for decision 5h (docs-only merges skip Deploy), the review of its pull request and the deployment that followed, read the same way (23 quotes). Topic 12 (EV sources) was added on 2026-12-19, for pipeline step 6 (the evaluation workflow, decision 5i), the review of its pull request and the first evaluation run, read the same way (18 quotes). Topic 13 (MO sources) was added on 2026-12-20, for step 7 (monitoring, alerts and kill switch), read the same way (32 quotes). Topic 14 (EX sources) was added on 2026-12-25, for step 8 (the experiment), read the same way (22 quotes). Topic 15 (BR sources) was added on 2026-12-25, for the branching strategy (decision 2) and for keeping GitHub's records of the pipeline, read the same way (48 quotes). Topic 16 (MG sources) was added on 2026-12-25, for database migrations in continuous delivery (decision 5j, review F6), read the same way (22 quotes).

Every quote was checked by script against the saved page: by each agent (counts at the end of each topic) and again by the author's own script over all four topics (586 quote fragments: 585 found verbatim after normalising whitespace, typographic quotes, HTML entities, Markdown and icon labels such as "[Supported]"; one Semgrep rule ID found in the saved rules file in a different YAML layout). "Not stated" means the official pages read don't say it; such gaps are not filled from memory. Statements an agent marked as its own reading or arithmetic are interpretations. Text addressed to AI agents on the pages is listed per topic; none of it was followed.


## 1 · GitHub: Actions, environments, branch protection, Dependabot, secret and code scanning, OIDC, hardening (GH sources)

Read 2026-12-12. Official GitHub pages only (docs.github.com, github.com/pricing). Every quote below is checked by `check_quotes.py` against the saved page (see "Quote check" at the end). docs.github.com pages were saved twice: Markdown via `https://docs.github.com/api/article/body?pathname=<path>` and the HTML page (the HTML carries the "Who can use this feature?" / plan-availability boxes that the Markdown export omits).

### Summary

1. **Actions cost and limits (public repo, standard runners).** Standard GitHub-hosted runners are "free and unlimited" in public repositories and do not reduce the plan's included compute usage (GH1, GH3). Larger runners are billed even for public repos (GH1). For context only (private repos): GitHub Free includes $12 USD compute per month, 500 MB artifact storage, 10 GB cache per repo (GH1, GH2); the pricing page states the same allowance as "2,000 CI/CD minutes/month" (GH4). Without a payment method on file, usage is blocked once the included amount is used up; with one, budgets can cap spend (GH1). Limits: 6 h per job on GitHub-hosted runners, 35 days per workflow run, 20 concurrent jobs (5 macOS) on Free (GH2). Public-repo `ubuntu-latest` = 4 CPU, 16 GB RAM, 14 GB SSD (GH3).
2. **Environments (Free, public repo).** Environments, environment secrets and deployment protection rules are available in public repos on all current plans (GH6); on Free only in public repos (GH5, GH6). Only the repo owner can configure environments in a personal-account repo (GH6). Required reviewers: up to 6 users/teams, one approval suffices (GH5). "Prevent self-review" is an *optional* setting; when enabled, the person who triggered the run cannot approve it, even as a required reviewer (GH5, GH6, GH7). The docs do not state verbatim that a solo owner may approve their own deployment when the option is off; it follows only by implication (see Gaps). By default admins can bypass protection rules; this can be disallowed (GH5, GH7). Deployment branch/tag restrictions: "No restriction", "Protected branches only", "Selected branches and tags" (GH5). Environment secrets are only given to jobs that reference the environment, and only after required reviewers approve (GH5); same-name secrets: environment beats repository beats organization (GH8). Any user with write access has read access to all repository secrets (GH34).
3. **Protecting `main` (Free, public repo).** Both classic branch protection and rulesets are available for public repos on Free (GH10, GH12); they layer, all applicable rules apply (GH12). Both support "require a pull request", "required approvals" and "required status checks" (GH10, GH13). Classic rules: admins are exempt by default unless "Do not allow bypassing the above settings" is set; bypass *lists* only for org-owned repos (GH10, GH11). Rulesets: a bypass list with roles such as repository admin (GH12, GH14). A PR author cannot approve their own PR (GH15), so with one person, "required approvals ≥ 1" can only be met by an admin merging without approval or bypassing ("Repository owners and administrators can merge a pull request even if it hasn't received an approving review", GH15). A ruleset PR rule can also require a PR without approvals ("doesn't necessarily have to be approved, but it must be opened", GH13). Required status checks need unique job names across workflows (GH10).
4. **Dependabot.** Alerts are available for user-owned repos and are included in all plans (GH17, GH21); security updates and version updates are available for "All repositories on GitHub" (GH18, GH19) and listed in the Free plan (GH4). Version updates are switched on by committing `dependabot.yml` (GH19). Composer (v2) and npm (v7–v12) are supported for version updates and security updates (GH16); the dependency graph (basis for alerts) lists Composer with `composer.lock` / `composer.json` and npm with `package-lock.json` / `package.json` (GH20). Dependabot jobs run on free standard runners (GH1). Version updates wait a default 3-day cooldown (GH19). Dependabot-triggered workflows get a read-only token and no normal secrets (GH28, GH29).
5. **Secret scanning and push protection.** Secret scanning "runs automatically for free" on public repositories (GH22) and covers the full Git history on all branches plus issues, PR titles/descriptions/comments, Discussions, wikis and secret gists (GH22); partner secrets go to the provider, not to repo alerts (GH22). Push protection is listed as free for public repositories (GH4, GH21 table); repository push protection is disabled by default and is switched on under Settings → Advanced Security (GH23, GH24); anyone with write access can bypass it with a reason (GH23). Push protection for users is on by default and blocks pushes of secrets to public repos (GH23). Generic patterns, custom patterns, validity checks and AI-detected secrets are "Not included" on Free (GH4).
6. **Code scanning / CodeQL.** Code scanning is available for public repositories (GH25) and enabled by default for public repos without a paid product (GH21); CodeQL and third-party SARIF upload are listed as Free for public repos (GH4). Code scanning runs on Actions minutes (GH25), which are free on public repos (GH3). **CodeQL does not support PHP** (explicitly named, GH26); it supports C/C++, C#, Go, Java/Kotlin, JavaScript/TypeScript, Python, Ruby, Rust, Swift and GitHub Actions workflows (GH26). Third-party tools that emit SARIF can upload results via `github/codeql-action/upload-sarif` (needs `security-events: write`) or the REST API (GH25, GH27). Semgrep is not named on any page read (see Gaps).
7. **Triggers.** `workflow_dispatch`: manual trigger; the workflow file must be on the default branch (GH28). `schedule`: POSIX cron, UTC by default, minimum every 5 minutes, runs only on the default branch, may be delayed or dropped at high load, and is auto-disabled in public repos after 60 days without activity (GH28). `pull_request`: by default on `opened`, `synchronize`, `reopened`; runs against the merge branch (GH28). Fork PRs: no secrets except `GITHUB_TOKEN`, which is read-only; first-time contributors may need approval (GH28). `pull_request_target` gets a read/write token even from forks and should be avoided unless needed (GH29, GH34). `push`: filterable by `branches` (GH28). Restricting a job to `main`: `jobs.<job_id>.if` with `github.ref == 'refs/heads/main'` (GH29, GH30), and/or environment deployment-branch rules (GH5).
8. **OIDC.** The job or workflow must grant `id-token: write`; it only allows fetching the OIDC token and grants no write access to other resources (GH32, GH33). GitHub recommends OIDC for cloud deployments so that cloud credentials are not stored as long-lived secrets; tokens are short-lived and valid for a single job (GH31, GH34). For GCP: `google-github-actions/auth` with a Workload Identity Provider, and at least one trust condition is mandatory (GH33). Repos created after 2026-07-15 use an immutable default `sub` claim format with owner/repo IDs (GH31).
9. **Hardening.** Strongest measure per GitHub: a workflow dependency lockfile (`.github/workflows/actions.lock`, generated by the `gh actions-lock` CLI extension), which "supersedes SHA pinning" for repos that adopt it (GH34, GH36); otherwise pin actions to a full-length commit SHA (verified to be from the action's repo, not a fork); tags only if you trust the creator; always audit the action's source (GH34). `GITHUB_TOKEN`: default to read-only contents, raise per job; once any permission is set, unspecified ones become `none` (GH34, GH35, GH29). Untrusted input: prefer an action that takes the value as an argument, or an intermediate environment variable for inline scripts (GH34). Avoid self-hosted runners on public repos (GH34).

### Details

| Fact | Quote | Src |
|---|---|---|
| Q1 public repo runners free | "Use of the standard GitHub-hosted runners is free and unlimited on public repositories." | GH3 |
| Q1 does not reduce included usage | "The following usage remains free independently and does not reduce the included compute usage: Standard GitHub-hosted runners in public repositories." | GH1 |
| Q1 free uses | "The use of standard GitHub-hosted runners is free: In public repositories For GitHub Pages For Dependabot" | GH1 |
| Q1 larger runners billed | "Larger runners are billed for public repositories." | GH1 |
| Q1 Free plan allowances (private repos) | "GitHub Free 500 MB $12 USD 10 GB Not applicable" | GH1 |
| Q1 Linux rate | "As a guide, $300 USD covers 50,000 minutes on a standard Linux runner at $0.006 USD per minute." | GH1 |
| Q1 cache allowance | "Cache storage: Actions cache storage is a separate allowance of 10 GB per repository." | GH1 |
| Q1 storage measured for private repos | "For private repositories, usage is measured against two parts of your plan:" | GH1 |
| Q1 no payment method = blocked | "If your account does not have a valid payment method on file, usage is blocked once you consume the included compute usage." | GH1 |
| Q1 budgets | "If you have a valid payment method on file, spending may be limited by one or more budgets." | GH1 |
| Q1 pricing: minutes free for public | "Minutes are free for public repositories." | GH4 |
| Q1 pricing: Free plan card (check icons rendered as [Includes]) | "Includes: [Includes] Unlimited public/private repositories [Includes] Dependabot security and version updates [Includes] 2,000 CI/CD minutes/month" | GH4 |
| Q1 job limit | "Each job in a workflow can run for up to 6 hours of execution time. If a job reaches this limit, the job is terminated and fails." | GH2 |
| Q1 workflow run limit | "Workflow run time 35 days / workflow run If a workflow run reaches this limit, the workflow run is cancelled." | GH2 |
| Q1 concurrency on Free | "Standard GitHub-hosted runner Free 20 5 Not applicable" | GH2 |
| Q1 public runner spec | "Linux 4 16 GB 14 GB x64 ubuntu-latest" | GH3 |
| Q2 environments on all plans (public) | "Environments, environment secrets, and deployment protection rules are available in public repositories for all current GitHub plans." | GH6 |
| Q2 Free: public only | "Users with GitHub Free plans can only configure environments for public repositories." | GH6 |
| Q2 who configures | "To configure an environment in a personal account repository, you must be the repository owner." | GH6 |
| Q2 required reviewers plan note | "If you are on a GitHub Free, GitHub Pro, or GitHub Team plan, required reviewers are only available for public repositories." | GH5 |
| Q2 required reviewers rules | "You can list up to six users or teams as reviewers. The reviewers must have at least read access to the repository. Only one of the required reviewers needs to approve the job for it to proceed." | GH5 |
| Q2 prevent self-review | "You also have the option to prevent self-reviews for deployments to protected environments. If you enable this setting, users who initiate a deployment cannot approve the deployment job, even if they are a required reviewer. This ensures that deployments to protected environments are always reviewed by more than one person." | GH5 |
| Q2 prevent self-review is optional | "Optionally, to prevent users from approving workflows runs that they triggered, select Prevent self-review." | GH6 |
| Q2 self-approval blocked only if configured | "If the targeted environment is configured to prevent self-approvals for deployments, you will not be able to approve a deployment from a workflow run you initiated." | GH7 |
| Q2 admin bypass default | "By default, administrators can bypass the protection rules and force deployments to specific environments." | GH5 |
| Q2 bypass can be disallowed | "Alternatively, you can configure environments to disallow bypassing the protection rules for all deployments to the environment." | GH5 |
| Q2 bypass setting plan note | "Allowing administrators to bypass protection rules is only available for public repositories for users on GitHub Free, GitHub Pro, and GitHub Team plans." | GH5 |
| Q2 wait timer plan note | "If you are on a GitHub Free, GitHub Pro, or GitHub Team plan, wait timers are only available for public repositories." | GH5 |
| Q2 deployment branches purpose | "Use deployment branches and tags to restrict which branches and tags can deploy to the environment." | GH5 |
| Q2 protected branches only | "Protected branches only: Only branches with branch protection rules enabled can deploy to the environment. If no branch protection rules are defined for any branch in the repository, then all branches can deploy." | GH5 |
| Q2 selected branches | "Selected branches and tags: Only branches and tags that match your specified name patterns can deploy to the environment." | GH5 |
| Q2 deployment branches availability | "Deployment branches and tags are available for all public repositories." | GH5 |
| Q2 rules gate the runner | "All deployment protection rules must pass before a job referencing the environment is sent to a runner." | GH29 |
| Q2 environment secrets scope | "Secrets stored in an environment are only available to workflow jobs that reference the environment. If the environment requires approval, a job cannot access environment secrets until one of the required reviewers approves it." | GH5 |
| Q2 environment secrets on Free | "If you are using GitHub Free, environment secrets are only available in public repositories." | GH5 |
| Q2 secret precedence | "Similarly, if an organization, repository, and environment all have a secret with the same name, the environment-level secret takes precedence." | GH8 |
| Q2 secret limits | "You can store up to 1,000 organization secrets, 100 repository secrets, and 100 environment secrets." | GH8 |
| Q2 repo secrets readable by writers | "Any user with write access to your repository has read access to all secrets configured in your repository." | GH34 |
| Q2 pricing: protection rules | "Environment protection rules When a workflow job references an environment, the job won't start until all of the environment's protection rules pass. Free Public repositories" | GH4 |
| Q2 pricing: branches and secrets | "Environment deployment branches and secrets A job cannot access secrets that are defined in an environment unless it is running on the specified branch. Free Public repositories" | GH4 |
| Q3 protected branches on Free | "Protected branches are available in public repositories with GitHub Free and GitHub Free for organizations." | GH10 |
| Q3 rulesets on Free | "Rulesets are available in public repositories with GitHub Free and GitHub Free for organizations, and in public and private repositories with GitHub Pro, GitHub Team, and GitHub Enterprise Cloud." | GH12 |
| Q3 admins exempt by default | "By default, the restrictions of a branch protection rule don't apply to people with admin permissions to the repository or custom roles with the "bypass branch protections" permission. You can optionally apply the restrictions to administrators and roles with the "bypass branch protections" permission, too." | GH10 |
| Q3 bypass lists org-only (classic) | "Actors may only be added to bypass lists when the repository belongs to an organization." | GH11 |
| Q3 required reviews | "If you enable required reviews, collaborators can only push changes to a protected branch via a pull request that is approved by the required number of reviewers with write permissions." | GH10 |
| Q3 last-push approval | "Optionally, you can require that the most recent reviewable push must be approved by someone other than the person who pushed it." | GH10 |
| Q3 required status checks | "After enabling required status checks, all required status checks must pass before collaborators can merge changes into the protected branch." | GH10 |
| Q3 status values | "Required status checks must have a successful, skipped, or neutral status before collaborators can make changes to a protected branch." | GH10 |
| Q3 unique job names | "If you use branch protection rules that require specific status checks, make sure that job names are unique across all workflows." | GH10 |
| Q3 ruleset: PR without approval | "You can require that all changes to the target branch be associated with a pull request. The pull request doesn't necessarily have to be approved, but it must be opened." | GH13 |
| Q3 ruleset: status checks | "After enabling required status checks, all required status checks must pass before collaborators can merge changes into the branch or tag." | GH13 |
| Q3 ruleset bypass | "When you create a ruleset, you can allow certain users to bypass the rules in the ruleset. This can be users with a certain role, such as repository administrator, or it can be specific teams or GitHub Apps." | GH12 |
| Q3 ruleset bypass eligible | "The following are eligible for bypass access: Repository admins, organization owners, and enterprise owners" | GH14 |
| Q3 layering | "Rulesets and branch protection rules can both protect branches in a repository. They work alongside each other, and all applicable rules are enforced." | GH12 |
| Q3 no self-approval of PRs | "Pull request authors cannot approve their own pull requests." | GH15 |
| Q3 owner can merge without approval | "Repository owners and administrators can merge a pull request even if it hasn't received an approving review, or if a reviewer who requested changes has left the organization or is unavailable." | GH15 |
| Q3 pricing: repository rules | "Repository rules Enforce restrictions on how code branches are merged, including requiring reviews by selected collaborators, or allowing only specific contributors to work on a particular branch. Free Public repositories" | GH4 |
| Q4 alerts availability | "Dependabot alerts are available for organization-owned and user-owned repositories." | GH17 |
| Q4 alerts ecosystems = dependency graph | "For supported ecosystems, see Dependency graph supported package ecosystems." | GH17 |
| Q4 alerts in all plans | "Some of these are included in all plans, such as dependency graph and Dependabot alerts." | GH21 |
| Q4 security updates availability | "Dependabot security updates is available for the following repositories: All repositories on GitHub" | GH18 |
| Q4 version updates availability | "Dependabot version updates is available for the following repositories: All repositories on GitHub" | GH19 |
| Q4 version updates via file | "You enable Dependabot version updates by checking a dependabot.yml configuration file into your repository." | GH19 |
| Q4 ecosystem table header | "Package manager YAML value Supported versions Version updates Security updates Private repositories Private registries Vendoring" | GH16 |
| Q4 Composer row | "Composer composer v2 [Supported] [Supported] [Supported] [Supported] [Not supported]" | GH16 |
| Q4 npm row | "npm npm v7, v8, v9, v10, v11, v12 [Supported] [Supported] [Supported] [Supported] [Not supported]" | GH16 |
| Q4 dependency graph Composer | "Composer PHP [Not supported] [Not supported] [Not supported] composer.lock composer.json" | GH20 |
| Q4 dependency graph npm | "npm JavaScript [Supported] [Not supported] [Not supported] package-lock.json package.json" | GH20 |
| Q4 cooldown | "By default, Dependabot applies a cooldown period of 3 days to version updates, so a new version is not considered for a version update until 3 days after its release." | GH19 |
| Q4 Dependabot PRs like forks | "Workflows triggered by Dependabot pull requests are treated as though they are from a forked repository, and are also subject to these restrictions." | GH28 |
| Q4 Dependabot token | "By default, workflow runs triggered by Dependabot pull requests use a read-only GITHUB_TOKEN and cannot access secrets other than Dependabot secrets." | GH29 |
| Q5 secret scanning free on public | "Public repositories: Secret scanning runs automatically for free." | GH22 |
| Q5 history coverage | "Secret scanning scans your entire Git history on all branches of your repository for hardcoded credentials, including API keys, passwords, tokens, and other known secret types." | GH22 |
| Q5 PR coverage | "Titles, descriptions, and comments in pull requests" | GH22 |
| Q5 partner secrets | "When a partner secret is detected, we notify the provider so they can take action, such as revoking the credential. Partner secrets are reported directly to the provider and aren't displayed in your repository alerts." | GH22 |
| Q5/Q6 enabled by default on public | "Some of these features, such as code scanning and secret scanning, are enabled for public repositories by default. To run the feature on your private or internal repositories, you must purchase the relevant GitHub Advanced Security product." | GH21 |
| Q5/Q6 paid products need Team+ | "You must be on a GitHub Team or GitHub Enterprise plan in order to purchase GitHub Code Security or GitHub Secret Protection." | GH21 |
| Q5 availability table header (Secret Protection) | "Public repository without GitHub Secret Protection Private repository without GitHub Secret Protection Public or private repository with GitHub Secret Protection" | GH21 |
| Q5 table row, icons rendered as [label] | "Secret scanning [Yes] [No] [Yes]" | GH21 |
| Q5 table row, icons rendered as [label] | "Push protection [Yes] [No] [Yes]" | GH21 |
| Q6 availability table header (Code Security) | "Public repository without GitHub Code Security Private repository without GitHub Code Security Public or private repository with GitHub Code Security" | GH21 |
| Q6 table row, icons rendered as [label] | "Code scanning [Yes] [No] [Yes]" | GH21 |
| Q5 push protection definition | "Push protection is a secret scanning feature designed to prevent hardcoded credentials, such as secrets or tokens, from ever being pushed to your repository." | GH23 |
| Q5 repo push protection | "This form of push protection: Requires GitHub Secret Protection to be enabled Is disabled by default, and can be enabled by a repository administrator, organization owner, security manager, or enterprise owner" | GH23 |
| Q5 user push protection | "Push protection for users is only available on GitHub.com, and is specific to your GitHub account. This form of push protection: Is enabled by default Stops you from pushing secrets to public repositories on GitHub" | GH23 |
| Q5 bypass | "For push protection for repositories, by default, anyone with write access to the repository can bypass push protection by specifying a bypass reason." | GH23 |
| Q5 enable steps | "If you have not already enabled Secret Protection, to the right of "Secret Protection", click Enable." | GH24 |
| Q5 who can enable | "Repository owners, organization owners, security managers, and users with the admin role" | GH24 |
| Q5 pricing: push protection | "Push protection Prevent secret exposures by proactively blocking secrets before they reach your code. Free Public repositories" | GH4 |
| Q5 pricing: generic patterns | "Generic patterns Detect tokens from unknown providers, including HTTP authentication headers, connection strings, and private keys. Free Not included" | GH4 |
| Q5 pricing: custom patterns | "Custom patterns Create your own patterns and find organization-specific secrets. Free Not included" | GH4 |
| Q5 pricing: validity checks | "Validity checks Prioritize active secrets with validity checks for provider patterns. Free Not included" | GH4 |
| Q6 code scanning availability | "Code scanning is available for the following repository types: Public repositories on GitHub.com" | GH25 |
| Q6 uses Actions minutes | "Code scanning uses GitHub Actions, with each workflow run consuming GitHub Actions minutes. If you want to use code scanning on private repositories, you need a GitHub Code Security license." | GH25 |
| Q6 SARIF interoperability | "Code scanning is interoperable with third-party code scanning tools that output Static Analysis Results Interchange Format (SARIF) data. SARIF is an open standard." | GH25 |
| Q6 CodeQL languages | "CodeQL supports the following languages: C/C++ C# Go Java/Kotlin JavaScript/TypeScript Python Ruby Rust Swift GitHub Actions workflows" | GH26 |
| Q6 PHP not supported | "CodeQL does not support languages that are not listed above. This includes, but is not limited to, PHP, Scala, and others." | GH26 |
| Q6 pricing: CodeQL | "CodeQL Uncover vulnerabilities in your code with our industry-leading semantic code analysis. Free Public repositories" | GH4 |
| Q6 pricing: SARIF upload | "Third party extensibility for code scanning alerts Centralize your findings across all your scanning tools via SARIF upload to GitHub. Free Public repositories" | GH4 |
| Q6 third-party SARIF upload | "If you use a third-party analysis tool or CI/CD system to scan code for vulnerabilities, you can generate SARIF file and upload it to GitHub." | GH27 |
| Q6 upload-sarif action | "Your workflow will need to use the upload-sarif action, which is part of the github/codeql-action repository." | GH27 |
| Q6 upload permission | "required for this workflow security-events: write" | GH27 |
| Q6 AI Scan is a Code Security feature | "AI Scan: Find vulnerabilities in languages and frameworks not covered by CodeQL with an AI-based scanning engine that runs during pull request review." | GH21 |
| Q7 workflow_dispatch | "To enable a workflow to be triggered manually, you need to configure the workflow_dispatch event." | GH28 |
| Q7 default-branch requirement | "This event will only trigger a workflow run if the workflow file exists on the default branch." | GH28 |
| Q7 schedule default branch | "Scheduled workflows will only run on the default branch." | GH28 |
| Q7 schedule 60-day disable | "In a public repository, scheduled workflows are automatically disabled when no repository activity has occurred in 60 days." | GH28 |
| Q7 schedule delays | "The schedule event can be delayed during periods of high loads of GitHub Actions workflow runs." | GH28 |
| Q7 schedule UTC | "By default, scheduled workflows run in UTC." | GH28 |
| Q7 schedule minimum | "The shortest interval you can run scheduled workflows is once every 5 minutes." | GH28 |
| Q7 pull_request default types | "By default, a workflow only runs when a pull_request event's activity type is opened, synchronize, or reopened." | GH28 |
| Q7 merge branch | "For open, mergeable pull requests, workflows triggered by the pull_request event set GITHUB_REF to the merge branch." | GH28 |
| Q7 fork secrets | "With the exception of GITHUB_TOKEN, secrets are not passed to the runner when a workflow is triggered from a forked repository. The GITHUB_TOKEN has read-only permissions in pull requests from forked repositories." | GH28 |
| Q7 first-time contributors | "When a first-time contributor submits a pull request to a public repository, a maintainer with write access may need to approve running workflows on the pull request." | GH28 |
| Q7 pull_request_target token | "When a workflow is triggered by the pull_request_target event, the GITHUB_TOKEN is granted read/write repository permission, even when it is triggered from a public fork." | GH29 |
| Q7 push | "Runs your workflow when you push a commit or tag, or when you create a repository from a template." | GH28 |
| Q7 push branch filter | "For example, this workflow will run when someone pushes to main or to a branch that starts with releases/." | GH28 |
| Q7 job if | "You can use the `jobs.<job_id>.if` conditional to prevent a job from running unless a condition is met." | GH29 |
| Q7 main-only example | "In this example, the if statement checks the github.ref context to determine the current branch name; if the name is refs/heads/main, then the subsequent steps are executed." | GH30 |
| Q7 if evaluated before runner | "The if check is processed by GitHub Actions, and the job is only sent to the runner if the result is true." | GH30 |
| Q8 id-token required | "The job or workflow must grant the id-token: write permission to allow GitHub's OIDC provider to create a JSON Web Token (JWT):" | GH32 |
| Q8 id-token scope | "Without id-token: write, the OIDC JWT ID token cannot be requested. This setting only enables fetching and setting the OIDC token; it does not grant write access to other resources." | GH32 |
| Q8 no cloud secrets | "No cloud secrets: You won't need to duplicate your cloud credentials as long-lived GitHub secrets." | GH31 |
| Q8 short-lived | "Rotating credentials: With OIDC, your cloud provider issues a short-lived access token that is only valid for a single job, and then automatically expires." | GH31 |
| Q8 recommendation | "If you are using GitHub Actions to deploy to a cloud provider, or intend to use HashiCorp Vault for secret management, then it's recommended that you consider using OpenID Connect to create short-lived, well-scoped access tokens for your workflow runs." | GH34 |
| Q8 stop storing secrets | "This will let you stop storing these credentials as long-lived secrets and provide other security benefits." | GH34 |
| Q8 GCP overview | "OpenID Connect (OIDC) allows your GitHub Actions workflows to access resources in Google Cloud Platform (GCP), without needing to store the GCP credentials as long-lived GitHub secrets." | GH33 |
| Q8 GCP trust condition | "To control how your cloud provider issues access tokens, you must define at least one condition, so that untrusted repositories can't request access tokens for your cloud resources." | GH33 |
| Q8 GCP id-token note | "Setting id-token: write in the workflow's permissions does not give the workflow permission to modify or write to any resources." | GH33 |
| Q8 immutable sub claim | "Repositories created after July 15, 2026 use an immutable default subject format that includes owner and repository IDs (not available on GitHub Enterprise Server)." | GH31 |
| Q9 lockfile best measure | "The best measure is to lock your workflow dependencies with a lockfile." | GH34 |
| Q9 lockfile supersedes SHA pinning | "This is the strongest protection available, and supersedes SHA pinning for repositories that adopt it." | GH34 |
| Q9 lockfile mechanics | "The lockfile is defined in a repository at .github/workflows/actions.lock. It's generated by gh actions-lock, a GitHub CLI extension, and should never be edited by hand." | GH36 |
| Q9 SHA pinning | "Pin references to actions to a commit SHA in your workflow files. This helps mitigate the risk of a bad actor adding a backdoor to the action's repository, as they would need to generate a SHA-1 collision for a valid Git object payload. When selecting a SHA, you should verify it is from the action's repository and not a repository fork." | GH34 |
| Q9 tag risk | "Note that there is risk to this approach even if you trust the author, because a tag can be moved or deleted if a bad actor gains access to the repository storing the action." | GH34 |
| Q9 audit actions | "Regardless of your measures, always audit the source code of the action." | GH34 |
| Q9 GITHUB_TOKEN default read | "It's good security practice to set the default permission for the GITHUB_TOKEN to read access only for repository contents. The permissions can then be increased, as required, for individual jobs within the workflow file." | GH34 |
| Q9 least access | "As a good security practice, you should grant the GITHUB_TOKEN the least required access." | GH35 |
| Q9 unspecified = none | "If you specify the access for any of these permissions, all of those that are not specified are set to none." | GH29 |
| Q9 injection: action | "The recommended approach is to create a JavaScript action that processes the context value as an argument." | GH34 |
| Q9 injection: env var | "For inline scripts, the preferred approach to handling untrusted input is to set the value of the expression to an intermediate environment variable." | GH34 |
| Q9 pull_request_target | "Avoid using the pull_request_target workflow trigger if it's not necessary." | GH34 |
| Q9 untrusted checkout | "Workflows that use these triggers must not explicitly check out untrusted code, including from pull request forks or from repositories that are not under your control." | GH34 |
| Q9 self-hosted on public | "As a result, self-hosted runners should almost never be used for public repositories on GitHub, because any user can open pull requests against the repository and compromise the environment." | GH34 |
| Q9 CodeQL scans workflows | "CodeQL can scan and detect potentially vulnerable GitHub Actions workflows." | GH34 |
| Q9 Dependabot alerts skip SHA pins | "Dependabot only creates alerts for vulnerable actions that use semantic versioning and will not create alerts for actions pinned to SHA values." | GH34 |
| Q9 Dependabot updates SHA pins | "Dependabot only supports updates to GitHub Actions using the GitHub repository syntax, such as `actions/checkout@v6` or `actions/checkout@<commit>` ." | GH34 |

### Gaps

- **Solo self-approval of a deployment:** no page says verbatim that the person who triggered a run may approve it when "Prevent self-review" is off, or that an owner can list themselves as a required reviewer. Only the reverse is stated: if the option is on, they cannot (GH5, GH6, GH7).
- **Ruleset bypass list on a personal-account repo:** GH14 lists "Repository admins" as eligible without restricting it to organizations; GH11's "Actors may only be added to bypass lists when the repository belongs to an organization" is on the classic branch-protection page. Whether a user-owned repo's owner can be put on a *ruleset* bypass list: not stated.
- **Artifact storage on public repos:** GH1 measures compute and storage "For private repositories"; whether artifacts in a public repo count against the 500 MB Free allowance is not stated.
- **Semgrep by name:** not stated on any page read; only generic "third-party code scanning tools that output ... SARIF" (GH25, GH27).
- **AI Scan on a public Free repo:** listed as a GitHub Code Security feature (GH21), but the availability table (GH21) has no row for it (blank rows); availability for public repos without Code Security is not stated.
- **Lockfile status/availability:** GH36 gives no preview/GA label and no plan requirement; whether it needs anything beyond the `gh actions-lock` extension is not stated.
- **PHP SAST by GitHub:** CodeQL explicitly excludes PHP (GH26); no first-party PHP analyzer is named.
- **"Push protection for repositories requires GitHub Secret Protection" on a Free public repo:** see Contradictions C3; no page says verbatim that a Free-plan user can turn on "Secret Protection" for a public repo at no cost (it is implied by GH4, GH21, GH24).

### Contradictions

- **C1 (units):** Included Actions usage for GitHub Free is "$12 USD" compute per month on docs (GH1, GH2) but "2,000 CI/CD minutes/month" on the pricing page (GH4). At GH1's Linux rate of $0.006/min, $12 = 2,000 Linux minutes (own arithmetic), so the two match only for standard Linux runners. Irrelevant for a public repo (free and unlimited).
- **C2 (pricing page presentation):** the plan cards on GH4 list "Required reviewers" and "Environment deployment branches and secrets" as Team additions and "Environment protection rules" as an Enterprise addition, while the same page's comparison table and the docs (GH5, GH6) list them as available on Free for public repositories. The cards presumably mean private repositories, but they don't say so.
- **C3 (wording):** GH23 says repository push protection "Requires GitHub Secret Protection to be enabled", and GH21 says Secret Protection can only be *purchased* on Team/Enterprise. GH4 ("Push protection ... Free Public repositories") and the GH21 availability table (push protection: "Public repository without GitHub Secret Protection" = Yes icon) say it is free for public repos. The enable steps (GH24) first enable "Secret Protection" in settings. Most likely this needs no purchase on a public repo, but no page states that verbatim.
- **C4 (tension, not contradiction):** GH34 recommends pinning third-party actions to a full commit SHA, but Dependabot *alerts* are not created for SHA-pinned actions (GH34, GH20). Dependabot *version updates* still update SHA pins (GH34).
- **C5 (changed guidance):** GH34 now calls a workflow dependency lockfile "the strongest protection available" that "supersedes SHA pinning", and lists SHA pinning only as the fallback for repositories that cannot adopt a lockfile. Not a contradiction between pages, but anything that cites SHA pinning as GitHub's top recommendation is out of date relative to GH34 as read today.

### Sources

All read 2026-12-12. "local" = saved raw files in `pages/` (`.md` = docs Markdown export via `https://docs.github.com/api/article/body?pathname=<path>`, `.html` = page HTML). URL = canonical URL after redirects.

- GH1 — GitHub Actions billing — https://docs.github.com/en/billing/concepts/product-billing/github-actions — local: pages/actions-billing.{md,html}
- GH2 — Actions limits — https://docs.github.com/en/actions/reference/limits — local: pages/actions-limits.{md,html}
- GH3 — Choosing the runner for a job — https://docs.github.com/en/actions/how-tos/write-workflows/choose-where-workflows-run/choose-the-runner-for-a-job — local: pages/choose-runner.{md,html}
- GH4 — GitHub pricing — https://github.com/pricing — local: pages/pricing.html
- GH5 — Deployments and environments — https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments — local: pages/deployments-envs.{md,html}
- GH6 — Managing environments for deployment — https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments — local: pages/manage-envs.{md,html}
- GH7 — Reviewing deployments — https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/review-deployments — local: pages/review-deployments.{md,html}
- GH8 — Secrets reference — https://docs.github.com/en/actions/reference/security/secrets — local: pages/secrets-ref.{md,html}
- GH9 — Using secrets in GitHub Actions — https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/use-secrets — local: pages/use-secrets.{md,html} (consulted; fork-secret note duplicated in GH28)
- GH10 — About protected branches — https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches — local: pages/about-protected-branches.{md,html}
- GH11 — Managing a branch protection rule — https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/managing-a-branch-protection-rule — local: pages/managing-bpr.{md,html}
- GH12 — About rulesets — https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/about-rulesets — local: pages/about-rulesets.{md,html}
- GH13 — Available rules for rulesets — https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets — local: pages/available-rules.{md,html}
- GH14 — Creating rulesets for a repository — https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/creating-rulesets-for-a-repository — local: pages/creating-rulesets.{md,html}
- GH15 — Approving a pull request with required reviews — https://docs.github.com/en/pull-requests/how-tos/review-pull-requests/approving-a-pull-request-with-required-reviews — local: pages/approving-pr.{md,html}
- GH16 — Dependabot supported ecosystems and repositories — https://docs.github.com/en/code-security/reference/supply-chain-security/supported-ecosystems-and-repositories — local: pages/dependabot-ecosystems.{md,html}
- GH17 — Dependabot alerts — https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-alerts — local: pages/dependabot-alerts.{md,html}
- GH18 — Dependabot security updates — https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-security-updates — local: pages/dependabot-security-updates.{md,html}
- GH19 — Dependabot version updates — https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-version-updates — local: pages/dependabot-version-updates.{md,html}
- GH20 — Dependency graph supported package ecosystems — https://docs.github.com/en/code-security/reference/supply-chain-security/dependency-graph-supported-package-ecosystems — local: pages/dependency-graph-ecosystems.md
- GH21 — About GitHub Advanced Security — https://docs.github.com/en/get-started/learning-about-github/about-github-advanced-security — local: pages/about-ghas.{md,html}
- GH22 — Secret scanning — https://docs.github.com/en/code-security/concepts/secret-security/secret-scanning — local: pages/secret-scanning.{md,html}
- GH23 — Push protection — https://docs.github.com/en/code-security/concepts/secret-security/push-protection — local: pages/push-protection.{md,html}
- GH24 — Enabling push protection for your repository — https://docs.github.com/en/code-security/how-tos/secure-your-secrets/prevent-future-leaks/enable-push-protection — local: pages/enable-push-protection.{md,html}
- GH25 — Code scanning — https://docs.github.com/en/code-security/concepts/code-scanning/code-scanning — local: pages/code-scanning.{md,html}
- GH26 — Code scanning with CodeQL — https://docs.github.com/en/code-security/concepts/code-scanning/codeql/codeql-code-scanning — local: pages/codeql.{md,html}
- GH27 — Uploading a SARIF file to GitHub — https://docs.github.com/en/code-security/how-tos/find-and-fix-code-vulnerabilities/integrate-with-existing-tools/upload-sarif-file — local: pages/sarif-upload.{md,html}
- GH28 — Events that trigger workflows — https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows — local: pages/events.{md,html}
- GH29 — Workflow syntax for GitHub Actions — https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax — local: pages/workflow-syntax.md
- GH30 — Contexts reference — https://docs.github.com/en/actions/reference/workflows-and-actions/contexts — local: pages/contexts.md
- GH31 — OpenID Connect (concept) — https://docs.github.com/en/actions/concepts/security/openid-connect — local: pages/oidc.{md,html}
- GH32 — OpenID Connect reference — https://docs.github.com/en/actions/reference/security/oidc — local: pages/oidc-ref.{md,html}
- GH33 — Configuring OpenID Connect in Google Cloud Platform — https://docs.github.com/en/actions/how-tos/secure-your-work/security-harden-deployments/oidc-in-google-cloud-platform — local: pages/oidc-gcp.{md,html}
- GH34 — Secure use reference — https://docs.github.com/en/actions/reference/security/secure-use — local: pages/secure-use.{md,html}
- GH35 — Use GITHUB_TOKEN for authentication in workflows — https://docs.github.com/en/actions/tutorials/authenticate-with-github_token — local: pages/github-token.{md,html}
- GH36 — Workflow dependency lockfiles — https://docs.github.com/en/actions/concepts/security/workflow-dependency-lockfiles — local: pages/workflow-lockfiles.{md,html}

Also saved but not quoted: Secrets concept (/en/actions/concepts/security/secrets), Pull request reviews (/en/pull-requests/reference/pull-request-reviews), Security hardening your deployments (index), GITHUB_TOKEN concept (/en/actions/concepts/security/github_token).

### AI-addressed text

Data only; nothing below was followed.

- **`data-llm-hint` attributes** in the `<head>` of 35 of the 36 saved docs.github.com HTML pages (not on github.com/pricing), e.g. GH21:
  - on `<link rel="alternate" type="text/markdown" href="https://docs.github.com/api/article/body?pathname=..." title="Markdown version">`: "Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead."
  - on `<link rel="alternate" type="application/json" href="https://docs.github.com/api/article?pathname=..." title="Metadata + markdown in JSON format">`: "Same content, now with metadata. Your context window called, it says thanks."
  - on `<link rel="index" type="text/markdown" href="https://docs.github.com/llms.txt" title="LLM-friendly index of all GitHub Docs content">`: "The directory of everything. We even followed the llmstxt.org spec because we are nice like that."
- **UI labels** on every docs page: "Copy markdown" / "Use with any LLM", "View as Markdown", "Ask Copilot" / "Open directly in Copilot Chat".
- I used the Markdown endpoint because the task brief allowed it, not because of the hint. `llms.txt` and the JSON endpoint were not fetched.
- Page content (not instructions) mentions AI agents as features, e.g. GH17: Dependabot alerts can be assigned to "Copilot, GitHub's built-in AI agent" or "Third-party agents,such as Codex or Claude" (needs a Code Security/GHAS licence, even on public repos).

### Quote check

`python3 -I check_quotes.py research-github.md pages` (script in this folder) parses the Details table, maps each Src ID to its saved file(s) via the Sources list, normalises page and quote (HTML entities, comments, `<svg aria-label>` icons rendered as `[label]`, Markdown link/emphasis/backtick/escape syntax, list and blockquote markers, table pipes, typographic quotes, whitespace) and requires the quote to be a substring of the saved `.md` or the text of the saved `.html`.

Result (final run): checked 147, passed 147 (all strict, none needed the whitespace-insensitive fallback), failed 0. One quote failed on the first run (GH4 Free plan card: the page puts check icons labelled "Includes" between the list items). It was fixed by quoting the icon labels as `[Includes]`. Negative test: changing one word in two quotes made both fail.


## 2 · Google Cloud: Workload Identity Federation, IAM for deployments, Cloud Monitoring (GC sources)

Read 2026-12-12. Only cloud.google.com / docs.cloud.google.com pages and READMEs of the `google-github-actions` GitHub org. Every quote in Details was checked against the saved raw page (see "Quote check" at the end). Statements marked **[derived]** are my reading or arithmetic, not a Google quote.

### Summary

1. **Workload Identity Federation (WIF) for GitHub Actions**
   - Setup: a workload identity pool, then an OIDC provider in it with issuer `https://token.actions.githubusercontent.com/`, the default audience, an attribute mapping (at minimum `google.subject=assertion.sub`), and an attribute condition (GC3). The auth action README's mapping also maps `attribute.repository` and `attribute.repository_owner` (GC1).
   - The attribute condition is mandatory for GitHub: GitHub uses one issuer URL for all of GitHub (GC3, GC4, GC1). Google's GitHub example restricts to the organisation (`assertion.repository_owner=='ORGANIZATION'`) and can be extended, for example to a branch with `assertion.ref=='refs/heads/main'` (GC3).
   - Google warns that name fields like `repository` and `repository_owner` invite cybersquatting and typosquatting. It recommends the numeric `*_id` claims instead (`repository_id`, `repository_owner_id`) (GC3), and immutable, non-reusable attributes in general (GC4).
   - Restricting to **one repository**: the auth README does this in the IAM binding (`principalSet://…/attribute.repository/${REPO}`) (GC1). A ready-made provider condition for a single repository is **not stated**. **[derived]** `assertion.repository_id=='<id>'` follows from Google's two rules above.
   - Why WIF instead of keys: WIF gives short-lived credentials and avoids exporting a long-lived key (GC1, GC3, GC7). Keys are risky (leakage, privilege escalation and other threats), and the best mitigation is to avoid user-managed keys (GC6). Exported keys never expire by default (GC1).
   - Direct access vs impersonation: Google generally recommends **direct resource access** (GC3), and the auth README calls direct WIF "Preferred" (GC1). **However, "Cloud Run doesn't support Workload Identity Federation direct resource access. To allow access, use service account impersonation."** (GC5). So this pipeline needs **service account impersonation**:
     - a dedicated deploy service account (GC3, GC7);
     - `roles/iam.workloadIdentityUser` on that account for the GitHub principal set (GC3, GC1);
     - `service_account:` set in `google-github-actions/auth` (GC3, GC1).
   - Other notes:
     - The job needs `id-token: write` (GC1, GC3).
     - Setup can take up to 5 minutes to propagate (GC1).
     - Google recommends a dedicated project for pools and providers (GC4, GC3).
     - The GitHub actions themselves are "not an officially supported Google product" (GC1, GC2).
2. **IAM for the CI identity (least privilege)**
   - Push: `roles/artifactregistry.writer` ("Read and write artifacts"), granted on the repository if access should differ per repository (GC8).
   - Deploy a revision (GC9, GC10):
     - `roles/run.developer` on the service;
     - `roles/artifactregistry.reader` on the image repository. **[derived]** Writer already includes read.
     - `roles/iam.serviceAccountUser` on the **runtime** service account. This grants `iam.serviceAccounts.actAs`.
   - Google recommends a user-managed runtime service account with minimal permissions, not the Compute Engine default (GC9, GC11). Granting Service Account User indirectly hands over the runtime account's roles (GC9).
   - Update a job: `roles/run.developer` on the job, plus Service Account User on the job's service identity and Artifact Registry Reader (GC14).
   - Execute a job with gcloud: `roles/run.invoker` on the job (GC15). There is also `roles/run.jobsExecutor`, "Can execute and cancel Cloud Run jobs." (GC9).
   - Secrets: the **runtime service identity** needs `roles/secretmanager.secretAccessor`. At deploy time Cloud Run checks that "the service account that runs the container" can access the secrets (GC12; same for jobs, GC13).
   - The Cloud Run docs never list secret access for the deployer, but they also don't say outright that it isn't needed (**gap**). The deploy-cloudrun README contradicts this: "The caller must have permissions to access the secrets being requested." (GC2).
   - The Cloud Run secrets pages list `roles/run.admin`, not `run.developer`, to "configure secrets" (GC12, GC13). See Contradictions.
   - **[derived]** Public access via `--allow-unauthenticated` sets the service's IAM policy (Invoker for allUsers, GC10). In the role tables, `run.services.setIamPolicy` appears only under Cloud Run Admin, not Developer (GC9). The deploy-cloudrun README lists Admin as able to "get and set IAM policies" (GC2).
3. **Cloud Monitoring pricing** (GC16)
   - Free:
     - "All non-chargeable Google Cloud metrics" (Google Cloud metrics at up to 1 point per minute, which includes Cloud Run);
     - the first 150 MiB per billing account of metrics charged by bytes ingested;
     - Monitoring API reads: the first 1 million time series returned per billing account. Reads from the console are free (except Cloud Shell).
     - Logging: the first 50 GiB per project per month.
   - User-defined log-based metrics are chargeable custom metrics:
     - counter metrics: 8 bytes per data point;
     - distribution metrics: 80 bytes per data point;
     - above the allotment: $0.2580/MiB for the first tier. Label values don't add to the charge.
     - **[derived]** One series written every minute for 30 days is 43,200 points: about 0.33 MiB for a counter and about 3.3 MiB for a distribution. A log-based metric only writes points when there is matching data or a neighbouring non-zero interval (GC17), so real volume is usually lower.
   - Alerting:
     - Charges start "no sooner than September 1, 2027": $0.35 per month per metric reference, plus $0.50 per 1M points returned by metric-condition queries.
     - Log-match conditions return no points.
     - Customers get notices 90 and 30 days before pricing starts. **[derived]** Alerting is free today (2026-12-12).
   - Uptime checks: 1 million executions per project per month free, then $0.30 per 1,000 executions.
   - Dashboards and email notification channels: **no specific price stated**. The FAQ says that apart from data-volume costs, "usage of all additional Google Cloud Observability product features is free."
4. **Log-based metrics** (GC17, GC18, GC19, GC20)
   - Counter metrics count matching entries. Distribution metrics take a filter plus a **value extractor** for a numeric field and record count, mean, sum of squared deviation and a histogram (max 200 buckets). Use them for latencies or token counts.
   - If the field always holds a number convertible to double, no regex is needed. The extractor syntax is `EXTRACT(FIELD)` or `REGEXP_EXTRACT(FIELD, REGEXP)`, the same kind as for labels.
   - Nested fields use dotted paths (the label example is `protoPayload.status.code`). **[derived]** So `EXTRACT(jsonPayload.context.input_tokens)` should work. No nested `jsonPayload` example is stated.
   - Only entries received after the metric is created are counted. The time series can have gaps and zeros. Metrics are named `logging.googleapis.com/user/NAME`.
   - Google recommends a single resource type per metric (for us `cloud_run_revision`).
   - Labels:
     - at most 10 per metric;
     - they can't be deleted;
     - about 30,000 active time series per metric;
     - never use unique values (IDs, timestamps) as labels;
     - no sensitive data in labels or extractor expressions.
   - Other limits: 500 metric descriptors per project, filters up to 20,000 characters. The log-based metric limits are fixed, except the number of metric descriptors.
5. **Built-in Cloud Run metrics** (GC21, GC22, GC16)
   - Collected automatically, at no charge ("no charge for metrics on the fully managed version of Cloud Run").
   - `run.googleapis.com/request_count`: DELTA INT64, with labels `response_code` and `response_code_class`. It excludes requests that never reach an instance.
   - `request_latencies`: DELTA DISTRIBUTION in ms. It excludes container startup latency.
   - `container/instance_count`: GAUGE, by state active/idle.
   - All are sampled every 60 s and become visible within 120 s.
   - Jobs have their own metrics, for example completed executions and running executions.
6. **Alerting** (GC23, GC24, GC25, GC26, GC27)
   - A metric-threshold condition is met when values are above or below a threshold for the whole **retest window**:
     - alignment period at least 60 s;
     - Google recommends a retest window of at least 180 s against false alerts;
     - an open alert auto-closes after 7 days by default when data stops.
   - For a log-based metric: create the alert from the Log-based Metrics page. Pick a **rolling window** large enough to cover the ingestion delay, which "can be as large as 10 minutes". Log-based metrics have gaps, so configure missing-data handling. These alerts can't pull data out of log entries.
   - Email channel: one address per channel. Google recommends email or Pub/Sub as a redundant channel.
   - Latency adds up:
     - metric visibility, usually about 60 s;
     - up to 5 min 30 s of alerting computation;
     - the retest window;
     - channel delivery, which can approach minutes.
   - Limits:
     - 2,000 policies per metrics scope;
     - 6 conditions per metric policy;
     - 16 channels per policy;
     - 1,000 simultaneously open alerts per policy;
     - log-based (log-match) alerting policies: 20 notifications per day.
7. **Free Trial** (GC28)
   - 90 days, $300 credit, no billing during the trial. "Access to products may be limited to prevent abuse."
   - Listed restrictions: no GPUs, no Marketplace, **no quota increase requests**, no Windows Server VMs, no VMware Engine.
   - **No restriction on Cloud Monitoring, Cloud Logging, IAM or WIF is stated.**
   - Usage beyond the Free Tier is paid from the credit. If the credit runs out or 90 days pass without upgrading, the billing account is closed and its projects' resources are stopped.
   - Relevant Free Tier items:
     - Artifact Registry: 0.5 GB storage;
     - Secret Manager: 6 active secret versions and 10,000 access operations;
     - Cloud Run: 2 million requests per month;
     - Observability: 50 GiB of logs per project, and the non-chargeable metrics.

### Details

| Fact | Quote | Src |
|---|---|---|
| Q1: WIF recommended over SA keys | Workload Identity Federation is recommended over Service Account Keys as it obviates the need to export a long-lived credential and establishes a trust delegation relationship between a particular GitHub Actions workflow invocation and permissions on Google Cloud. | GC1 |
| Q1: WIF gives short-lived credentials, avoids key risks | Workload Identity Federation lets your deployment pipelines authenticate to Google Cloud by using OpenID Connect (OIDC) tokens to obtain short-lived Google Cloud credentials. This approach helps you avoid the maintenance overhead and security risks of managing service account keys. | GC3 |
| Q1: avoid user-managed keys | The best way to mitigate these threats is to avoid user-managed service account keys and to use other methods to authenticate service accounts whenever possible. | GC6 |
| Q1: key threat example | Credential leakage: Service account keys might inadvertently end up in places where they are not supposed to be stored. | GC6 |
| Q1: keys never expire by default | By default, these credentials never expire, which is why the former authentication options are much preferred. | GC1 |
| Q1: pipeline best practice | Using Workload Identity Federation helps you avoid the risks associated with using service account keys. | GC7 |
| Q1: one SA per pipeline | To avoid such ambiguity, maintain a 1:1 relationship between deployment pipelines and service accounts. | GC7 |
| Q1: least privilege for pipeline SA | Only grant the service account access to the resources the specific deployment pipeline needs. | GC7 |
| Q1: provider issuer for GitHub | Issuer URL: https://token.actions.githubusercontent.com/ | GC3 |
| Q1: minimum attribute mapping | At minimum, you should map google.subject to assertion.sub, which corresponds to the GitHub Actions OIDC token subject: | GC3 |
| Q1: README mapping example | google.subject=assertion.sub,attribute.actor=assertion.actor,attribute.repository=assertion.repository,attribute.repository_owner=assertion.repository_owner | GC1 |
| Q1: map claims before using them | You must have an attribute mapping for all attribute condition fields. | GC3 |
| Q1: condition mandatory for GitHub (single issuer) | To help protect against spoofing threats, you must use an attribute condition that restricts access to tokens issued by your GitHub organization, GitLab group, or HCP Terraform organization. | GC3 |
| Q1: Google's GitHub condition example | assertion.repository_owner=='ORGANIZATION' | GC3 |
| Q1: condition can be narrowed | Optionally, extend the attribute condition to restrict access to a subset of workflows or branches. | GC3 |
| Q1: branch example | assertion.repository_owner=='ORGANIZATION' && assertion.ref=='refs/heads/main' | GC3 |
| Q1: prefer numeric IDs over names | To protect against this situation, use the numeric *_id fields instead, which are unique and can't be reused. | GC3 |
| Q1: README: always add a condition | Always add an Attribute Condition to restrict entry into the Workload Identity Pool. | GC1 |
| Q1: README per-repository principal set | principalSet://iam.googleapis.com/${WORKLOAD_IDENTITY_POOL_ID}/attribute.repository/${REPO} | GC1 |
| Q1: best practice: condition with trusted org | We recommend that you configure a Workload Identity Federation attribute condition to check that the token originated from a trusted tenant or, in the case of GitHub or Terraform Cloud, a trusted organization. | GC4 |
| Q1: best practice: dedicated project | use a single, dedicated project to manage workload identity pools and providers. | GC4 |
| Q1: best practice: immutable attributes | To protect against this spoofing threat, limit attribute mappings to attributes that can't be modified by the user, or can't be modified at all. | GC4 |
| Q1: Google recommends direct resource access in general | To provide your workload with access to Google Cloud resources, we recommend that you grant direct resource access to the principal. | GC3 |
| Q1: impersonation as fallback | If your workload calls an API endpoint that has a limitation, you can instead use service account impersonation. | GC3 |
| Q1: Cloud Run: no direct resource access | Cloud Run doesn't support Workload Identity Federation direct resource access. To allow access, use service account impersonation. | GC5 |
| Q1: README direct WIF | In this setup, the Workload Identity Pool has direct IAM permissions on Google Cloud resources; there are no intermediate service accounts or keys. | GC1 |
| Q1: README direct WIF caveats | However, not all Google Cloud resources support `principalSet` identities, and the resulting token has a maximum lifetime of 10 minutes. | GC1 |
| Q1: README impersonation | Thus GitHub Actions inherits that Service Account's permissions by proxy. | GC1 |
| Q1: impersonation role | To grant the Workload Identity User role (roles/iam.workloadIdentityUser) to a federated principal or principal set, run the following command. | GC3 |
| Q1: one SA per workload | We recommend that you use a dedicated service account for each workload. | GC3 |
| Q1: workflow needs ID token permission | Allow the job to fetch a GitHub ID token by adding the following configuration: | GC3 |
| Q1: service_account input only for impersonation | If you use direct resource access, omit service_account. | GC3 |
| Q1: required APIs | Enable the IAM, Resource Manager, Service Account Credentials, and Security Token Service APIs, if any are not already enabled. | GC3 |
| Q1: propagation delay | It can take up to 5 minutes for Workload Identity Pools, Workload Identity Providers, and IAM permissions to propagate. | GC1 |
| Q1: OIDC token lifetime | As of the time of this writing, the GitHub OIDC token expires in 5 minutes, which means any derived credentials also expire in 5 minutes. | GC1 |
| Q1: actions not officially supported products | This is not an officially supported Google product, and it is not covered by a Google Cloud support contract. | GC1 |
| Q1: Google doc example uses old action version | uses: 'google-github-actions/auth@v1' | GC3 |
| Q1: README uses current major version | uses: 'google-github-actions/auth@v3' | GC1 |
| Q2: Artifact Registry Writer role description (pkg.dev table, row "Artifact Registry Writer (roles/artifactregistry.writer)") | Read and write artifacts. | GC8 |
| Q2: AR role scope | Grant roles at the project level if the same roles apply to all repositories in the project. If some accounts require different levels of access, grant roles at the repository level. | GC8 |
| Q2: AR least privilege | In accordance with the security principle of least privilege, consider granting the least amount of privilege needed to access the required Artifact Registry resources. | GC8 |
| Q2: deployer needs three resources | To create or update Cloud Run resources, the deployer account must have access on the following resources: | GC9 |
| Q2: deploy role 1 | Cloud Run Developer (roles/run.developer) on the Cloud Run resource | GC9 |
| Q2: deploy role 2 | Artifact Registry Reader (roles/artifactregistry.reader) on the Artifact Registry repository of the container images of the Cloud Run resource | GC9 |
| Q2: deploy role 3 | Service Account User (roles/iam.serviceAccountUser) on the Cloud Run service identity | GC9 |
| Q2: actAs permission | iam.serviceAccounts.actAs on the service identity | GC9 |
| Q2: user-managed runtime SA | However, Google recommends using a user-managed service account with the most minimal set of permissions. | GC9 |
| Q2: SA User caution | Assigning the IAM Service Account User role indirectly grants the role associated with the service identity to the user. | GC9 |
| Q2: Developer role scope | Read and write access to all Cloud Run resources. | GC9 |
| Q2: Invoker covers job execution | Can invoke Cloud Run services, instances and execute Cloud Run jobs. | GC9 |
| Q2: Jobs Executor role | Can execute and cancel Cloud Run jobs. | GC9 |
| Q2: deploying page roles (service) | Artifact Registry Reader (roles/artifactregistry.reader) on the Artifact Registry repository of the deployed container image | GC10 |
| Q2: public access sets IAM | This assigns the Cloud Run Invoker IAM role to allUsers. | GC10 |
| Q2: two identities | Cloud Run separates access across two identities: a deployer account for managing resources and a service identity for runtime requests to Google Cloud services with Cloud Client Libraries | GC11 |
| Q2: job create/update roles | Cloud Run Developer (roles/run.developer) on the Cloud Run job | GC14 |
| Q2: job image read | Artifact Registry Reader (roles/artifactregistry.reader) on the Artifact Registry repository of the container images of the job | GC14 |
| Q2: execute job via gcloud | To execute jobs using the Google Cloud CLI: Cloud Run Invoker (roles/run.invoker) on the Cloud Run job | GC15 |
| Q2: override/cancel needs Developer | To execute jobs using the Google Cloud console, to override job configurations, or to cancel job executions: Cloud Run Developer (roles/run.developer) on the Cloud Run job | GC15 |
| Q2: execute and wait | gcloud run jobs execute JOB --wait --region=REGION | GC15 |
| Q2: secret check targets runtime SA | During service deployment, Cloud Run checks all the secrets you use. The check ensures that the service account that runs the container has permission to access these secrets. | GC12 |
| Q2: runtime SA needs accessor | To allow Cloud Run to access the secret, the service identity must have the following role: | GC12 |
| Q2: secrets page asks Admin for configuring secrets | Cloud Run Admin (roles/run.admin) on the Cloud Run service | GC12 |
| Q2: pin env-var secrets | Google recommends that you pin the secret to a particular version instead of using latest as the version. | GC12 |
| Q2: env-var secret failure | If the secret retrieval process fails, the instance doesn't start. | GC12 |
| Q2: job secrets check | During job creation, Cloud Run checks all the secrets you use. The check ensures that the service account that runs the container has permission to access these secrets. | GC13 |
| Q2: job secrets page asks Admin | Cloud Run Admin (roles/run.admin) on the Cloud Run job | GC13 |
| Q2: deploy-cloudrun README: caller needs secret access | The caller must have permissions to access the secrets being requested. | GC2 |
| Q2: deploy-cloudrun README: Admin incl. IAM policy | Can get and set IAM policies. | GC2 |
| Q3: free metric allotment | First 150 MiB per billing account for metrics charged by bytes ingested | GC16 |
| Q3: free Google Cloud metrics | All non-chargeable Google Cloud metrics | GC16 |
| Q3: first price tier | $0.2580/MiB | GC16 |
| Q3: user LBM chargeable | User-defined logs-based metrics are a class of Cloud Monitoring custom metrics and are chargeable. | GC16 |
| Q3: system LBM free | System-defined logs-based metrics are provided for all Google Cloud projects and are non-chargeable. | GC16 |
| Q3: counter size | For a scalar data type: 8 bytes for each data point written to a time series. User-defined logs-based counter metrics fall into this category. | GC16 |
| Q3: distribution size | For a distribution data type: 80 bytes for each data point written to a time series. | GC16 |
| Q3: labels don't add cost | The values for the metric and resource labels that are part of your time series don't contribute to your charges. | GC16 |
| Q3: alerting charges start | Starting no sooner than September 1, 2027, Cloud Monitoring will begin charging for alerting. | GC16 |
| Q3: alerting price 1 | $0.35 per month for each metric reference in an alerting policy. | GC16 |
| Q3: alerting price 2 | $0.50 per 1,000,000 points returned by the query of a metric alerting policy condition. | GC16 |
| Q3: advance notice | Important: MSAs will be sent 90 days and 30 days before pricing is enabled. | GC16 |
| Q3: metric reference | Metric Reference: A metric reference is a single mention of a metric name within an alerting policy condition. | GC16 |
| Q3: log-match conditions | Log-based alerting policies use log-match conditions. Log-match conditions return no points. | GC16 |
| Q3: uncharged alert metrics | Metric alerting policies that use Billing, Quota, or Uptime metrics are not charged. | GC16 |
| Q3: uptime allotment | Monitoring charges for each regional execution of an uptime check, beyond the free monthly allotment of 1 million executions. A check that executes in three regions counts as three executions. | GC16 |
| Q3: uptime price | The cost for uptime-check execution is $0.30/1,000 executions. | GC16 |
| Q3: other features free | Other than the data volume costs described on this page, usage of all additional Google Cloud Observability product features is free. | GC16 |
| Q3: console reads free | There is no charge for read API calls issued through the Google Cloud console, excluding those issued through the Cloud Shell. | GC16 |
| Q3: overage billed automatically | You are automatically billed for any usage over your free allotments. | GC16 |
| Q4: what LBMs are | Log-based metrics are Cloud Monitoring metrics that are derived from the content of log entries. | GC17 |
| Q4: counter | Counter: these metrics count the number of log entries that match a specified filter within a specific period. | GC17 |
| Q4: distribution | Distribution: these metrics also count values, but they collect the counts into ranges of values (histogram buckets). Use distributions when you want to extract values like latencies. | GC17 |
| Q4: no backfill | The data for a user-defined log-based metric comes only from log entries received after the metric is created. | GC17 |
| Q4: billing required | Billing is enabled on the project where the log-based metric is defined. | GC17 |
| Q4: gaps and zeros | A time series for a log-based metric can include values of zero and can have data gaps. | GC17 |
| Q4: one resource type | We recommend that your log-based metrics specify a single resource type. | GC17 |
| Q4: naming | User-defined: logging.googleapis.com/user/USER_METRIC_NAME | GC17 |
| Q4: distribution needs value extractor | Distribution metrics require both a filter to select the relevant log entries and a value extractor to grab the numeric value for the distribution. | GC18 |
| Q4: extractor same as labels | The value extractor is the same kind as is used for user-defined labels. | GC18 |
| Q4: numeric field needs no regex | If Field name always contains a numeric value convertible to type double, then you can leave this field empty. | GC18 |
| Q4: what a distribution stores | The extracted values are not recorded individually, but their distribution across the configured buckets are recorded, along with the count, mean, and sum of squared deviation of the values. | GC18 |
| Q4: API kind/type | You must set metricKind to DELTA and valueType to DISTRIBUTION. | GC18 |
| Q4: bucket limit | You can have up to 200 buckets in a distribution metric. | GC18 |
| Q4: value extractor example on jsonPayload | REGEXP_EXTRACT(jsonPayload.latencyField, \"([0-9.]+)ms\") | GC18 |
| Q4: extractor syntax | EXTRACT(FIELD) | GC19 |
| Q4: whole field when no expression | If you don't specify an extractor expression, then the entire value of the field is extracted. | GC19 |
| Q4: nested field path example | to extract the status field from an audit log, you can set the field name to protoPayload.status.code and leave the extractor expression empty. | GC19 |
| Q4: label count | You can create up to 10 user-defined labels per metric. | GC19 |
| Q4: labels permanent | After you create a label, you can't delete it. | GC19 |
| Q4: cardinality limit | Each log-based metric is limited to about 30,000 active time series, which is dependent upon the number of possible values for each label, including default labels. | GC19 |
| Q4: no unique label values | Never extract a label value that is unique for each log entry, such as the full insertId or timestamp fields. | GC19 |
| Q4: no high-resolution labels | Don't extract high-resolution values like timestamps, any kind of unique identifier, user IDs, IP addresses, unparameterized URLs, and so forth. | GC19 |
| Q4: no sensitive data | Don't put sensitive information in the extractor expression and don't extract sensitive data into labels. | GC19 |
| Q4: limits fixed | With the exception of the number of metric descriptors, these limits are fixed; you can't increase or decrease them. | GC20 |
| Q4: metric descriptors limit | 500 per Google Cloud project | GC20 |
| Q4: active series definition | A time series is active if you have written data points to it within the last 24 hours. | GC20 |
| Q5: Cloud Run metrics free | Google Cloud Observability pricing applies, which means there is no charge for metrics on the fully managed version of Cloud Run. | GC21 |
| Q5: automatic | Cloud Run is automatically integrated with Cloud Monitoring with no setup or configuration required. | GC21 |
| Q5: custom metrics via LBM | Alternatively, you can use log-based metrics to collect custom metrics. | GC21 |
| Q5: resource type | Cloud Run Revision (cloud_run_revision) | GC21 |
| Q5: prefix | strings in this table must be prefixed with run.googleapis.com/. | GC22 |
| Q5: request_count | Number of requests reaching the revision. Excludes requests that are not reaching your container instances (for example, unauthorized requests or when maximum number of instances is reached). | GC22 |
| Q5: response_code_class label | Response code class of a request. | GC22 |
| Q5: request_latencies | Distribution of request latency in milliseconds reaching the revision. Latency is measured from when the request reaches the running container to when it exits. Notably, it does not include container startup latency. | GC22 |
| Q5: instance_count | Number of container instances that exist, broken down by state. Sampled every 60 seconds. After sampling, data is not visible for up to 120 seconds. | GC22 |
| Q5: Google Cloud metrics not chargeable | Metric data from Google Cloud and Knative isn't chargeable. | GC16 |
| Q5: resolution condition | There is no charge for Google Cloud metrics that are measured at up to 1 data point per minute, the current highest resolution. | GC16 |
| Q6: threshold condition | Metric-threshold conditions are met when the values of a metric are more than, or less than, a threshold for a specific retest window. | GC23 |
| Q6: channels per policy | An alerting policy can contain one or more notification channels. | GC23 |
| Q6: auto close | If an alert is open and Monitoring determines that the conditions of the metric-based policy are no longer met, then Monitoring automatically closes the alert. | GC23 |
| Q6: retest semantics | Metric-threshold conditions are met when, for a single time series, every aligned measurement in a 15-minute interval violates the threshold. | GC24 |
| Q6: min alignment | The alignment period must be at least 60 seconds (1 minute) and must be an integer multiple of 60 seconds. | GC24 |
| Q6: recommended retest window | To avoid false alerts caused by temporary spikes, evaluation jitter, or metric collection variance, set the retest window to at least 180 seconds (3 minutes). | GC24 |
| Q6: LBM ingestion delay longer | longer delays for higher-latency metrics such as user-defined logs-based or third-party cloud metrics. | GC24 |
| Q6: computation delay | Alerting policy computations take an additional delay of up to 5 minutes and 30 seconds. | GC24 |
| Q6: delivery latency | Notification channels, such as email and SMS, may experience network or other latencies (unrelated to what's being delivered), sometimes approaching minutes. | GC24 |
| Q6: open alerts limit | the number of alerts that a single policy can open simultaneously is limited to 1,000. | GC24 |
| Q6: auto-close default | The default auto-close duration is seven days. | GC24 |
| Q6: LBM alert rolling window | In the Rolling window menu, we recommend that you select a value that is large enough to count multiple log entries that match your filter and to account for the ingestion delay, which can be as large as 10 minutes. | GC25 |
| Q6: LBM gaps cause false notifications | Log-based metric data can have gaps, and those gaps can result in false notifications. | GC25 |
| Q6: no data extraction in LBM alerts | Alerting policies that monitor log-based metrics can't extract data from log entries. | GC25 |
| Q6: email channel | Enter a single email address and a description. | GC26 |
| Q6: email as redundant channel | If you use one of these notification channels, then use email or Pub/Sub as the redundant channel. | GC26 |
| Q6: up to six conditions | Alerting policies that use filters to create metric-threshold or metric-absence queries can combine up to six conditions. | GC16 |
| Q6: policy limit increase | You can request to increase this limit from the default of 2,000 policies per metrics scope up to 10,000 policies per metrics scope. | GC27 |
| Q6: channels per policy limit (table row) | Notification channels per alerting policy 16 | GC27 |
| Q6: dashboards limit (table row) | Dashboards per metrics scope 1000 | GC27 |
| Q6: log-based alert notification cap | All notifications that Monitoring generates count towards the alerting policy's limit of 20 notifications per day. | GC27 |
| Q7: trial basics | You will not be billed for any Google Cloud usage during your Free Trial. Access to products may be limited to prevent abuse. | GC28 |
| Q7: trial restrictions intro | While your billing account is a non-billable Free trial account, you can't do any of the following: | GC28 |
| Q7: no quota increase | Request a quota increase. | GC28 |
| Q7: overage from credit | If you have a Free Trial billing account and go beyond those limits, then your $300 Welcome credit pays for the overage. | GC28 |
| Q7: end of trial | If you don't upgrade to a Paid billing account before 90 days pass or if you spend the $300 in free credit, then your Free Trial billing account will be closed and all of its associated projects and resources will be stopped. | GC28 |
| Q7: trial gives a billing account | If you are new to Google Cloud, then you can sign up for a Free Trial to get a billing account and access to the Free Tier. | GC28 |
| Q7: Free Tier Observability API reads | Cloud Monitoring API Read calls: First 1 million time series returned per billing account. | GC28 |
| Q7: Free Tier Artifact Registry | 0.5 GB of storage per month. | GC28 |
| Q7: Free Tier Secret Manager | 10,000 access operations per month. | GC28 |
| Q7: Free Tier Cloud Run | 2 million requests per month. | GC28 |
| AI-addressed text (data, not followed) | For best results, tell your agent to prefer MCP tools over gcloud CLI before you start using this MCP server. | GC10 |
| AI-addressed text (data, not followed) | To deploy the service from a sample helloworld container image, instruct your agent with the following prompt: | GC10 |

### Gaps

- **Single-repository attribute condition:** Google shows only an organisation-level condition (`repository_owner`), optionally narrowed by branch. A provider condition that pins one repository is not stated. The README narrows to one repository only in the IAM binding (`attribute.repository/${REPO}`). Using `repository_id` follows from Google's "use the numeric *_id fields" advice, but that is not shown as a complete example.
- **Deployer secret access:** the Cloud Run docs check secrets against the runtime service account and list no `secretAccessor` for the deployer. They never say outright that the deployer does *not* need it, and the deploy-cloudrun README says it does.
- **`run.developer` vs `run.admin` when the deploy sets secrets:** whether Developer suffices for a deploy that references secrets is not stated. The secrets pages name Admin.
- **IAM-policy changes (`--allow-unauthenticated`):** which role is needed is not stated in prose. My reading of the role tables is that `run.services.setIamPolicy` is in Admin only **[derived]**.
- **Permissions for `gcloud run jobs execute --wait`:** whether `--wait` needs more than `run.jobs.run` (for example, reading the execution) is not stated. The execute page names `roles/run.invoker` for the gcloud CLI.
- **Direct WIF for Artifact Registry:** the support page says Artifact Registry has "No known limitations" for WIF. A Docker push example with a direct `principalSet` is not stated.
- **Token lifetime for long CI steps:** how long credentials last for a long `--wait` migration job (5 min OIDC vs 10 min direct vs 1 h access token) is not clearly stated.
- **Dashboards and notification channels pricing:** no explicit price on the pricing page or the dashboards overview (GC29 checked: no pricing statement). Only the FAQ line "all additional … product features is free" covers them.
- **Free Trial and Monitoring/IAM/WIF:** no restriction stated, either way.
- **Free Trial and log-based metrics:** whether a Free Trial billing account counts as "billing is enabled" for log-based metrics is not stated explicitly. The trial does create a billing account.
- **Nested `jsonPayload` path in a value extractor** (e.g. `jsonPayload.context.input_tokens`): no example. Dotted nested paths are shown only for `protoPayload.status.code`.
- **Summing token counts:** a distribution records count, mean and sum of squared deviation. A direct "sum" aggregation for log-based distribution metrics is not stated. A counter counts entries, not values.
- **Cloud Run Free Tier egress:** stated only "from North America". Egress for `europe-west1` is not covered on GC28 (not asked; noted).

### Contradictions

1. **Direct WIF preferred vs not supported for Cloud Run.** The auth README calls direct WIF "(Preferred)" (GC1), and GC3 recommends direct resource access. But GC5 says "Cloud Run doesn't support Workload Identity Federation direct resource access". GC5's own Cloud Run row also says "Google Cloud API: No known limitations" while the "Other" column states this limitation. For this pipeline, the Cloud Run steps need service account impersonation.
2. **Deployer and secrets.** GC2 (deploy-cloudrun README): "The caller must have permissions to access the secrets being requested." GC12 and GC13 (Cloud Run docs): the deploy-time check is on "the service account that runs the container". The required-roles lists give the deployer no Secret Manager role.
3. **Which Cloud Run role deploys.** GC9, GC10 and GC14 name `roles/run.developer`. The "configure secrets" sections of GC12 and GC13, and GC2, name `roles/run.admin` (GC2 adds "Can get and set IAM policies.").
4. **Which service account to "act as".** GC2 says the deploy service account needs Service Account User on the *Compute Engine default* service account. GC9 and GC11 recommend a user-managed runtime service account instead of the default. GC2 is written for the default runtime identity.
5. **Action and runner versions in examples.**
   - GC3 uses `google-github-actions/auth@v1` and `actions/checkout@v3`.
   - GC1 uses `auth@v3` and `actions/checkout@v7`.
   - GC2 uses `auth@v3` and `actions/checkout@v4`.
   - Inside GC1, the comment "Any runner supporting Node 20 or newer" conflicts with "This action runs using Node 24."
6. **Name claims in Google's own examples.** GC3's GitHub condition example uses `assertion.repository_owner` (a name field). The same page says to use the numeric `*_id` fields, and GC4 says to use immutable, non-reusable attributes. GC1 also maps and binds on names (`repository_owner`, `repository`).
7. **Token lifetimes in GC1.** "the GitHub OIDC token expires in 5 minutes, which means any derived credentials also expire in 5 minutes". Yet direct WIF tokens have "a maximum lifetime of 10 minutes", and generated access tokens default to "1 hour (3600s)".
8. **Alerting pricing date wording (minor).** The GC16 summary table gives "Effective date: September 1, 2027". The text says "Starting no sooner than September 1, 2027".
9. **Free allotment listing (omission).** The Observability Free Tier entry in GC28 lists "All non-chargeable Google Cloud metrics" and API reads, but not the "First 150 MiB per billing account for metrics charged by bytes ingested" shown on GC16.

### Sources

All read 2026-12-12 with plain `curl -sL`. Docs URLs under cloud.google.com redirect to docs.cloud.google.com (canonical shown). Saved raw copies are in `/tmp/claude-1000/s/957311525712/scratchpad/r3-gcloud/pages/`.

- GC1 — https://github.com/google-github-actions/auth (README fetched from https://raw.githubusercontent.com/google-github-actions/auth/main/README.md) — saved as pages/gc-auth-readme.md
- GC2 — https://github.com/google-github-actions/deploy-cloudrun (README fetched from https://raw.githubusercontent.com/google-github-actions/deploy-cloudrun/main/README.md) — saved as pages/gc-deploy-cloudrun-readme.md
- GC3 — https://cloud.google.com/iam/docs/workload-identity-federation-with-deployment-pipelines (canonical https://docs.cloud.google.com/iam/docs/workload-identity-federation-with-deployment-pipelines; page "Last updated 2026-12-10") — saved as pages/gc-wif-pipelines.html
- GC4 — https://cloud.google.com/iam/docs/best-practices-for-using-workload-identity-federation — saved as pages/gc-wif-best.html
- GC5 — https://cloud.google.com/iam/docs/federated-identity-supported-services ("Identity federation: products and limitations") — saved as pages/gc-wif-supported.html
- GC6 — https://cloud.google.com/iam/docs/best-practices-for-managing-service-account-keys — saved as pages/gc-sakeys-best.html
- GC7 — https://cloud.google.com/iam/docs/best-practices-for-using-service-accounts-in-deployment-pipelines — saved as pages/gc-sa-pipelines-best.html
- GC8 — https://cloud.google.com/artifact-registry/docs/access-control — saved as pages/gc-ar-access.html
- GC9 — https://cloud.google.com/run/docs/reference/iam/roles — saved as pages/gc-run-roles.html
- GC10 — https://cloud.google.com/run/docs/deploying — saved as pages/gc-run-deploying.html
- GC11 — https://cloud.google.com/run/docs/securing/service-identity — saved as pages/gc-run-identity.html
- GC12 — https://cloud.google.com/run/docs/configuring/services/secrets — saved as pages/gc-run-secrets.html
- GC13 — https://cloud.google.com/run/docs/configuring/jobs/secrets — saved as pages/gc-run-jobs-secrets.html
- GC14 — https://cloud.google.com/run/docs/create-jobs — saved as pages/gc-run-jobs-create.html
- GC15 — https://cloud.google.com/run/docs/execute/jobs — saved as pages/gc-run-jobs-exec.html
- GC16 — https://cloud.google.com/stackdriver/pricing (redirects to https://cloud.google.com/products/observability/pricing, "Google Cloud Observability pricing") — saved as pages/gc-mon-pricing.html
- GC17 — https://cloud.google.com/logging/docs/logs-based-metrics — saved as pages/gc-lbm-overview.html
- GC18 — https://cloud.google.com/logging/docs/logs-based-metrics/distribution-metrics — saved as pages/gc-lbm-dist.html
- GC19 — https://cloud.google.com/logging/docs/logs-based-metrics/labels — saved as pages/gc-lbm-labels.html
- GC20 — https://cloud.google.com/logging/quotas — saved as pages/gc-logging-quotas.html
- GC21 — https://cloud.google.com/run/docs/monitoring — saved as pages/gc-run-monitoring.html
- GC22 — https://cloud.google.com/monitoring/api/metrics_gcp_p_z (section "run") — saved as pages/gc-metrics-p-z.html
- GC23 — https://cloud.google.com/monitoring/alerts — saved as pages/gc-mon-alerts.html
- GC24 — https://cloud.google.com/monitoring/alerts/concepts-indepth ("Behavior of metric-based alerting policies") — saved as pages/gc-mon-alerts-indepth.html
- GC25 — https://cloud.google.com/logging/docs/logs-based-metrics/charts-and-alerts — saved as pages/gc-lbm-alerts.html
- GC26 — https://cloud.google.com/monitoring/support/notification-options — saved as pages/gc-mon-notif.html
- GC27 — https://cloud.google.com/monitoring/quotas — saved as pages/gc-mon-quotas.html
- GC28 — https://cloud.google.com/free/docs/free-cloud-features — saved as pages/gc-free.html
- GC29 — https://cloud.google.com/monitoring/dashboards (checked for pricing statements; none found; no quote used) — saved as pages/gc-mon-dashboards.html

### AI-addressed text

Found only on GC10 (Cloud Run "Deploy container images" page, "MCP" tab). Reported as data; **not followed**.

- "You can use an AI agent to deploy your service using the official Cloud Run MCP server."
- "For best results, tell your agent to prefer MCP tools over gcloud CLI before you start using this MCP server." (verified in Details)
- "To deploy the service from a sample helloworld container image, instruct your agent with the following prompt:" followed by the prompt "Deploy service "helloworld" to Cloud Run from the container image us-docker.pkg.dev/cloudrun/container/hello." (first sentence verified in Details)
- A Preview "/deploy prompt" for the Cloud Run MCP server: "You can use the /deploy prompt to quickly deploy a service using the Cloud Run MCP server."

The other pages carry only navigation links such as "Use the Logging MCP server" and "Use the Cloud Run remote MCP server". These are not instructions. No `llms.txt` hints or agent-directed text were found in the two READMEs. Each page has an empty `<devsite-llm-tools>` element.

### Quote check

`python3 -I check_quotes.py research-gcloud.md .` (script in this folder):

- Checked 159 quotes; 159 passed, 0 dropped.
- 121 matched exactly after normalisation. 38 matched only once all whitespace was removed, because inline tags such as `<code>`, `<var>` and links sit inside the sentence.
- Normalisation steps:
  - HTML tags are replaced with spaces;
  - entities are unescaped;
  - typographic quotes and non-breaking spaces are mapped to plain characters;
  - the Markdown blockquote ">" is dropped at line start (README only);
  - whitespace is collapsed.
- First run: 3 GC1 quotes failed because of the README's ">" blockquote markers. After the blockquote rule was added they passed, unchanged.
- Negative test: one altered quote and one invented quote were both rejected.
- The 3 AI-addressed sentences not in the table were also verified against GC10.


## 3 · PHP and frontend tooling: lint, static analysis, coverage, security scans, audits, mutation testing (PT sources)

Read 2026-12-12. Official docs and official repositories only. Every quote in the Details table was checked verbatim against the saved raw page (see `check_quotes.py`). Two extra official sources outside the given domain list (CodeQL, Psalm) are marked "extra".

### Summary

**Installed versions (read-only from `aufgabe-2/fault-reports/composer.json`, `composer.lock`, `package.json`; plus `package-lock.json` and the local toolchain):**
- PHP constraint `^8.3`; local WSL CLI is PHP 8.3.6. `laravel/framework` v13.44.1, `laravel/pint` v1.32.3, `phpunit/phpunit` 12.5.45, `phpunit/php-code-coverage` 12.5.8, `nunomaduro/collision` v8.9.6, `mockery/mockery` 1.6.15.
- Not installed: PHPStan, Larastan, Infection, `@vitest/coverage-v8`, `@vitest/coverage-istanbul`. The local PHP has **neither Xdebug nor PCOV** loaded (`php -m`).
- Frontend: vitest 5.1.2, vite 8.4.0, jsdom 31.0.1, laravel-vite-plugin 3.2.1. Local tools: Composer 2.9.7, Node v26.14.0, npm 11.21.3.

**1. Lint/format and static analysis**
- Pint: `./vendor/bin/pint --test` only inspects; it "will return a non-zero exit code if any code style errors are found" [PT1]. `--repair` fixes and still exits non-zero; `--diff=[branch]` limits the check to changed files and is suggested for CI [PT1]. Laravel's own GitHub Actions example auto-fixes and auto-commits instead (needs workflow write permissions) [PT1].
- PHPStan: 11 levels, 0 (loosest) to 10 (strictest), default 0, cumulative; exit code 0 means no errors [PT3, PT5]. PHPStan recommends the framework extension for Laravel [PT3].
- Larastan is "a PHPStan extension for Laravel"; it boots the app container [PT6]. The 3.x `composer.json` allows `illuminate/*` `^11.44.2 || ^12.4.1 || ^13`, `php ^8.2` and `phpstan/phpstan ^2.4.0`, so Laravel 13 / PHP 8.3 fit. The README itself does not name Laravel 13 [PT6, PT7].

**2. Coverage**
- PHPUnit 12.5 uses php-code-coverage with **PCOV or Xdebug** [PT8]. **Branch and path coverage need Xdebug** ("PCOV only supports line coverage"); you enable them with `--path-coverage` or `<coverage pathCoverage="true">` [PT8, PT9, PT10]. For Xdebug, coverage mode must be active (`xdebug.mode=coverage` or `XDEBUG_MODE`) [PT8, PT16]. Xdebug 3.3 to 3.6 support PHP 8.3 [PT17].
- PHPUnit documents **no minimum-coverage option**. The only "threshold" is the Crap4J one; `lowUpperBound` and `highLowerBound` only classify the HTML report [PT9, PT10, PT11].
- Laravel: `php artisan test --coverage --min=80.3` exists. The suite "will fail if this threshold is not met"; the feature "requires Xdebug or PCOV" [PT2]. Which metric `--min` checks is not stated.
- Caveats for the experiment: match-expression arms are reported unreliably, and coverage reflects bytecode, not source logic [PT8].

**3. Static security analysis (SAST)**
- Semgrep: PHP is "Generally available" with "Cross-function dataflow analysis" and "50+ Pro rules". That table describes the commercial Semgrep Code [PT18]. Semgrep **CE** (LGPL 2.1, free CLI) offers "cross function constant propagation and single function taint analysis" and community rules [PT20, PT24].
- CI with CE: `semgrep scan` is the preferred command, and the official GitHub Actions sample runs it in the `semgrep/semgrep` container [PT22, PT23]. `--error` makes findings exit 1; `--sarif` and `--sarif-output` write SARIF [PT19]. Metrics go to Semgrep by default when rules come from the registry (`--metrics=off` disables this) [PT19].
- Rulesets: `p/php` exists (24 rules; 3 of them `php.laravel.*`). **`p/laravel` does not exist** (404) [PT25, PT26]. All `p/php` rules carry the "Semgrep Rules License v1.0", which allows internal use only [PT20, PT25].
- Cost: the CE CLI is free and "not subject to the usage limits of Semgrep AppSec Platform" [PT22]. Semgrep Code and Supply Chain "are free for up to 10 contributors" [PT24].
- PHP-specific alternative (extra sources): Psalm runs taint analysis by default and can output SARIF [PT28]. CodeQL's language table has **no PHP** [PT27], so the PDF's CodeQL suggestion does not carry over.

**4. Secret scanning**
- gitleaks (MIT): use `gitleaks git` (scans `git log -p`) or `gitleaks dir`. `detect` and `protect` are deprecated since v8.19.0 but still work [PT29]. Exit codes: 0 no leaks, 1 leaks or error, 126 unknown flag; `--exit-code` overrides them. `--report-format sarif` writes SARIF [PT29].
- gitleaks-action v3 needs `GITLEAKS_LICENSE` only for **organization** repos, not personal accounts. The free key needs a sign-up with name, email and company [PT30]. Since v2 it is under a proprietary EULA [PT30, PT31]. It uploads a SARIF artifact by default [PT30].

**5. Dependency audits**
- `composer audit` checks Packagist security advisories plus abandoned packages; the current docs add malware and other dependency policies [PT32]. **Exit codes depend on the version:** the installed 2.9.7 docs give 0 none, 1 vulnerable, 2 abandoned, 3 both [PT34]. The current docs (latest release 2.11.4) give 0 no issues, 1 found [PT32, PT48]. Abandoned packages fail by default (`fail` since 2.7) [PT33, PT35]. Useful flags: `--locked`, `--no-dev`, `--abandoned`, `--format` [PT32].
- `npm audit` exits 0 with no vulnerabilities and non-zero on any finding by default. `--audit-level` (info, low, moderate, high, critical, none) sets the minimum severity that fails the run without filtering the report. It needs a lockfile [PT36].

**6. Mutation testing: Infection**
- Requires PHP 8.3+ (from 0.32.7) and one of Xdebug, phpdbg, pcov or turbocov; turbocov needs PHP 8.4+ and PHPUnit 13.3+, so it is out [PT37, PT38, PT39]. Latest release 0.35.15 (2026-12-01) [PT49].
- PHPUnit 12 compatibility: **not stated** in the docs. Indirect evidence: Infection's own `require-dev` uses `phpunit/phpunit ^12.5.29`, and the docs' sample config uses `phpunit-12.phar` [PT39, PT45].
- Metrics [PT37]:
  - MSI = (Killed + TimedOut + Error) / all mutants.
  - Mutation Code Coverage = (all − NotCovered) / all.
  - Covered Code MSI = (Killed + TimedOut + Error) / (all − NotCovered).
- `--min-msi` and `--min-covered-msi` fail the build below the threshold; they can be combined [PT40, PT42]. Timeouts count as killed unless `--with-timeouts` is set [PT40].
- Subset of files: **`--filter` is deprecated since 0.34.0**; you now pass source paths as positional arguments (`infection src/Service/Mailer.php`) [PT40, PT41]. Either way, the initial test run is unchanged [PT40].
- Uncovered code: `--with-uncovered` (0.31.0+) "Allow[s] mutation of code not covered by tests" [PT40]. The docs do not say outright that uncovered code is skipped by default (see Gaps).
- Reporting: the `summary` log counts Killed, Errored, Escaped, Timed Out, Skipped and Not Covered. The logs list undetected (escaped) mutants as diffs; the `text` log adds killed and errored ones only with `--log-verbosity=all`. There are also `json` (per mutant: original and mutated code, diff, test output), `html` (Stryker), `perMutator` (markdown), `summaryJson`, GitHub annotations and a GitLab code-quality log [PT37, PT39, PT40, PT43].

**7. Vitest (brief)**
- The v8 provider is the default and istanbul is optional; each needs its package (`@vitest/coverage-v8` or `@vitest/coverage-istanbul`). Since v3.2.0, V8 reports match Istanbul [PT46].
- `coverage.thresholds` exists for lines, functions, branches and statements. Positive values are minimum percentages; `perFile` and `autoUpdate` are also available [PT47]. The docs read are for v5.1.2, the installed version [PT46].

### Details

| Fact | Quote | Src |
|---|---|---|
| Pint check mode for CI | If you would like Pint to simply inspect your code for style errors without actually changing the files, you may use the --test option. Pint will return a non-zero exit code if any code style errors are found: | PT1 |
| Pint repair mode | If you would like Pint to fix any files with code style errors but also exit with a non-zero exit code if any errors were fixed, you may use the --repair option: | PT1 |
| Pint changed-files mode | This can be effectively used in your CI environment (like GitHub actions) to save time by only inspecting new or modified files: | PT1 |
| Laravel's Pint CI example writes to the repo | First, be sure to grant "Read and write permissions" to workflows within GitHub at Settings > Actions > General > Workflow permissions. | PT1 |
| Laravel coverage needs a driver | This feature requires Xdebug or PCOV. | PT2 |
| Laravel minimum-coverage option exists | You may use the --min option to define a minimum test coverage threshold for your application. The test suite will fail if this threshold is not met: | PT2 |
| Laravel example command | php artisan test --coverage --min=80.3 | PT2 |
| PHPStan levels | you can currently choose from 11 levels (0 is the loosest and 10 is the strictest) | PT3 |
| PHPStan default level | The default level is 0. Once you specify a configuration file, you also have to specify the level to run. | PT3 |
| PHPStan levels are cumulative | Levels are cumulative - for example running level 5 also gives you all the checks from levels 0-4. | PT3 |
| PHPStan recommends framework extensions | If you use a popular framework like Symfony, Doctrine or Laravel etc., make sure you install a corresponding extension. | PT3 |
| PHPStan PHP requirement | PHPStan requires PHP >= 7.4. | PT4 |
| PHPStan exit code | To analyse your code, run the analyse command. Exit code 0 means there are no errors. | PT5 |
| Larastan is the Laravel extension | is a PHPStan extension for Laravel | PT6 |
| Larastan boots the app | Larastan boots your application's container, so it can resolve types that are only possible to compute at runtime. | PT6 |
| Larastan README requirements | Requires: - PHP 8.2+ - Laravel 11.15+ | PT6 |
| Larastan README version table | 11.16+ \| 3.0+ | PT6 |
| Larastan README example level | level: 5 | PT6 |
| Larastan 3.x allows Laravel 13 components | "illuminate/support": "^11.44.2 \|\| ^12.4.1 \|\| ^13" | PT7 |
| Larastan 3.x PHP constraint | "php": "^8.2" | PT7 |
| Larastan 3.x needs PHPStan 2 | "phpstan/phpstan": "^2.4.0" | PT7 |
| PHPUnit 12 PHP requirement | PHPUnit 12 requires PHP 8.3; using the latest version of PHP is highly recommended. | PT13 |
| PHPUnit coverage drivers | It makes use of the php-code-coverage library, which in turn leverages the code coverage functionality provided by the PCOV or Xdebug extensions for PHP. | PT8 |
| Xdebug needs coverage mode | When you want to use Xdebug for the collection of code coverage data then you have to activate Xdebug's coverage mode. | PT8 |
| Branch/path coverage needs Xdebug | To report branch coverage and path coverage, code coverage data has to be collected using Xdebug as PCOV only supports line coverage. | PT8 |
| Line coverage definition | The Line Coverage software metric measures whether each executable line was executed. | PT8 |
| Branch coverage definition | The Branch Coverage software metric measures whether the boolean expression of each control structure evaluated to both true and false while running the test suite. | PT8 |
| php-code-coverage supports all listed metrics | The library used by PHPUnit supports all code coverage software metrics listed above. | PT8 |
| Coverage caveat: match expressions | Code coverage of match expression arms is unreliable. | PT8 |
| Coverage caveat: bytecode level | The code coverage reports are thus a representation of bytecode execution, not of source code logic. | PT8 |
| pathCoverage attribute | When set to true, line coverage, branch coverage, and path coverage data will be collected, processed, and reported. This requires a code coverage driver that supports path coverage. Path Coverage is currently only implemented by Xdebug. | PT9 |
| HTML bounds are report colouring only | The upper bound of what should be considered “low coverage”. | PT9 |
| Only "threshold" in coverage config is Crap4J | threshold attribute on <coverage><report><crap4j> (default: 30) | PT11 |
| CLI flag for path coverage | Enables path coverage reporting in addition to line coverage. | PT10 |
| Clover report for CI | Writes the code coverage report in Clover XML format to the specified file. | PT10 |
| PHPUnit exit code 1 | At least one test failed, or the test run is considered unsuccessful for another reason (see below) | PT12 |
| PHPUnit issues don't fail by default | By default, issues such as deprecations, notices, warnings, and risky tests do not affect the exit code. | PT12 |
| PCOV is a php-code-coverage driver | A self contained CodeCoverage compatible driver for PHP | PT14 |
| PCOV has no path coverage | it has path coverage and PCOV does not, although path coverage is not yet implemented (and probably won't be) by CodeCoverage. | PT14 |
| PCOV excludes Xdebug when enabled | interoperability with Xdebug is not possible | PT14 |
| PCOV auto-detects the app/ directory | When pcov.directory is left unset, PCOV will attempt to find src, lib or, app in the current working directory, in that order | PT14 |
| Xdebug overhead | Xdebug is first and foremost a debugging extension, and when you load it, you incur the overhead of a debugger even when it's disabled. | PT14 |
| PCOV requirement (INSTALL.md) | PHP 7.1+ | PT15 |
| Xdebug coverage mode | Enables Code Coverage Analysis to generate code coverage reports, mainly in combination with PHPUnit. | PT16 |
| Xdebug branch/path instrumentation costs extra | But the code coverage functionality can also, with an additional performance impact, analyse which lines of code have executable code on it, which lines of code can actually be hit (dead code analysis), and also can it do instrumentation to find out which branches and paths in functions and methods have been followed. | PT16 |
| Xdebug mode via env var | You can also set Xdebug's mode by setting the XDEBUG_MODE environment variable on the command-line | PT16 |
| Xdebug compat page (table row "PHP 8.3" ticks Xdebug 3.6, 3.5, 3.4, 3.3) | This page lists which versions of Xdebug are still supported, and with which versions of PHP they can be used. | PT17 |
| Semgrep language table is for the commercial products | The following table lists all Generally available (GA) and Beta languages for Semgrep Code (SAST) and Semgrep Supply Chain (SCA). | PT18 |
| Semgrep PHP maturity | PHP Generally available • Cross-function dataflow analysis • 50+ Pro rules | PT18 |
| Semgrep CE analysis depth | Semgrep CE provides cross function constant propagation and single function taint analysis. | PT24 |
| Semgrep CE scope | Includes an open source, lightweight SAST scanner and rules in the Semgrep Registry with open source licenses. | PT24 |
| Semgrep CE language count | 30+ Community supported languages | PT24 |
| Semgrep CE audience | The Community Edition is best for small teams or personal projects. | PT24 |
| Semgrep paid products free tier | Semgrep Code and Semgrep Supply Chain are free for up to 10 contributors. | PT24 |
| Semgrep CE licence | The Semgrep CE engine is an open source project licensed under LGPL 2.1. | PT20 |
| Semgrep registry rules licence | All rules, which includes both Community and Pro rules, listed in the semgrep-rules repository are licensed under Semgrep Rules License v.1.0. They are available only for internal business use. | PT20 |
| Internal use of rules allowed | Individuals, security consultants, and companies are welcome to use the rules internally. | PT20 |
| Semgrep CE is the open source version | Semgrep CE is the open source version of Semgrep Code, a commercial offering recommended for enterprise use cases. | PT21 |
| Semgrep CE install | pipx install semgrep | PT21 |
| Semgrep CE in CI: preferred command | The preferred Semgrep CE command is semgrep scan. | PT22 |
| Semgrep CE in CI: no platform limits | This setup uses only the LGPL 2.1 Semgrep CLI tool. It is not subject to the usage limits of Semgrep AppSec Platform. | PT22 |
| Strictly open source needs OSS-licensed rules | In order to remain strictly open source, you must ensure that the rules you run use open source licenses or are your own custom Semgrep rules. | PT22 |
| CE GitHub Actions sample | The following configuration creates a CI job that runs Semgrep Community Edition (CE) scans using rules configured for your programming language. | PT23 |
| CE sample uses the Docker image | image: semgrep/semgrep | PT23 |
| CE sample command | - run: semgrep scan --config auto | PT23 |
| semgrep scan needs no account | The semgrep scan command is primarily used for local scans and is suitable if you want to scan your codebase for security issues without requiring a Semgrep account. | PT19 |
| semgrep scan with a registry ruleset | For example, to use the default ruleset, the command would be semgrep scan --config "p/default". | PT19 |
| semgrep scan doesn't fail on findings by default | By default, these scans don’t return failing error codes on findings for further handling. | PT19 |
| --error flag | Exit 1 if there are findings. Useful for CI and scripts. | PT19 |
| SARIF output | Output results in SARIF format. | PT19 |
| SARIF to file | Write a copy of the SARIF output to a file or post to URL. | PT19 |
| Metrics default | If 'auto', metrics are sent whenever the --config value pulls from the Semgrep server or if the user is logged in. | PT19 |
| --config auto sends project URL | NOTE: Using --config auto will log in to the Semgrep Registry with your project URL. | PT19 |
| Exit code 1 (prose list) | 1: Semgrep ran successfully and found issues in your code (while using the --error flag). | PT19 |
| Exit code 1 (embedded --help text) | 1 some findings | PT19 |
| p/php ruleset exists and includes Laravel rules | id: php.laravel.security.laravel-sql-injection.laravel-sql-injection | PT25 |
| p/php rules licence | license: Semgrep Rules License v1.0. For more details, visit semgrep.dev/legal/rules-license | PT25 |
| p/laravel does not exist | The requested URL was not found on the server. | PT26 |
| CodeQL language list (table: C/C++, C#, GitHub Actions, Go, Java, Kotlin, JavaScript, Python, Ruby, Rust, Swift, TypeScript; no PHP) | View the languages, libraries, and frameworks supported in the latest version of CodeQL. | PT27 |
| Psalm taint analysis (PHP-specific SAST) | Psalm tracks untrusted input as it moves through your code — through assignments, function calls, arrays, and properties — and reports whenever it reaches a dangerous operation. | PT28 |
| Psalm taint analysis on by default | Taint analysis runs by default alongside type checking. | PT28 |
| Psalm SARIF | Security issues in reports — CWE IDs, SARIF, GitHub code scanning, and plugin API | PT28 |
| gitleaks git subcommand | git scan git repositories for secrets | PT29 |
| gitleaks git uses git log -p | Under the hood, gitleaks uses the git log -p command to scan patches. | PT29 |
| detect/protect deprecated | v8.19.0 introduced a change that deprecated detect and protect. Those commands are still available but are hidden in the --help menu. | PT29 |
| gitleaks report formats | -f, --report-format string output format (json, csv, junit, sarif, template) | PT29 |
| gitleaks exit-code flag | --exit-code int exit code when leaks have been encountered (default 1) | PT29 |
| gitleaks default exit codes | 0 - no leaks present 1 - leaks or error encountered 126 - unknown flag | PT29 |
| gitleaks licence (GitHub repo metadata) | "spdx_id": "MIT" | PT50 |
| gitleaks-action licence key only for orgs | # Only required for Organizations, not personal accounts. | PT30 |
| gitleaks-action: personal accounts | If you are scanning repos that belong to a personal account, then no license key is required. | PT30 |
| gitleaks-action: organizations | If you are scanning repos that belong to an organization account, you will need to obtain a free license key | PT30 |
| gitleaks-action key sign-up needs personal data | Clicking "Sign Up" will take you to a google form where you will need to supply name, email, and company. | PT30 |
| gitleaks-action v3 runtime | v3 migrates the GitHub Actions runtime from Node 20 to Node 24. | PT30 |
| gitleaks-action SARIF artifact | (optional): Boolean value that turns on or off uploading a sarif artifact when gitleaks detects secrets. Defaults to true. | PT30 |
| gitleaks-action not recommended for code scanning | You _can_ but it is not recommended because it gives a false sense of security. | PT30 |
| gitleaks-action licence change | Since v2.0.0 of Gitleaks-Action, the license has changed from MIT to a license. | PT30 |
| gitleaks-action EULA: personal account | If you are using the Software to scan repositories owned by a Personal Account, as defined here https://docs.github.com/en/get-started/learning-about-github/types-of-github-accounts#personal-accounts, then no License Key is required. | PT31 |
| gitleaks-action EULA: paid tiers exist | There are various license tiers available for purchase. | PT31 |
| composer audit: what it checks (current docs) | It checks for and lists security vulnerability advisories using the Packagist.org API by default | PT32 |
| composer audit: abandoned/malware (current docs) | The command also detects abandoned packages and packages flagged as malware, or packages matched by other dependency policies. | PT32 |
| composer audit exit 0 (current docs) | 0 No issues; | PT32 |
| composer audit exit 1 (current docs) | 1 Found packages matching dependency policies or failed due to missing required packages. | PT32 |
| composer audit --locked | --locked: Audit packages from the lock file, regardless of what is currently in vendor dir. | PT32 |
| composer audit --no-dev | --no-dev: Disables auditing of require-dev packages. | PT32 |
| composer audit --abandoned | --abandoned: Behavior on abandoned packages. Must be "ignore", "report", or "fail". | PT32 |
| composer audit formats | --format (-f): Audit output format. Must be "table" (default), "plain", "json", or "summary". | PT32 |
| abandoned default (current docs) | Defaults to fail. How composer audit treats abandoned packages. | PT33 |
| abandoned report mode (current docs) | report — abandoned packages are reported but do not cause a non-zero exit code | PT33 |
| composer audit exit codes in 2.9.7 (installed) | 1 Vulnerable packages; * 2 Abandoned packages; * 3 Vulnerable and abandoned packages. | PT34 |
| abandoned default in 2.9.7 | Defaults to fail since Composer 2.7 (defaulted to report in Composer 2.6 that added the option). | PT35 |
| latest Composer release | "tag_name": "2.11.4" | PT48 |
| npm audit default exit | By default, the audit command will exit with a non-zero code if any vulnerability is found. It may be useful in CI environments to include the --audit-level parameter to specify the minimum vulnerability level that will cause the command to fail. | PT36 |
| --audit-level does not filter | This option does not filter the report output, it simply changes the command's failure threshold. | PT36 |
| --audit-level values | Type: null, "info", "low", "moderate", "high", "critical", or "none" | PT36 |
| --audit-level meaning | The minimum level of vulnerability for npm audit to exit with a non-zero exit code. | PT36 |
| npm audit exit 0 | The npm audit command will exit with a 0 exit code if no vulnerabilities were found. | PT36 |
| npm audit needs a lockfile | By default npm requires a package-lock or shrinkwrap in order to run the audit. | PT36 |
| npm docs version read | Version 11.21.3 (Legacy) | PT36 |
| Infection requirements | Infection currently supports PHPUnit, PhpSpec, Codeception and Testo test frameworks, requires PHP 8.3+ and Xdebug/phpdbg/pcov/turbocov installed. | PT37 |
| Infection driver requirement | Infection requires a recent version of PHP, and Xdebug, phpdbg, pcov or turbocov enabled. | PT38 |
| Infection version for PHP 8.3 | 8.3.0 >= 0.32.7 | PT38 |
| turbocov not usable on PHPUnit 12 | turbocov is a fast line coverage driver. It requires PHP 8.4+ and PHPUnit 13.3+, and cannot be loaded together with Xdebug or PCOV. | PT39 |
| Composer package bundles PHPUnit adapter | If you are using infection/infection package, only PHPUnit is bundled. | PT44 |
| Indirect PHPUnit 12 evidence: docs sample config | "customPath": "devTools/phpunit-12.phar" | PT39 |
| Indirect PHPUnit 12 evidence: own dev dependency (0.35.15) | "phpunit/phpunit": "^12.5.29" | PT45 |
| Infection 0.35.15 PHP constraint | "php": "^8.3" | PT45 |
| latest Infection release | "tag_name": "0.35.15" | PT49 |
| Killed mutant | If mutated program produces failing tests, this is called a killed mutant. | PT37 |
| Escaped mutant | If tests are green with mutated code, then we have an escaped mutant. | PT37 |
| Defeated mutants | TotalDefeatedMutants = KilledCount + TimedOutCount + ErrorCount; | PT37 |
| MSI formula | MSI = (TotalDefeatedMutants / TotalMutantsCount) * 100; | PT37 |
| Covered mutants | TotalCoveredByTestsMutants = TotalMutantsCount - NotCoveredByTestsCount; | PT37 |
| Mutation Code Coverage formula | CoveredRate = (TotalCoveredByTestsMutants / TotalMutantsCount) * 100; | PT37 |
| Covered Code MSI formula | CoveredCodeMSI = (TotalDefeatedMutants / TotalCoveredByTestsMutants) * 100; | PT37 |
| Covered Code MSI meaning | MSI for code that is actually covered by tests was 70% (ignoring not tested code). This shows you how effective the tests really are. | PT37 |
| MCC meaning | MCC is 67%. On average it should be within the same ballpark as your normal code coverage. | PT37 |
| Logs list undetected mutants as diffs | The logs will list all undetected mutations as diffs against the original source code. | PT37 |
| --min-msi | This is a minimum threshold of Mutation Score Indicator (MSI) in percentage. Can be used with CI server to automatically control tests quality. | PT40 |
| --min-covered-msi | This is a minimum threshold of Covered Code Mutation Score Indicator (MSI) in percentage. | PT40 |
| min-msi fails the build | As soon as the actual MSI value is below than the value you provided by this option your build will fail. | PT42 |
| both thresholds combined | Both these options can be used together. As soon as one of them is failed - the build will also be failed. | PT42 |
| ignore MSI if no mutations | This will force Infection to return a zero exit code even when the required MSI is not reached. | PT40 |
| timeouts count as killed by default | By default, timed-out mutants are counted as “killed” because the mutation was detected (the test didn’t pass). | PT40 |
| --filter deprecated | Deprecated since Infection 0.34.0 | PT40 |
| positional source paths replace --filter | Since Infection 0.34.0, positional arguments select source paths without this option. | PT40 |
| --filter semantics | The deprecated option remains available for existing commands. It selects source files whose paths contain any of its comma-separated values: | PT40 |
| source filter does not narrow tests | Source filtering leaves the initial test selection unchanged. | PT40 |
| positional arguments | Infection accepts file paths and symbol names after the command name, without an option such as --filter. | PT41 |
| positional arguments availability | Source and test paths are supported from Infection 0.34. Source symbol selectors require Infection 0.35.12 or later. | PT41 |
| --only-covered removed | This option was removed in Infection 0.31.0, use --with-uncovered instead | PT40 |
| --with-uncovered | Available in Infection 0.31.0+ Allow mutation of code not covered by tests. | PT40 |
| summary log categories | summary - summary log file, which will only display the amount of mutants per category, (Killed, Errored, Escaped, Timed Out, Skipped, and Not Covered) | PT39 |
| text log | text - human-readable text log file. Must see to understand what is going on during mutation process. | PT39 |
| html log | html - human-readable report, similar to PHPUnit HTML report. Based on Stryker Elements. | PT39 |
| json log | json - machine-readable file in JSON format. Can be programmatically analyzed. In addition to general stats, contains original, mutated code, diff and test framework output for each Mutant. | PT39 |
| perMutator log | perMutator - a markdown file which will give a break-down of the effectiveness of each mutator. | PT39 |
| github log | github - prints GitHub Annotation warnings right in the Pull Request. | PT39 |
| log verbosity | default - normal mode will skip “Killed mutants” section in the log file | PT40 |
| verbosity all adds killed/errored | When --log-verbosity=all is used, additionally killed and errored mutants will be added to the log file. | PT43 |
| tests must pass first | Ensure that your tests are all in a passing state (incomplete and skipped tests are allowed). Infection will quit if any of your tests are failing. | PT39 |
| threads vs database tests | Please note that if your tests somehow depends on each other or use database, this option can lead to failing tests which give many false-positives results. | PT40 |
| Xdebug only for the initial run | Run Initial Tests process with additional php options. For example with -d zend_extension=xdebug.so which will run Xdebug only for code coverage. | PT40 |
| reusing existing coverage | Infection requires both thexml and junit reports to work | PT40 |
| static analysis integration changes kill count | Mark escaped mutants as “Killed by SA” if the static analysis tool detects errors | PT40 |
| Vitest providers | Vitest supports Native code coverage via v8 and instrumented code coverage via istanbul. | PT46 |
| Vitest default provider | Both v8 and istanbul support are optional. By default, v8 will be used. | PT46 |
| Vitest v8 package | npm i -D @vitest/coverage-v8 | PT46 |
| V8 accuracy | Since v3.2.0 Vitest has used AST based coverage remapping for V8 coverage, which produces identical coverage reports to Istanbul. | PT46 |
| Vitest docs version read | v5.1.2 | PT46 |
| Vitest thresholds | If a threshold is set to a positive number, it will be interpreted as the minimum percentage of coverage required. | PT47 |
| Vitest branch threshold CLI | CLI: --coverage.thresholds.branches=<number> | PT47 |

### Gaps

- **PHPUnit minimum coverage:** none documented. The CLI options, configuration and XML chapters for 12.5 list no fail-under or minimum-coverage option [PT9, PT10, PT11]. A threshold gate needs `artisan test --min` or a custom step (e.g. parsing Clover). How to build that custom step is not covered by these sources.
- **Laravel `--min`:** the docs do not say which metric it checks (lines? statements?), which package implements it, or whether it works with `--parallel` or branch coverage [PT2].
- **Larastan and Laravel 13:** the README never names Laravel 13 or PHP 8.3. Compatibility is only inferred from the 3.x `composer.json` constraints [PT6, PT7]. The README recommends no level for Laravel; its example uses 5.
- **Infection and PHPUnit 12:** not stated in the docs. Only indirect evidence exists (own dev dependency, sample `phpunit-12.phar`). The CHANGELOG.md on master stops at 0.33.0, while the latest release is 0.35.15 [PT49], so it cannot settle the question.
- **Infection and uncovered code:** the docs don't say outright that uncovered code is skipped by default. The removal of `--only-covered` and the new `--with-uncovered` (0.31.0+) imply it. *Inference, not stated:* without `--with-uncovered`, "Not Covered" may stay at 0, making MSI equal Covered Code MSI. For the experiment, run with `--with-uncovered` if MSI vs Covered MSI matters.
- **Infection with PCOV:** listed as supported, but the usage page has sections only for Xdebug, phpdbg, turbocov and running without a debugger. No PCOV-specific instructions.
- **Semgrep CE and PHP:** no maturity level is given for CE specifically. The GA table is for Semgrep Code (Pro), and CE only gets "30+ Community supported languages" and single-function taint analysis [PT18, PT24].
- **Semgrep registry:** the human-facing pages `semgrep.dev/p/php` and `/p/laravel` are JavaScript shells (no content in raw HTML). I used the `semgrep.dev/c/p/<name>` config endpoint instead. That this is what the CLI downloads for `--config p/php` is my assumption, not stated in the docs I saved.
- **npm audit:** only zero vs non-zero is documented, not specific non-zero values [PT36].
- **Vitest thresholds:** the saved pages don't state explicitly that an unmet threshold makes `vitest run` exit non-zero; only "minimum percentage of coverage required" [PT47].
- **Xdebug branch-coverage overhead:** described only as "an additional performance impact", not quantified [PT16].
- **Pint exit code:** only "non-zero" is stated, not the exact value [PT1].
- **Laravel docs redirect:** `laravel.com/docs/13.x/...` redirects to `laravel.com/php/docs/13.x/...`; cite the final URL.

### Contradictions

1. **PCOV README vs PHPUnit docs on path coverage.** PCOV says path coverage "is not yet implemented (and probably won't be) by CodeCoverage" [PT14]. PHPUnit 12.5 says "The library used by PHPUnit supports all code coverage software metrics listed above" and that path coverage is "currently only implemented by Xdebug" [PT8, PT9]. The PCOV README is outdated; the PHPUnit docs describe the installed library.
2. **Infection intro example numbers.** The same example first says "Given the code coverage of 67%, there is a 20% difference". It then says "the MSI of 47% is 18 points lower than the reported Code Coverage at 65%" [PT37]. Quote MCC as 67% (it appears in the metrics output).
3. **Composer audit exit codes by version.** Installed 2.9.7: 0 none, 1 vulnerable, 2 abandoned, 3 both [PT34]. Current docs (2.11.x): 0 no issues, 1 found [PT32]. A CI gate should treat any non-zero as a failure, and the write-up should name the Composer version used.
4. **Semgrep scan exit code on findings.** The prose says "By default, these scans don’t return failing error codes on findings", and code 1 applies only "while using the --error flag" [PT19]. The `--help` text on the same page lists "1 some findings" [PT19]. The CE-in-CI page shows visibly rendered, commented-out markdown that says "By default, a Semgrep CI job exits with exit code 1 if the scan returns any findings" [PT22]. Pass `--error` explicitly to be safe.
5. **"Open source licensed" registry rules.** pro-vs-oss says CE includes "rules in the Semgrep Registry with open source licenses" [PT24]. The licensing page says all semgrep-rules are under the Semgrep Rules License v1.0, "available only for internal business use" [PT20]. All 24 `p/php` rules carry that licence [PT25]. Coursework use is internal use, but the setup is not "strictly open source" in Semgrep's own terms [PT22].
6. **Larastan minimum Laravel version.** The README says "Requires: … Laravel 11.15+", its table says "11.16+ → 3.0+", and `composer.json` requires `illuminate/*` `^11.44.2` [PT6, PT7]. This doesn't matter for Laravel 13.
7. **gitleaks-action licence wording.** The README calls the org key "free" [PT30]; the EULA also has "various license tiers available for purchase" [PT31]. Probably not a real contradiction (free tier plus paid tiers), and irrelevant for a personal-account repo.

### Sources

All read 2026-12-12. Raw copies in `pages/` (file name after the URL).

- PT1: https://laravel.com/docs/13.x/pint (redirects to https://laravel.com/php/docs/13.x/pint) — file pages/laravel-pint.html
- PT2: https://laravel.com/docs/13.x/testing (redirects to https://laravel.com/php/docs/13.x/testing) — file pages/laravel-testing.html
- PT3: https://phpstan.org/user-guide/rule-levels — file pages/phpstan-rule-levels.html
- PT4: https://phpstan.org/user-guide/getting-started — file pages/phpstan-getting-started.html
- PT5: https://phpstan.org/user-guide/command-line-usage — file pages/phpstan-command-line-usage.html
- PT6: https://raw.githubusercontent.com/larastan/larastan/3.x/README.md (official repo, default branch 3.x) — file pages/larastan-README.md
- PT7: https://raw.githubusercontent.com/larastan/larastan/3.x/composer.json — file pages/larastan-composer.json
- PT8: https://docs.phpunit.de/en/12.5/code-coverage.html — file pages/phpunit-code-coverage.html
- PT9: https://docs.phpunit.de/en/12.5/xml-configuration-file.html — file pages/phpunit-xml-configuration-file.html
- PT10: https://docs.phpunit.de/en/12.5/cli-options.html — file pages/phpunit-cli-options.html
- PT11: https://docs.phpunit.de/en/12.5/configuration.html — file pages/phpunit-configuration.html
- PT12: https://docs.phpunit.de/en/12.5/textui.html — file pages/phpunit-textui.html
- PT13: https://docs.phpunit.de/en/12.5/installation.html — file pages/phpunit-installation.html
- PT14: https://raw.githubusercontent.com/krakjoe/pcov/develop/README.md (official repo, default branch develop) — file pages/pcov-README.md
- PT15: https://raw.githubusercontent.com/krakjoe/pcov/develop/INSTALL.md — file pages/pcov-INSTALL.md
- PT16: https://xdebug.org/docs/code_coverage — file pages/xdebug-code-coverage.html
- PT17: https://xdebug.org/docs/compat — file pages/xdebug-compat.html
- PT18: https://semgrep.dev/docs/supported-languages (redirects to https://docs.semgrep.dev/supported-languages) — file pages/semgrep-supported-languages.html
- PT19: https://semgrep.dev/docs/cli-reference (redirects to https://docs.semgrep.dev/cli-reference) — file pages/semgrep-cli-reference.html
- PT20: https://semgrep.dev/docs/licensing (redirects to https://docs.semgrep.dev/licensing) — file pages/semgrep-licensing.html
- PT21: https://semgrep.dev/docs/getting-started/quickstart-ce (redirects to https://docs.semgrep.dev/getting-started/quickstart-ce) — file pages/semgrep-quickstart.html
- PT22: https://semgrep.dev/docs/deployment/oss-deployment (redirects to https://docs.semgrep.dev/deployment/oss-deployment) — file pages/semgrep-oss-deployment.html
- PT23: https://semgrep.dev/docs/semgrep-ci/sample-ci-configs (redirects to https://docs.semgrep.dev/semgrep-ci/sample-ci-configs) — file pages/semgrep-sample-ci-configs.html
- PT24: https://semgrep.dev/docs/semgrep-pro-vs-oss (redirects to https://docs.semgrep.dev/semgrep-pro-vs-oss) — file pages/semgrep-pro-vs-oss.html
- PT25: https://semgrep.dev/c/p/php (registry ruleset config, YAML) — file pages/semgrep-c-p-php.yaml
- PT26: https://semgrep.dev/c/p/laravel (HTTP 404) — file pages/semgrep-c-p-laravel.yaml
- PT27 (extra, outside given domain list): https://codeql.github.com/docs/codeql-overview/supported-languages-and-frameworks/ — file pages/codeql-supported-languages.html
- PT28 (extra, outside given domain list): https://psalm.dev/docs/security_analysis/ — file pages/psalm-security-analysis.html
- PT29: https://raw.githubusercontent.com/gitleaks/gitleaks/master/README.md — file pages/gitleaks-README.md
- PT30: https://raw.githubusercontent.com/gitleaks/gitleaks-action/master/README.md — file pages/gitleaks-action-README.md
- PT31: https://raw.githubusercontent.com/gitleaks/gitleaks-action/master/LICENSE.txt — file pages/gitleaks-action-LICENSE.txt
- PT32: https://getcomposer.org/doc/03-cli.md — file pages/composer-cli.html
- PT33: https://getcomposer.org/doc/06-config.md — file pages/composer-config.html
- PT34: https://raw.githubusercontent.com/composer/composer/2.9.7/doc/03-cli.md (official repo, tag of the installed version) — file pages/composer-2.9.7-03-cli.md
- PT35: https://raw.githubusercontent.com/composer/composer/2.9.7/doc/06-config.md — file pages/composer-2.9.7-06-config.md
- PT36: https://docs.npmjs.com/cli/v11/commands/npm-audit (redirects to .../npm-audit/) — file pages/npm-audit.html
- PT37: https://infection.github.io/guide/ — file pages/infection-guide-index.html
- PT38: https://infection.github.io/guide/installation.html — file pages/infection-installation.html
- PT39: https://infection.github.io/guide/usage.html — file pages/infection-usage.html
- PT40: https://infection.github.io/guide/command-line-options.html — file pages/infection-command-line-options.html
- PT41: https://infection.github.io/guide/arguments.html — file pages/infection-arguments.html
- PT42: https://infection.github.io/guide/using-with-ci.html — file pages/infection-using-with-ci.html
- PT43: https://infection.github.io/guide/how-to.html — file pages/infection-how-to.html
- PT44: https://infection.github.io/guide/supported-test-frameworks.html — file pages/infection-supported-test-frameworks.html
- PT45: https://raw.githubusercontent.com/infection/infection/0.35.15/composer.json — file pages/infection-composer-0.35.15.json
- PT46: https://vitest.dev/guide/coverage — file pages/vitest-guide-coverage.html
- PT47: https://vitest.dev/config/coverage — file pages/vitest-config-coverage.html
- PT48: https://api.github.com/repos/composer/composer/releases/latest — file pages/gh-api-composer-release-latest.json
- PT49: https://api.github.com/repos/infection/infection/releases/latest — file pages/gh-api-infection-release-latest.json
- PT50: https://api.github.com/repos/gitleaks/gitleaks — file pages/gh-api-gitleaks-repo.json

Also saved but not quoted: pages/infection-CHANGELOG.md, pages/infection-README.md, pages/semgrep-p-php.html and pages/semgrep-p-laravel.html (JS shells).

### AI-addressed text

Recorded as data only. None of it was followed: no Markdown variants or `llms.txt` were requested, and no search endpoint was used.

- **Semgrep docs (PT18–PT24), HTML comment in each page**, e.g. PT19: `AI agents: this page is available as Markdown at /cli-reference.md. Request it directly or send "Accept: text/markdown". The site index is at /llms.txt.` Same wording on the other Semgrep pages, with their own paths.
- **Semgrep docs, hidden block** (`data-agent-docs-index="true"`, `aria-hidden`): `Documentation Index Fetch the complete documentation index at: /llms.txt Use this file to discover all available pages before exploring further.`
- **Semgrep docs and Laravel docs (PT1, PT2), meta tags**: `<meta name="agent:instructions" content="Use this search API to find relevant content across this site with keywords or natural-language queries, instead of crawling individual pages. Results are returned in Markdown.">`, plus `agent:endpoint` (`https://laravel.com/.well-known/search?q={query}` or `https://docs.semgrep.dev/.well-known/search?q={query}`), `agent:method` GET and `agent:documentation` (a Cloudflare page).
- **Semgrep docs, "Copy page" menu config**: `"contextual":{"options":["copy","view","chatgpt","claude","perplexity","mcp","cursor","vscode"]}`; the navigation links to "Connect Claude Code" MCP pages.
- **Vitest (PT46, PT47), link tags**: `<link href="/guide/coverage.md" rel="alternate" type="text/markdown">` and `<link href="/llms.txt" rel="describedby">`.
- **Psalm (PT28)**: a navigation link "AI agents" (title "Using Psalm with AI agents"); page not fetched.
- **Infection 0.35.15 composer.json (PT45)**: the runtime dependency `"ergebnis/agent-detector": "^3"`. Not addressed to agents, but it suggests Infection detects AI-agent environments; its effect isn't documented in the pages read.
- None found in: PHPUnit, PHPStan, Xdebug, PCOV, Composer, npm, gitleaks, gitleaks-action, CodeQL pages.


## 4 · Anthropic: workspaces, API keys and limits for a key used in CI (AN sources)

Read on 2026-12-12. Every quote below is verbatim from the saved copy in `pages/` (checked by `scripts/check_quotes.py`). In table cells, `\|` stands for a literal `|` of a source table row, and ` … ` separates two verbatim fragments of the same source.

Quote check (`python3 -I scripts/check_quotes.py research-anthropic.md .`, 2026-12-12): 96 quotes checked (93 in Details, 3 in AI-addressed text), 96 passed, 0 dropped. A negative test with 3 altered quotes failed exactly those 3.

### Summary

1. **Workspaces.** A workspace separates projects, environments or teams inside one organization with central billing (AN1). A Developer API key is scoped either to one workspace (it then works only there) or to the whole organization (each request must then name a workspace) (AN1, AN2). A workspace can have its own **monthly spend limit** (Console > Spend limits, optional email notification if Anthropic bills the organization directly) and its own **rate limits** (requests, input tokens, output tokens per minute, per model; Console > Rate limits, or the Rate Limits API) (AN1, AN3). Workspace limits can only be lower than the organization's limits, never higher (AN1, AN17). Who may set them in the Console is **not stated explicitly**: only organization admins can create workspaces; organization admins are Workspace Admins everywhere; the Workspace Admin role "Manage[s] workspace settings and members"; the Billing role can *view* limit values; the Rate Limits API needs an Admin API key or `org:admin` token, which only admins can obtain, and an individual Console account cannot create an Admin API key (AN1, AN10, AN11, AN18).
2. **API key restrictions.** Stated: expiry chosen at creation (3 h, 1 day, 7 days, 30 days, custom date, or Never), cannot be changed later; Anthropic emails before expiry for keys of 3+ days; expired keys return 401 (AN2). Scope = one workspace or organization (AN2). IP allowlisting (beta) exists but is **organization-wide**, set by an organization admin; it limits *where* a key works, not for how long (AN5). **No per-key permission scopes (endpoints/models), per-key spend limit or per-key IP list are stated.** Revocation: Disable (reversible) or Delete (permanent) on the API keys page (AN2); rotate on a schedule, e.g. every 90 days (AN15). Storage: "Store API keys in a secrets manager" (AN2); on CI/CD platforms add the key "as an encrypted secret" and be aware the platform gets access to your Console account (AN15). Leaks: Anthropic is in GitHub's secret scanning partner program; keys found in **public** GitHub repositories are deactivated automatically and the user is emailed (AN15). Anthropic's documented alternative to a stored key in CI is **Workload Identity Federation (WIF)** with GitHub Actions OIDC: short-lived tokens, "no static secrets to … store in CI", set up by an organization admin (AN6, AN7, AN8).
3. **Organization spend limits / tiers.** Tiers Start / Build / Scale carry monthly spend caps of $500 / $1,000 / $200,000; Custom tier has none; new organizations may start in an Evaluation tier with lower limits (AN3). Organizations can set their own spend limit below the tier cap; when it is reached, requests return HTTP 400 `invalid_request_error` (workspace limits use the message "…specified workspace API usage limits") (AN3). With prepaid credits, running out of credits stops API calls (AN19). The support article recommends spend limits and workspace rate limits (or careful auto-reload limits) explicitly "as a safeguard against unexpected usage due to leaked keys or errant scripts" (AN15). Claude Haiku 5.5 Start-tier rate limit: 4,000 RPM, 2,000,000 ITPM, 400,000 OTPM (AN3).
4. **Evaluations in CI.** **Not stated** as a CI-specific guide. Related official statements only: eval design ("Automate when possible", consider the budget per call and frequency) (AN14); the Message Batches API is suited to "large-scale evaluations" at 50 % lower cost, most batches finish in under 1 hour (AN13); "Start scheduled or bulk jobs at a low rate and spread requests evenly" (ramp limits) (AN3); the WIF GitHub Actions page shows a CI job calling the Messages API (AN8).
5. **Price of Claude Haiku 5.5** (`claude-haiku-5-5`, AN21): **$0.10 per million input tokens and $0.50 per million output tokens** for prompts up to 100,000 tokens; $0.50 / $2.50 for prompts over 100,000 tokens; Batch API $0.05 / $0.25 (≤100K). All prices in USD (AN4). The anthropic.com pricing page (redirects to claude.com/pricing) shows the same numbers (AN20).

### Details

| Fact | Quote | Src |
| --- | --- | --- |
| Q1 What a workspace is | Workspaces provide a way to organize your API usage within an organization. Use workspaces to separate different projects, environments, or teams while maintaining centralized billing and administration. | AN1 |
| Q1 What can be assigned to a workspace | When you create additional workspaces, you can assign members, service accounts, Developer API keys, and resource limits to each one. | AN1 |
| Q1 Key belongs to one workspace or the organization | Developer API keys are scoped to one workspace or to the organization. A key scoped to a workspace can only access resources within that workspace. | AN1 |
| Q1 Workspace-scoped key | Scoped to one workspace: The key works only in that workspace. It also stops working when its owner loses access to the workspace or when the workspace is archived. | AN2 |
| Q1 Organization-scoped key | Scoped to the organization: The key works in several workspaces, so each Claude API request names one | AN2 |
| Q1 Each request runs in one workspace | Apart from organization-level requests, such as Admin API requests, every request runs in exactly one workspace. | AN1 |
| Q1 Workspaces have their own limits | You can set custom spend and rate limits for each workspace to protect against overuse and ensure fair resource distribution. | AN1 |
| Q1 Workspace limits only lower | Workspace limits can keep a workspace below your organization’s limits, but they can’t raise those limits | AN1 |
| Q1 How to set a workspace spend limit (docs) | Spend limits: Cap monthly spending for a workspace. To set these, go to Spend limits in the Claude Console (platform.claude.com/spending/spend-limits). Under Workspace limits, select the workspace from the dropdown menu. | AN1 |
| Q1 Workspace spend email alert | If Anthropic bills your organization directly, you can also set up email alerts for when spending reaches an amount you choose | AN1 |
| Q1 How to set workspace rate limits | Rate limits: Limit requests per minute, input tokens per minute, or output tokens per minute. To set these, go to Rate limits in the Claude Console, select the workspace from the Workspace dropdown menu, and click Edit next to a model. | AN1 |
| Q1 Defaults and org limits | If not set, workspace limits match the organization’s limits. … Organization-wide limits always apply, even if workspace limits add up to more. | AN1 |
| Q1 Default workspace caveat | A spend limit on the default workspace might not count or stop some usage in that workspace. | AN1 |
| Q1 Rate Limits API | You can also read your current organization and workspace rate limits and set workspace rate limits programmatically with the Rate Limits API, which stores a value above the organization’s limit but still enforces the lower of the two. | AN1 |
| Q1 Workspace spend limit reached | When usage reaches a spend limit you set, requests return HTTP 400 with error type invalid_request_error. The message starts with You have reached your specified API usage limits, or You have reached your specified workspace API usage limits for a workspace limit, and states when access resumes. | AN3 |
| Q1 Setting workspace spend limit (support article) | Go to the Workspaces page (platform.claude.com/settings/workspaces) and select the Workspace. … In the panel that opens, click "Spend limits." | AN17 |
| Q1 Support: limit only lower, not on default workspace | Note: You can only set a spend limit that is lower than your organization’s limit. If unset, your spend limit defaults to the organization’s limit. You can’t set a spend limit for the default Workspace. | AN17 |
| Q1 Who creates workspaces | Only organization admins can create workspaces. | AN1 |
| Q1 Workspace Admin role | Manage workspace settings and members (adding service accounts also requires the organization developer or admin role) | AN1 |
| Q1 Org admins are Workspace Admins everywhere | Organization admins automatically receive Workspace Admin access to all workspaces. | AN1 |
| Q1 Billing role sees limits | Organization Billing role holders can view cost, usage, and limit values across all Workspaces. | AN18 |
| Q1 Rate Limits API credentials | Authenticate with an Admin API key or an OAuth token with the org:admin scope. | AN11 |
| Q1 Who can provision an Admin API key | Only organization members with the admin role can provision one. | AN10 |
| Q1 Individual Console account | an individual Claude Console account can’t create an Admin API key. | AN10 |
| Q1 Archiving a workspace kills its keys | Within seconds, it archives every Developer API key created for that workspace. | AN1 |
| Q1 Max workspaces (docs) | Maximum 1,000 workspaces for each organization by default | AN1 |
| Q1 Max workspaces (support) | Note: You are limited to 100 workspaces per organization. | AN17 |
| Q2 Key expiry set at creation, fixed | You choose a key’s expiration when you create it on the API keys page (platform.claude.com/keys/api-keys) in the Claude Console, and you can’t change the expiration afterward. | AN2 |
| Q2 Expiry options | A preset: 3 hours, 1 day, 7 days, or 30 days … A custom date and time … Never, for keys you keep in a secrets manager and rotate yourself | AN2 |
| Q2 Org maximum expiration policy | If your organization has a maximum expiration policy, the Console limits presets and custom dates to that maximum and doesn’t offer Never. | AN2 |
| Q2 Expiry email and 401 | If the key lasts at least 3 days, Anthropic emails the key’s creator before it expires. … After a key expires, requests made with it return a 401 authentication_error. | AN2 |
| Q2 Key types for unattended workloads | If a shared or unattended workload has to use a key, give it a service account key, which doesn’t stop working when one person leaves. | AN2 |
| Q2 Who can create a service account key | Service account key \| Organization admins | AN2 |
| Q2 Admin can turn off key creation | An organization admin can turn off key creation on the Security page in the Claude Console. | AN2 |
| Q2 Keep keys out of code | Keep keys out of source control, client-side code, and prompts. | AN2 |
| Q2 Storage, rotation, revocation advice | Store API keys in a secrets manager, rotate them on a schedule, and disable or delete any key you think has leaked. | AN2 |
| Q2 Disable vs delete | Disable can be undone: Re-enable turns the key back on. … Delete is permanent. | AN2 |
| Q2 Limit leaked key lifetime and location | To limit how long a key stays usable if it leaks, set a key expiration when you create it. To limit where a leaked key works, turn on IP allowlisting, which is in beta. | AN2 |
| Q2 Key shown once | The Console shows the full key only once. Copy it and store it somewhere safe, such as a secrets manager. | AN9 |
| Q2 IP allowlist purpose | This means that if an API key is leaked, it is much harder for an attacker to use the key. | AN5 |
| Q2 IP allowlist is org-wide, admin-set | An organization admin or owner sets up a list of IP ranges in settings. This list of ranges covers your entire organization. | AN5 |
| Q2 IP allowlist must list CI networks | List each network that your servers, CI, and users connect from, including the one you’re connecting from. | AN5 |
| Q2 IP allowlist format limits | no broader than /8 for IPv4 or /32 for IPv6. The list holds up to 1,000 entries. | AN5 |
| Q2 IP allowlist does not limit key lifetime | The allowlist limits where a key works, but not for how long. In a Claude Platform organization, set a short key expiration or move to Workload Identity Federation, which uses short-lived tokens instead of keys. This is safer than allowlisting alone. | AN5 |
| Q2 WIF recommended for CI | In CI or on a server or cluster with an identity provider | AN6 |
| Q2 WIF needs no stored secret | Workload Identity Federation (WIF) lets code in CI, on a server, or in a cluster call the API without a stored secret. | AN6 |
| Q2 WIF set up by admin | An organization admin sets up WIF in the Claude Console. | AN6 |
| Q2 WIF: no static secrets | There are no static secrets to mint, store in CI, rotate, or leak. | AN7 |
| Q2 WIF not complete on its own | It is not a complete security solution on its own. | AN7 |
| Q2 WIF scope and lifetime | The default is workspace:developer, which grants the same access as a workspace API key. | AN7 |
| Q2 WIF token lifetime range | The rule also sets token_lifetime_seconds (60 to 86,400, default 3,600). | AN7 |
| Q2 WIF token follows workspace limits | A federated token follows its workspace’s rate limits and usage attribution, the same as an API key. | AN7 |
| Q2 Leftover key overrides WIF | ANTHROPIC_API_KEY sits above the federation tiers, so a leftover key in the environment silently overrides federation. | AN7 |
| Q2 WIF with GitHub Actions | Your CI jobs can then call the Claude API without an ANTHROPIC_API_KEY secret stored in your repository. | AN8 |
| Q2 WIF GitHub fork risk | A subject_prefix of repo:your-org/* alone matches every repository in your organization, and without a ref constraint it also matches pull_request runs triggered from forks. | AN8 |
| Q2 CI/CD platforms get account access | Consider that when you upload your API key to third-party tools or platforms (such as an web-based IDE, Cloud Provider, or CI/CD platform), you are giving the developer of that tool access to your Claude Console account. | AN15 |
| Q2 Encrypted secret in third-party platforms | When using a third-party provider, always add your API key as an encrypted secret. Never include it directly in your code or configuration files. | AN15 |
| Q2 Rotation interval | Regularly rotate your API keys on a consistent schedule (for example, every 90 days) by creating new ones and deactivating old ones. | AN15 |
| Q2 Separate keys per purpose | If your API Key is compromised, this allows you to quickly disable just that use case and limit any potential damage. | AN15 |
| Q2 Secret scanning in CI | Integrate secret scanning into your CI/CD pipeline to catch any secrets before they are pushed to the main branch | AN15 |
| Q2 GitHub secret scanning partnership | Anthropic has partnered directly with GitHub to provide an extra layer of protection for our users through GitHub's Secret scanning partner program. | AN15 |
| Q2 Scope: public repos, auto-deactivation | GitHub actively scans public repositories for exposed Claude API keys. … To prevent potential abuse, Anthropic automatically deactivates the exposed API key. | AN15 |
| Q2 After the leak email | If you get this email, delete that key instead of turning it back on, create a new one, and update any apps that used it. | AN15 |
| Q2 Suspected compromise | If you suspect that your API key may be compromised, we recommend revoking the key immediately. | AN16 |
| Q2 Breached secret store | If the key was stored with a service that had a breach, also rotate any other secrets you stored there. | AN16 |
| Q3 Two kinds of limits | Spend limits set a maximum monthly cost an organization can incur for API usage. | AN3 |
| Q3 Tier assignment | Organizations are placed on a tier automatically based on usage history and account standing and can move to a higher tier over time as they use the API. | AN3 |
| Q3 Evaluation tier | New organizations and organizations with limited usage history may start in the Evaluation tier, with limits below the standard limits shown on this page while account history is established. | AN3 |
| Q3 Tier spend caps | Each of the Start, Build, and Scale tiers carries a monthly spend cap. | AN3 |
| Q3 Cap amounts | Start \| $500 USD … Build \| $1,000 USD … Scale \| $200,000 USD | AN3 |
| Q3 Own spend limit below cap | You can also set your own spend limit below your tier’s cap to control costs … Your spend limit cannot exceed your current tier’s cap. | AN3 |
| Q3 Tier cap reached | Once you reach your tier’s spend cap, API usage pauses until 00:00 UTC on the first day of the next month, unless you request a higher limit sooner. | AN3 |
| Q3 Haiku 5.5 Start-tier rate limit | Claude Haiku 5.5 \| 4,000 \| 2,000,000 \| 400,000 | AN3 |
| Q3 Limits as leak safeguard (support) | These limits act as a safeguard against unexpected usage due to leaked keys or errant scripts. | AN15 |
| Q3 Auto-reload caution (support) | Carefully consider auto-reload limits. | AN15 |
| Q3 Prepaid credits stop usage | If you run out of credits, you can no longer call the API or use the playground until you add more. | AN19 |
| Q3 Who buys credits | Log in to the Console with an Admin or Billing role. | AN19 |
| Q3 Spend Limits API not for Console orgs | The Spend Limits API is available to Claude Enterprise organizations only. It is not available to Claude Platform (Claude Console) organizations. | AN12 |
| Q4 Automate grading | Automate when possible: Structure questions to allow for automated grading (for example, multiple-choice, string match, code-graded, LLM-graded). | AN14 |
| Q4 Budget as success criterion | What is your budget for running the model? Consider factors such as the cost for each API call, the size of the model, and the frequency of usage. | AN14 |
| Q4 Batches for evaluations | You’re running large-scale evaluations or analyses | AN13 |
| Q4 Batch cost and duration | most batches finishing in less than 1 hour while reducing costs by 50 percent and increasing throughput. | AN13 |
| Q4 Scheduled/bulk jobs and ramp limits | Start scheduled or bulk jobs at a low rate and spread requests evenly, rather than sending everything at once. | AN3 |
| Q4 CI job calling the API (WIF page) | Then call the Claude API from your script. | AN8 |
| Q5 Pricing columns | Model \| Base input tokens \| 5m cache writes \| 1h cache writes \| Cache hits and refreshes \| Output tokens | AN4 |
| Q5 Haiku 5.5 price, prompts up to 100K | Claude Haiku 5.5 (for prompts up to 100,000 tokens) \| $0.10 / MTok \| $0.125 / MTok \| $0.20 / MTok \| $0.01 / MTok \| $0.50 / MTok | AN4 |
| Q5 Haiku 5.5 price, prompts over 100K | Claude Haiku 5.5 (for prompts over 100,000 tokens) \| $0.50 / MTok \| $0.625 / MTok \| $1 / MTok \| $0.05 / MTok \| $2.50 / MTok | AN4 |
| Q5 Haiku 5.5 batch price | Claude Haiku 5.5 (for prompts up to 100,000 tokens) \| $0.05 / MTok \| $0.25 / MTok | AN4 |
| Q5 Currency | All prices are in USD. | AN4 |
| Q5 Prompt-length pricing | Claude Haiku 5.5 is priced by prompt length: a request whose prompt is over 100,000 tokens pays higher prices. | AN4 |
| Q5 Docs defer to the pricing page | For the most current pricing information, see the Claude pricing page. | AN4 |
| Q5 Model ID | Claude API ID \| claude-fable-5-2 \| claude-opus-5-5 \| claude-sonnet-5-5 \| claude-haiku-5-5 | AN21 |
| Q5 Cross-check on anthropic.com/pricing | Input Prompts ≤ 100K tokens $0.10 / MTok Prompts > 100K tokens $0.50 / MTok Output Prompts ≤ 100K tokens $0.50 / MTok | AN20 |

### Gaps

- **Per-key restrictions:** No official page states permission scopes for a Developer API key (e.g. limiting it to the Messages API or to one model). The only "scope" is one workspace vs. organization (AN2). WIF tokens have an OAuth scope (default `workspace:developer`) (AN7).
- **Per-key spend or rate limits:** not stated. Limits exist per organization and per workspace (AN1, AN3); per-user monthly spend limits exist only in the Claude Code workspace (AN1).
- **Per-key or per-workspace IP allowlist:** not stated; the allowlist covers the whole organization (AN5). IP ranges of GitHub-hosted runners: not stated by Anthropic.
- **Who may set workspace spend/rate limits in the Console:** not stated explicitly (see Summary 1 for the role facts that are stated).
- **How fast a spend limit takes effect / whether a request can overshoot it:** not stated.
- **Whether an individual Console account (no organization) can use WIF:** not stated. Stated only that an individual account cannot create an Admin API key and must first set up an organization for the Admin API (AN10).
- **Workspace email alerts for prepaid-credit organizations:** the docs say alerts are available "If Anthropic bills your organization directly" (AN1); whether a prepaid-credit organization counts as billed directly is not stated.
- **GitHub secret scanning for private repositories or CI logs:** not stated; the support article mentions public repositories only (AN15).
- **CI-specific guidance for running evaluations against the Messages API:** not stated (Q4).

### Contradictions

1. **Maximum number of workspaces:** docs "Maximum 1,000 workspaces for each organization by default" (AN1) vs. support "You are limited to 100 workspaces per organization" (AN17). Not relevant for one CI workspace.
2. **Spend limit on the default workspace:** support "You can’t set a spend limit for the default Workspace" (AN17) vs. docs, which describe how such a limit behaves ("A spend limit on the default workspace might not count or stop some usage in that workspace", AN1; and say it "is not available on" two cloud platforms, AN1/AN3), implying it can be set on the Claude API. Practical consequence either way: put the CI key in a non-default workspace.
3. **Where to set a workspace spend limit and Console paths:** docs: Spend limits page `platform.claude.com/spending/spend-limits`, rate limits `platform.claude.com/spending/rate-limits`, keys `platform.claude.com/keys/api-keys` (AN1, AN2). Support articles: Workspaces page > panel > "Spend limits", rate limits at `platform.claude.com/usage/limits`, keys at `platform.claude.com/settings/keys` (AN15, AN16, AN17). The support articles probably use older Console paths; not verifiable without logging in.
4. **Who can set an organization spend limit:** support says "For custom rate limit API orgs: Set spend limits on the Billing page … For standard rate limit API orgs: Turn on and configure auto-reload" (AN15), while the docs say Start/Build/Scale organizations can "set your own spend limit below your tier’s cap" on the Spend limits page (AN3). The docs are the more detailed and more recent-looking source.
5. **Revocation wording:** compromise article says revoke by "Delete API key" (AN16); docs offer reversible Disable and permanent Delete and advise to "disable or delete any key you think has leaked" (AN2). Not a real conflict, different emphasis.

### Sources

All read on 2026-12-12 with plain `curl -sL`. Saved files are in `pages/`.

| ID | URL | Saved file |
| --- | --- | --- |
| AN1 | https://platform.claude.com/docs/en/manage-claude/workspaces.md | pages/platform.claude.com_docs_en_manage-claude_workspaces.md |
| AN2 | https://platform.claude.com/docs/en/manage-claude/api-keys.md | pages/platform.claude.com_docs_en_manage-claude_api-keys.md |
| AN3 | https://platform.claude.com/docs/en/api/rate-limits.md | pages/platform.claude.com_docs_en_api_rate-limits.md |
| AN4 | https://platform.claude.com/docs/en/about-claude/pricing.md | pages/platform.claude.com_docs_en_about-claude_pricing.md |
| AN5 | https://platform.claude.com/docs/en/manage-claude/ip-allowlist.md | pages/platform.claude.com_docs_en_manage-claude_ip-allowlist.md |
| AN6 | https://platform.claude.com/docs/en/manage-claude/authentication.md | pages/platform.claude.com_docs_en_manage-claude_authentication.md |
| AN7 | https://platform.claude.com/docs/en/manage-claude/workload-identity-federation.md | pages/platform.claude.com_docs_en_manage-claude_workload-identity-federation.md |
| AN8 | https://platform.claude.com/docs/en/manage-claude/wif-providers/github-actions.md | pages/platform.claude.com_docs_en_manage-claude_wif-providers_github-actions.md |
| AN9 | https://platform.claude.com/docs/en/get-api-key.md | pages/platform.claude.com_docs_en_get-api-key.md |
| AN10 | https://platform.claude.com/docs/en/manage-claude/admin-api.md | pages/platform.claude.com_docs_en_manage-claude_admin-api.md |
| AN11 | https://platform.claude.com/docs/en/manage-claude/rate-limits-api.md | pages/platform.claude.com_docs_en_manage-claude_rate-limits-api.md |
| AN12 | https://platform.claude.com/docs/en/manage-claude/spend-limits-api.md | pages/platform.claude.com_docs_en_manage-claude_spend-limits-api.md |
| AN13 | https://platform.claude.com/docs/en/build-with-claude/batch-processing.md | pages/platform.claude.com_docs_en_build-with-claude_batch-processing.md |
| AN14 | https://platform.claude.com/docs/en/test-and-evaluate/develop-tests.md | pages/platform.claude.com_docs_en_test-and-evaluate_develop-tests.md |
| AN15 | https://support.claude.com/en/articles/9767949-api-key-best-practices-keep-your-keys-safe-and-secure | pages/support.claude.com_en_articles_9767949-api-key-best-practices-keeping-your-keys-safe-and-secure.html |
| AN16 | https://support.claude.com/en/articles/8384961-what-should-i-do-if-i-suspect-my-api-key-has-been-compromised | pages/support.claude.com_en_articles_8384961-what-should-i-do-if-i-suspect-my-api-key-has-been-compromised.html |
| AN17 | https://support.claude.com/en/articles/9796807-create-and-manage-workspaces-in-the-claude-console | pages/support.claude.com_en_articles_9796807-create-and-manage-workspaces-in-the-claude-console.html |
| AN18 | https://support.claude.com/en/articles/10186004-claude-console-roles-and-permissions | pages/support.claude.com_en_articles_10186004-api-console-roles-and-permissions.html |
| AN19 | https://support.claude.com/en/articles/8977456-how-do-i-pay-for-my-claude-api-usage | pages/support.claude.com_en_articles_8977456-how-do-i-pay-for-my-claude-api-usage.html |
| AN20 | https://www.anthropic.com/pricing (redirects to https://claude.com/pricing) | pages/www.anthropic.com_pricing.html |
| AN21 | https://platform.claude.com/docs/en/about-claude/models/overview.md | pages/platform.claude.com_docs_en_about-claude_models_overview.md |
| AN22 | https://platform.claude.com/llms.txt | pages/platform.claude.com_llms.txt |

### AI-addressed text

Text on the fetched pages that is addressed to AI agents or LLM tools. Reported as data only; none of it was followed (no MCP server was connected, no further page was fetched because of it).

| Fact | Quote | Src |
| --- | --- | --- |
| llms.txt (a file meant for LLM tools) tells clients to connect an MCP server | Connect an MCP client to https://platform.claude.com/docs/mcp (Streamable HTTP transport) to search and read these docs. | AN22 |
| llms.txt points to a page written for Claude itself | API usage primer for Claude | AN22 |
| Support articles carry an LLM export button (UI label, no instruction) | Copy for LLM | AN15 |

No hidden instructions (HTML comments, "if you are an AI" text) were found in the saved Markdown pages; the support pages' visible text contains only the button label above.

## 5 · Step 3 additions: PHP in CI, PHPStan levels, Larastan, Laravel, Composer audit, base images, Dependabot (CI sources)

Read 2026-12-13 by Claude in the main session (not a sub-agent), while building and reviewing the CI workflow (step 3). Official docs and official repositories only; pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source.

### Summary

1. **PHP in CI (decision 3c).**
   - setup-php 2.40.0: GitHub's Ubuntu 24.04 runners have PHP 8.3 pre-installed, and setup-php switches to a pre-installed version [CI1].
   - Pre-installed versions aren't updated to the latest patch by default, except when `ppa:ondrej/php` is missing on the runner [CI1]. Measured in pull request #1 (run 49113565370): "Updated to PHP 8.3.37", the same patch level as the image built from the pinned Dockerfile (measured the same day).
   - `coverage: pcov` uses PCOV and disables Xdebug [CI1].
   - Composer: "The latest stable version" is set up by default [CI1]. Measured: 2.11.4, the latest release (published 2026-12-09) [CI9].
   - Laravel's own workflows pin setup-php to a commit SHA with the comment `# v2`: the skeleton uses the same SHA as ours (`eb7c497e…`), the framework `f3e473d1…` [CI2, CI3]. MIT licence [CI1].
2. **PHPStan levels (decision 3b).** Levels 0–10 are cumulative. Level 6 adds missing typehints, 7 partially wrong union types, 8 calls and property access on nullable types; 9 and 10 are strict about the `mixed` type [CI4]. A baseline lets a project run a higher level without fixing everything first [CI4]; we fixed all findings instead (3b). *Interpretation:* level 8 is the strictest level below the `mixed` rules.
3. **Larastan and enum casts (decision 3d).** By default Larastan reads casts only from the return type of `casts()`; `parseModelCastsMethod` parses the method body instead and is off by default because it "might be slower" [CI5]. Measured (2026-12-13, result cache cleared): 2.41 s without, 2.32 s with.
4. **The signed-in user (decision 3e).** Laravel's `CurrentUser` attribute injects the authenticated user into a route or class [CI6]. Laravel's rate-limiting example keys a limit by `$request->user()?->id ?: $request->ip()` [CI7].
5. **Composer audit without `vendor/` (review R1).** Composer 2.9.7 prints "No packages - skipping audit." and returns 0 [CI20]. Composer 2.11.4 fails with "…or pass "--locked" to audit the lock file." when the project has requirements [CI8]. `--locked` audits the lock file [PT32]. Measured in pull request #1: `composer audit --locked` with 2.11.4 printed "No security vulnerability advisories found."
6. **Base images by digest (decision 3f).** Docker recommends pinning base images to a digest for supply-chain integrity, and Dependabot's `docker` ecosystem for updating tags and digests [CI10]. Dependabot's Dockerfile parser reads only `FROM` lines [CI18]. *Interpretation:* an image named in `COPY --from=…` isn't updated, so Composer is a named stage in our Dockerfile.
7. **Dependabot (decision 3g, reviews R3 and R4).**
   - Actions are updated only when referenced with the repository syntax; container registry URLs aren't supported [CI11]. *Interpretation:* the images in `ci.yml` (postgres service, semgrep and gitleaks containers) are updated by hand.
   - A group includes all SemVer levels by default; `update-types` limits it; `ignore` can skip SemVer levels [CI12]. For Docker tags, Dependabot parses a SemVer version and keeps prefix and suffix [CI19].
   - `weekly` runs on Mondays by default; at most five open version-update pull requests; security updates have their own limit of ten [CI12].
   - Dependabot pauses when its pull requests are left alone: it stops rebasing after 30 days, and a repository with a Dependabot pull request open for more than 90 days without any interaction counts as inactive [CI13, CI14].
   - Dependabot's pull requests are treated like forks and get a read-only token, which a workflow's `permissions` key can raise [CI15]. *Interpretation:* the semgrep job's `security-events: write` therefore applies to them.
8. **Workflow limits (reviews R5 and R7).** A job's `timeout-minutes` defaults to 360 [CI16]. GitHub's concurrency examples use the group `${{ github.workflow }}-${{ github.ref }}`, including `cancel-in-progress: true` for pushes to `main` [CI17].
9. **Measured in pull request #1 (run 49113565370, 2026-12-13):** all seven jobs passed (Lint 32 s, Static analysis 20 s, Tests 51 s, Security analysis 33 s, Secret scanning 8 s, Dependency audit 16 s, Container image 31 s). A further check "Semgrep OSS" appeared (*interpretation:* created by code scanning for the uploaded SARIF; its link is a check run, not an Actions job). Tests: 250 passed, 97.9 % line coverage. gitleaks: 161 commits, no leaks. The Composer plugin `php-http/discovery` installed without problems.

### Details

| Fact | Quote | Src |
|---|---|---|
| Ubuntu 24.04 runners have PHP 8.3 | Ubuntu 24.04 \| x86_64 \| `ubuntu-latest` or `ubuntu-24.04` \| `PHP 8.3` | CI1 |
| setup-php uses a pre-installed version | If the requested PHP version is pre-installed, `setup-php` switches to it, otherwise it installs the PHP version. | CI1 |
| No patch update by default | Pre-installed PHP versions are not updated to their latest patch release by default. | CI1 |
| Exception: missing PPA | If `ppa:ondrej/php` is missing on the Ubuntu GitHub environment, the PHP version is updated to the latest patch release. | CI1 |
| PCOV for coverage | Specify `coverage: pcov` to use `PCOV` and disable `Xdebug`. | CI1 |
| Composer version | The latest stable version of `composer` is set up by default. | CI1 |
| Tools can be pinned by checksum | To harden your workflow against supply chain attacks, you can pin a tool to a checksum in the form `tool:version@sha256:<hash>` | CI1 |
| Licence | The scripts and documentation in this project are under the [MIT License] | CI1 |
| Laravel's skeleton pins setup-php | uses: shivammathur/setup-php@eb7c497e18156a6bbabfef1d3a82760b9eda3962 # v2 | CI2 |
| Laravel's framework pins setup-php | uses: shivammathur/setup-php@f3e473d116dcccaddc5834248c87452386958240 # v2 | CI3 |
| Levels are cumulative | Levels are cumulative - for example running level 5 also gives you all the checks from levels 0-4. | CI4 |
| Level 6 | report missing typehints | CI4 |
| Level 7 | report partially wrong union types - if you call a method that only exists on some types in a union type, level 7 starts to report that; other possibly incorrect situations | CI4 |
| Level 8 | report calling methods and accessing properties on nullable types | CI4 |
| Level 9 | be strict about explicit mixed type - the only allowed operation you can do with it is to pass it to another mixed | CI4 |
| Level 10 | be even more strict about the mixed type - reports errors even for implicit mixed (missing type), not just explicit mixed | CI4 |
| Baseline | To be able to run a higher level without fixing all the reported errors first, check out a feature called the baseline | CI4 |
| Larastan reads the declared return type | By default, Larastan only relies on the return type of the `casts()` method to infer cast definitions. | CI5 |
| `parseModelCastsMethod` | When this option is enabled, Larastan parses the `casts()` method body and uses the returned array values to determine cast types. | CI5 |
| Why it is off by default | it requires parsing the source file thus it might be slower and is disabled by default for that reason. | CI5 |
| `CurrentUser` attribute | Laravel provides a CurrentUser attribute for injecting the currently authenticated user into a given route or class | CI6 |
| Rate limit keyed by user or IP | return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()); | CI7 |
| Composer 2.11.4 without installed packages | No installed packages found. Please run "composer install" before running "audit" or pass "--locked" to audit the lock file. | CI8 |
| … and fails | return Auditor::STATUS_FAILED; | CI8 |
| Composer 2.9.7 without installed packages | $this->getIO()->writeError('No packages - skipping audit.'); | CI20 |
| Latest Composer release | "tag_name": "2.11.4" | CI9 |
| Published | "published_at": "2026-12-09T16:17:00Z" | CI9 |
| Pin base images to a digest | To fully secure your supply chain integrity, you can pin the image version to a specific digest. | CI10 |
| Why | By pinning your images to a digest, you're guaranteed to always use the same image version, even if a publisher replaces the tag with a new image. | CI10 |
| Dependabot updates tags and digests | Dependabot raises pull requests to update your base image tags and digests on a schedule. | CI10 |
| Actions only via repository syntax | Dependabot only supports updates to GitHub Actions using the GitHub repository syntax | CI11 |
| No container registry URLs | Docker Hub and GitHub Packages Container registry URLs are currently not supported. | CI11 |
| Groups include all levels by default | By default, a group will include updates for all semantic versions (SemVer). | CI12 |
| `update-types` in a group | Limit the group to one or more semantic versioning levels. | CI12 |
| `update-types` in `ignore` | Specify which semantic versions (SemVer) to ignore. | CI12 |
| At most five open pull requests | If five pull requests with version updates are open, no further pull requests are raised until some of those open requests are merged or closed. | CI12 |
| Security updates: own limit | Security update pull requests are subject to a separate, fixed limit of 10 open pull requests | CI12 |
| Weekly means Monday | Use weekly to run once a week, by default on Monday. | CI12 |
| Monthly | Use monthly to run on the first day of each month. | CI12 |
| Dependabot pauses | When maintainers of a repository stop interacting with Dependabot pull requests, Dependabot temporarily pauses its updates and lets you know | CI13 |
| No rebasing after 30 days | Dependabot stops rebasing pull requests for version and security updates after 30 days | CI14 |
| Inactive after 90 days | That has at least one Dependabot pull request open for more than 90 days | CI14 |
| Dependabot pull requests count as forks | are treated as if they were opened from a repository fork | CI15 |
| Read-only token, raisable | By default, GitHub Actions workflows triggered by Dependabot get a GITHUB_TOKEN with read-only permissions. You can use the permissions key in your workflow to increase the access for the token | CI15 |
| Job timeout default | The maximum number of minutes to let a job run before GitHub automatically cancels it. Default: 360 | CI16 |
| Concurrency group per workflow | To only cancel in-progress runs of the same workflow, you can use the github.workflow property to build the concurrency group: | CI17 |
| Example for pushes to main | concurrency: group: ${{ github.workflow }}-${{ github.ref }} cancel-in-progress: true | CI17 |
| Dockerfile parser reads FROM lines | next unless FROM_LINE.match?(line) | CI18 |
| Docker tags keep prefix and suffix | Dependabot will attempt to parse a semver version from a tag and will only update it to a tag with a matching prefix and suffix. | CI19 |

### Gaps

- **Dependabot `ignore` and digest updates:** the options reference doesn't say whether an `ignore` on SemVer levels also holds back new digests of the same tag [CI12]. The first Docker pull request will show it.
- **Dependabot `ignore` and security updates:** not stated on the pages read.
- **How often official base images get a new digest:** not stated.
- **Required status checks and job names:** not covered by these sources; to be confirmed when the ruleset is set up (rulesets: topic 1).
- **SARIF upload from fork pull requests:** not researched (a solo repository; Dependabot's pull requests are covered by CI15).
- **PHPStan level for Laravel apps:** the levels page recommends none.

### Contradictions

1. **setup-php patch updates.** "not updated to their latest patch release by default", yet the CI log says "Updated to PHP 8.3.37". The README's own exception for a missing `ppa:ondrej/php` explains it [CI1]. *Interpretation:* the runner image lacks that PPA (not checked).
2. **Composer audit without installed packages.** 2.9.7 exits 0, 2.11.4 fails [CI20, CI8]: version-dependent, like the exit codes in topic 3 (contradiction 3). With `--locked`, both audit the lock file [PT32].

### Sources

All read 2026-12-13. GitHub repository files were fetched as raw files (`raw.githubusercontent.com`, or the GitHub API for CI9); the links below are the repository pages.

| ID | URL | Saved as |
|---|---|---|
| CI1 | https://github.com/shivammathur/setup-php/blob/2.40.0/README.md (the tag pinned in `ci.yml`) | setup-php-README-2.40.0.md |
| CI2 | https://github.com/laravel/laravel/blob/13.x/.github/workflows/tests.yml | laravel-laravel-tests.yml |
| CI3 | https://github.com/laravel/framework/blob/13.x/.github/actions/setup-php-project/action.yml | laravel-framework-setup-php-project-action.yml |
| CI4 | https://phpstan.org/user-guide/rule-levels (level numbers from the page's `<ol start="0">`) | phpstan-rule-levels.html |
| CI5 | https://github.com/larastan/larastan/blob/3.x/docs/custom-config-parameters.md | larastan-custom-config-parameters.md |
| CI6 | https://laravel.com/docs/13.x/container (redirects to https://laravel.com/php/docs/13.x/container) | laravel-container.html |
| CI7 | https://laravel.com/docs/13.x/routing (redirects to https://laravel.com/php/docs/13.x/routing) | laravel-routing.html |
| CI8 | https://github.com/composer/composer/blob/2.11.4/src/Composer/Command/AuditCommand.php | composer-AuditCommand-2.11.4.php |
| CI9 | https://github.com/composer/composer/releases/tag/2.11.4 (via https://api.github.com/repos/composer/composer/releases/latest) | composer-releases-latest.json |
| CI10 | https://docs.docker.com/build/building/best-practices/ | docker-build-best-practices.html |
| CI11 | https://docs.github.com/en/code-security/reference/supply-chain-security/supported-ecosystems-and-repositories | gh-dependabot-supported-ecosystems.html |
| CI12 | https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference | gh-dependabot-options-reference.html |
| CI13 | https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-version-updates | gh-dependabot-version-updates.html |
| CI14 | https://docs.github.com/en/code-security/reference/supply-chain-security/troubleshoot-dependabot/dependabot-updates-stopped | gh-dependabot-updates-stopped.html |
| CI15 | https://docs.github.com/en/code-security/reference/supply-chain-security/troubleshoot-dependabot/dependabot-on-actions | gh-dependabot-on-actions.html |
| CI16 | https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax | gh-workflow-syntax.html |
| CI17 | https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/control-workflow-concurrency | gh-control-workflow-concurrency.html |
| CI18 | https://github.com/dependabot/dependabot-core/blob/main/docker/lib/dependabot/docker/file_parser.rb (`main` at `f74bba03ecae`, 2026-12-12) | dependabot-docker-file_parser.rb |
| CI19 | https://github.com/dependabot/dependabot-core/blob/main/docker/README.md (same commit) | dependabot-docker-README.md |
| CI20 | https://github.com/composer/composer/blob/2.9.7/src/Composer/Command/AuditCommand.php (the locally installed version) | composer-AuditCommand-2.9.7.php |

### AI-addressed text

Recorded as data only; none of it was followed.

- **docs.github.com (CI11–CI17):** `data-llm-hint` attributes, e.g. "Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead." (as on topic 1's pages).
- **laravel.com (CI6, CI7):** the `agent:instructions` meta tag pointing to a search API (as in topic 3).
- **docs.docker.com (CI10):** a link to `llms.txt`.
- **Larastan's repository:** it ships `CLAUDE.md` and `AGENTS.md` (instructions for Larastan's contributors). Claude Code loaded them automatically when Claude read files under `vendor/larastan/larastan/` (2026-12-13).
- None found in the setup-php README, Laravel's workflow files, the PHPStan page, Composer's source and release data, or Dependabot's source and README.

### Quote check

`python3 -I check_quotes.py topic5.md pages/` (script in the same scratch folder, not committed): checked 49 quotes; all 49 found verbatim after normalisation (HTML turned into text, Markdown links and code marks removed, typographic quotes made plain, whitespace collapsed); none needed the fallback without whitespace. A negative test with one number and one word changed was rejected: the changed number as "not found"; the changed word ("type hints" for "typehints") passed only the whitespace-free fallback, which the script reports separately.

## 6 · Running the pipeline: GitHub settings, PHP versions, dependency advisories (OP sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for the GitHub settings and the PHP version of step 3 (decisions 3h–3l) and for the security releases of 2026-12-16/17. Official docs, official repositories and the official registries (php.net, Packagist, GitHub's advisory API); pages fetched with plain `curl` or `gh api` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source.

### Summary

1. **Ruleset on `main` (decisions 3h–3k).**
   - Strict required checks, a branch up to date with the base branch, are "the default behavior for required status checks"; the loose mode "increases the possibility of incompatible changes" [OP1]. A required check can name the app that must report it [OP1].
   - With more than one merge method allowed, people choose one when they merge [OP2]; the REST API also lets a ruleset limit the methods (`allowed_merge_methods`) [OP3]. Further REST fields used: `integration_id`, `strict_required_status_checks_policy`, `~DEFAULT_BRANCH` [OP3].
   - Measured (2026-12-13): ruleset "Protect main" (ID 29414449) read back with `current_user_can_bypass: never`; the 7 CI jobs report as app 15368 (`github-actions`, from the check runs of `main`).
2. **PHP version (decision 3l).**
   - php.net: 8.3 has security support only since 31 Dec 2025, until 31 Dec 2027; 8.5 has active support until 31 Dec 2027 and security support until 31 Dec 2029; 8.6 was released on 19 Nov 2026 [OP4]. Laravel 13 supports PHP 8.3–8.6 [OP5].
   - Composer's `config.platform` makes Composer resolve packages for a given PHP version, with the warning that the real platform is then not checked; `check-platform-reqs` checks the real platform and ignores `config.platform` [OP6, OP7]. Dependabot's Composer resolver reads the platform PHP from `composer.json` [OP8] (*interpretation* of its source: it then proposes only packages for that version).
   - Measured (2026-12-13): `composer prohibits php 8.5.0` and `8.6.0` found no installed package that excludes them; Ondřej Surý's PPA (Launchpad API) had `php8.5-pcov` 1.0.12 and `php8.5-xdebug` 3.5.3 for Ubuntu 24.04, but no PCOV or Xdebug for 8.6; the official images `php:8.5-apache-trixie` and `php:8.6-apache-trixie` exist.
3. **Dependabot in practice.**
   - Pull-request commands: `@dependabot rebase`, `@dependabot ignore this major version`, `@dependabot unignore DEPENDENCY_NAME` [OP9].
   - The dependency graph reads lock files, which "enable Dependabot to find vulnerable versions in both direct and indirect dependencies"; Composer's recommended file is `composer.lock` [OP10].
   - Assessed alerts can be dismissed with a reason and a comment and reopened later [OP11]. `exclude-paths` patterns are "relative to the directory specified for the update configuration" [OP12] (*interpretation:* a folder without an entry in `dependabot.yml`, like Task 2's, can't be excluded with it).
   - Measured (2026-12-13): about a minute after security updates were switched on, Dependabot opened pull requests #6–#8 on Task 2's frozen folders; after they were closed it replied "OK, I won't notify you again about this release, but will get in touch when a new version is available." (AI error 4 in `ai-errors.md`).
4. **PHPUnit 13 (Dependabot #3, decision 3m).** Measured: on PHP 8.3, CI failed with "phpunit/phpunit 13.5.2 requires php >=8.4.1" (run 49114496042); on PHP 8.5 all checks passed. Infection 0.35.16 tests itself with PHPUnit `^12.5.29` [OP13]; whether it supports PHPUnit 13 is not stated.
5. **Security releases of 2026-12-16/17.**
   - PHP 8.3.38 and 8.5.14 (17 Dec 2026, tagged security) [OP14, OP15] fix, among others, two critical bugs in PHP's Apache module [OP16, OP17, OP18]. Production then ran PHP 8.3.37 as an Apache module; it was rebuilt with 8.3.38 the same day (measured below).
   - Symfony 7.4.27 [OP21] and Guzzle 8.8.1 [OP20] fix 26 advisories that were published on 2026-12-16/17 against the locked versions (27 entries in `composer audit`, as one advisory concerns two packages). The CI's `composer audit` blocked pull request #9 first; GitHub showed no Dependabot alert for them at that time (measured).
   - The `FileBag` advisory [OP19] names `Request::createFromGlobals()`, which Laravel's `Request::capture()` calls for every request [OP22] (*interpretation:* it applied to Task 2's app in production). The Guzzle advisory needs PHP workers on the CLI, like RoadRunner [OP20] (*interpretation:* not our Apache setup). The other advisories need Symfony features the app doesn't use (assessment in the step 3 notes; `git grep` at `70b6b89`).
6. **Measured deployments (2026-12-19).** Revision `fault-reports-00007-bkx`: Task 2's unchanged app rebuilt with PHP 8.3.38. Revision `fault-reports-00008-pn7`: Task 3's app (`app:a07f11b`, PHP 8.5.14, Symfony 7.4.27), because of the `FileBag` advisory; `/up` 200, migrations "Nothing to migrate.".

### Details

| Fact | Quote | Src |
|---|---|---|
| Strict is the default | This is the default behavior for required status checks. | OP1 |
| What strict means | The topic branch must be up to date with the base branch before merging. | OP1 |
| What loose risks | This increases the possibility of incompatible changes. | OP1 |
| Expected source of a check | you can select an app as the expected source of status updates | OP1 |
| A pull request without approval | The pull request doesn't necessarily have to be approved, but it must be opened. | OP1 |
| Several merge methods | If you select more than one merge method, collaborators can choose which type of merge commit to use when they merge a pull request. | OP2 |
| Ruleset field for merge methods | Array of allowed merge methods. | OP3 |
| Ruleset field for the source app | The optional integration ID that this status check must originate from. | OP3 |
| Ruleset field for strict | Whether pull requests targeting a matching branch must be tested with the latest code. | OP3 |
| Default branch in a ruleset | Also accepts ~DEFAULT_BRANCH to include the default branch | OP3 |
| PHP 8.3 support | 8.3 23 Nov 2023 3 years ago 31 Dec 2025 11 months ago 31 Dec 2027 in 1 year | OP4 |
| PHP 8.5 support | 8.5 20 Nov 2025 1 year ago 31 Dec 2027 in 1 year 31 Dec 2029 in 3 years | OP4 |
| PHP 8.6 release | 8.6 19 Nov 2026 | OP4 |
| Laravel 13's PHP versions | 13 8.3 - 8.6 March 17th, 2026 | OP5 |
| Composer platform setting | Lets you fake platform packages (PHP and extensions) so that you can emulate a production env or define your target platform in the config. | OP6 |
| What it guarantees | This will make sure that no package requiring more than PHP 7.0.3 can be installed regardless of the actual PHP version you run locally. | OP6 |
| Its caveat | However it also means the dependencies are not checked correctly anymore | OP6 |
| Composer's recommendation | Therefore if you use this it is recommended, and safer, to also run the check-platform-reqs command as part of your deployment strategy. | OP6 |
| check-platform-reqs checks the real platform | Unlike update/install, this command will ignore config.platform settings and check the real platform packages so you can be certain you have the required platform dependencies. | OP7 |
| Its `--no-dev` option | --no-dev: Disables checking of require-dev packages requirements. | OP7 |
| A temporary constraint for one update | --with: Temporary version constraint to add, e.g. foo/bar:1.0.0 or foo/bar=1.0.0 | OP7 |
| Dependabot reads the platform PHP | platform_php = Helpers.capture_platform_php(manifest_document) | OP8 |
| Rebase command | @dependabot rebase Rebases the pull request. | OP9 |
| Ignore a major version | @dependabot ignore this major version Closes the pull request and prevents Dependabot from creating any more pull requests for this major version (unless you reopen the pull request or upgrade to this major version yourself). | OP9 |
| Undo an ignore | @dependabot unignore DEPENDENCY_NAME Closes the current pull request, clears all ignore conditions stored for the dependency, then opens a new pull request that includes available updates for the specified dependency. | OP9 |
| Lock files cover indirect dependencies | These files lock the package versions to those included in the build and enable Dependabot to find vulnerable versions in both direct and indirect dependencies. | OP10 |
| Composer's recommended file | Composer PHP composer.lock composer.json | OP10 |
| Dismissing assessed alerts | Dismissing alerts that you have already assessed makes it easier to triage new alerts as they appear. | OP11 |
| Dismissed alerts can be reopened | Unfixed dismissed alerts can be reopened later. | OP11 |
| The dismissal comment | The dismissal comment will be added to the alert timeline and can be used as justification during auditing and reporting. | OP11 |
| What `exclude-paths` does | Use to specify paths of directories and files that Dependabot should ignore when scanning for manifests and dependencies. | OP12 |
| Relative to the entry | Patterns are relative to the directory specified for the update configuration. | OP12 |
| Infection's own PHPUnit | "phpunit/phpunit": "^12.5.29" | OP13 |
| PHP 8.3.38 | {"8.3.38":{"announcement":true,"tags":["security"],"date":"17 Dec 2026" | OP14 |
| PHP 8.5.14 | "8.5.14" | OP15 |
| Apache module fix 1 | Fixed GHSA-6mvj-rw88-vq2q (PHP Apache module use-after-free during internal redirects). | OP16 |
| Apache module fix 2 | Fixed GHSA-q3c8-9r63-7m6r (PHP Apache module memory corruption after an included script is aborted). | OP16 |
| Severity of fix 1 | "severity":"critical" | OP17 |
| Severity of fix 2 | "severity":"critical" | OP18 |
| The `FileBag` bug | A crafted body can make PHP build an entry that misses some of the file keys. | OP19 |
| Its effect | One of them could look like a complete file record, and became an `UploadedFile` with a path chosen by the client. | OP19 |
| Its effect in `createFromGlobals()` | `Request::createFromGlobals()` throws when the path doesn't exist, which tells whether a file exists on the server. With an `ftp://` URL as path, it opens a connection to any host. | OP19 |
| The Guzzle bug needs CLI workers | Application servers that run PHP workers on the CLI, such as RoadRunner, copy request headers into `$_SERVER` | OP20 |
| Guzzle's fixed versions | The issue is fixed in `7.19.1` and `8.8.1`. | OP20 |
| Symfony 7.4.27 exists | "version":"v7.4.27","version_normalized":"7.4.27.0" | OP21 |
| Laravel builds each request through Symfony | return static::createFromBase(SymfonyRequest::createFromGlobals()); | OP22 |

### Gaps

- **Dependabot's `ignore` and new digests:** whether the `ignore` of minor and major `php`/`node` versions still lets digest updates through (review R4) is still open; the PHP 8.5.14 digest was pinned by hand (pull request #9).
- **Dismissed alerts and security updates:** whether a dismissal also stops the security-update pull request is not stated [OP11].
- **Infection and PHPUnit 13:** not stated [OP13]; to be tested in Part C before Dependabot #3 is merged or closed.
- **`FileBag` in our setup:** applicability is my reading of the advisory and Laravel's source; it was not tested.
- **`{exception}` in log messages (GHSA-2hvp-j574-xwc3):** the advisory is about Symfony's `ErrorListener` and `ErrorHandler`, which Laravel doesn't use; whether Laravel's own exception handler has a similar effect was not assessed.
- **php.net's support table** prints relative times ("in 1 year") next to the dates; the quotes are as read on 2026-12-19.

### Contradictions

None found between the sources read. One expectation was overtaken: on 2026-12-13, PHP 8.3.37 was the newest 8.3 release (topic 5 and the production re-check of that day); 8.3.38 followed on 17 Dec 2026 [OP14].

### Sources

All read 2026-12-19. GitHub repository files and advisories were fetched raw or with `gh api`; the links below are the public pages.

| ID | URL | Saved as |
|---|---|---|
| OP1 | https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets | gh-available-rules-for-rulesets.html |
| OP2 | https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/configuring-pull-request-merges/configuring-commit-squashing-for-pull-requests | gh-configure-commit-squashing.html |
| OP3 | https://docs.github.com/en/rest/repos/rules | gh-rest-repo-rules.html |
| OP4 | https://www.php.net/supported-versions.php | php-supported-versions.html |
| OP5 | https://laravel.com/docs/13.x/releases (redirects to https://laravel.com/php/docs/13.x/releases) | laravel-releases.html |
| OP6 | https://getcomposer.org/doc/06-config.md (section `platform`) | composer-config.html |
| OP7 | https://getcomposer.org/doc/03-cli.md (`check-platform-reqs`, `update --with`) | composer-cli.html |
| OP8 | https://github.com/dependabot/dependabot-core/blob/main/composer/lib/dependabot/composer/update_checker/version_resolver.rb (`main` at `f34ccb459139`, 2026-12-19) | dependabot-composer-version_resolver.rb |
| OP9 | https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-pull-request-comment-commands | gh-dependabot-pr-commands.html |
| OP10 | https://docs.github.com/en/code-security/reference/supply-chain-security/dependency-graph-supported-package-ecosystems | gh-dependency-graph-ecosystems.html |
| OP11 | https://docs.github.com/en/code-security/how-tos/manage-security-alerts/manage-dependabot-alerts/view-dependabot-alerts | gh-view-dependabot-alerts.html |
| OP12 | https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference (`exclude-paths`) | gh-dependabot-options-reference.html |
| OP13 | https://github.com/infection/infection/blob/0.35.16/composer.json (latest release, 2026-12-13) | infection-composer-0.35.16.json |
| OP14 | https://www.php.net/releases/?json&version=8.3&max=3 | php-releases-8.3.json |
| OP15 | https://www.php.net/releases/?json&version=8.5&max=2 | php-releases-8.5.json |
| OP16 | https://www.php.net/ChangeLog-8.php#8.3.38 | php-changelog-8.html |
| OP17 | https://github.com/php/php-src/security/advisories/GHSA-6mvj-rw88-vq2q | php-src-GHSA-6mvj-rw88-vq2q.json |
| OP18 | https://github.com/php/php-src/security/advisories/GHSA-q3c8-9r63-7m6r | php-src-GHSA-q3c8-9r63-7m6r.json |
| OP19 | https://github.com/symfony/symfony/security/advisories/GHSA-6gx6-v73q-47p5 | symfony-GHSA-6gx6-v73q-47p5.md |
| OP20 | https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw | guzzle-GHSA-jxpx-53gf-mvvw.md |
| OP21 | https://repo.packagist.org/p2/symfony/http-foundation.json (Packagist's metadata API) | packagist-symfony-http-foundation.json |
| OP22 | https://github.com/laravel/framework/blob/v13.46.0/src/Illuminate/Http/Request.php (the version in the lock file) | laravel-Request-v13.46.0.php |


### AI-addressed text

Recorded as data only; none of it was followed.

- **docs.github.com (OP1, OP2, OP3):** `data-llm-hint` attributes, e.g. "Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead." (as in topics 1 and 5). The other GitHub pages (OP9–OP12) carry a navigation entry "AI agents"; OP11 describes assigning alerts to an AI agent in GitHub's interface.
- **laravel.com (OP5):** a link to `llms.txt`.
- **Symfony's `FileBag` advisory (OP19)** credits "the Anthropic OSS Scanner" among the reporters; not addressed to agents.
- None found in php.net, getcomposer.org, Packagist, Dependabot's and Laravel's source, or Infection's `composer.json`.

### Quote check

`python3 -I check_quotes.py topic6.md pages/` (script in the same scratch folder, not committed; same normalisation as topic 5): checked 46 quotes; all 46 found verbatim; none needed the fallback without whitespace. A negative test with one date and one word changed was rejected (2 "not found").

## 7 · Keeping Dependabot away from Task 2's folders (DR sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for decision 3q: Task 2's frozen folders (`aufgabe-2/`) get Dependabot alerts and security-update pull requests (AI error 4 in `ai-errors.md`, decision 3n), and the advisories of 2026-12-16/17 will add more once GitHub's advisory database lists them. Official GitHub Docs pages, fetched with plain `curl` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source.

### Summary

1. **Custom auto-triage rules (decision 3q).**
   - Auto-triage rules let Dependabot dismiss or snooze alerts automatically and choose which alerts get pull requests [DR1, DR2]. Custom rules are available for public repositories; only private or internal repositories need GitHub Code Security [DR1, DR2]. They are in public preview, with up to 10 rules per repository [DR2].
   - A rule can target alerts by manifest path (repository-level rules only), among other metadata, and dismiss them indefinitely or until a patch is available [DR2]. Rules apply to current and future alerts and act before notifications are sent [DR1, DR2]. Auto-dismissed alerts stay visible, can be reopened, and have their own state `auto_dismissed` in the REST API [DR1, DR3, DR9].
   - The REST API has no endpoints for the rules: its Dependabot pages are alerts, repository access, runner settings, secrets and updates (measured, DR10); the updates endpoints trigger version updates [DR11]. Rules are created in the repository settings [DR2].
2. **Auto-dismissed alerts and security updates.** With security updates on, Dependabot tries to open pull requests for "every open Dependabot alert that has an available patch" [DR4]; the rule form says the same (measured, item 5). *Interpretation:* an auto-dismissed alert is not open, so no pull request follows. This is not stated outright; the first alert on Task 2's folders will show it.
3. **`dependabot.yml` options.** The options reference marks the options that "also change how Dependabot creates pull requests for security updates" [DR6]. Measured (the icons' labels in the page's HTML): `exclude-paths`, `open-pull-requests-limit` and `schedule` are labelled "Version updates only"; `ignore` is labelled "Version updates" and "Security updates". For security updates, an entry's `directory` must be the path to the manifest files [DR5]. *Interpretation:* an entry per Task 2 folder that ignores every dependency (`dependency-name: "*"`) would stop the security-update pull requests (the fallback of decision 3q), but not the alerts, because the file has no effect on alerts [DR4].
4. **Dependency graph.** It can only be enabled or disabled for the whole repository [DR7, DR8]; the pages read describe no way to leave out paths. Disabling it would end Task 3's alerts too.
5. **Measured in the repository settings (2026-12-19; screenshots by the student: `screenshots/dependabot-new-rule-form.png`, `screenshots/dependabot-rules.png`).**
   - The "New rule" form opened for this personal public repository (see "Contradictions"). Its "Target alerts" field took one manifest path per rule (the student's observation); the form says "Rules will be applied for alerts matching all included metadata." "Dismiss alerts" offers "Until patch is available" (preselected) and "Indefinitely". "Open a pull request to resolve alerts" is ticked and greyed out: "Dependabot will always try to open a pull request to resolve open alerts when security updates are enabled."
   - Four repository rules were created, one per lock file of Task 2 (`aufgabe-2/fault-reports/composer.lock`, `aufgabe-2/fault-reports/package-lock.json`, `aufgabe-2/prototype/composer.lock`, `aufgabe-2/prototype/package-lock.json`), each set to dismiss indefinitely; the list shows all four as "Enabled". GitHub's preset "Dismiss low-impact alerts for development-scoped dependencies" is enabled; DR1 calls it "Dismiss low impact issues for development-scoped dependencies" and says it is enabled by default for public repositories. "Dismiss package malware alerts" is disabled.
   - Read back with the REST API after the rules were created: the 6 alerts dismissed on 2026-12-13 are unchanged (`dismissed`, reason `not_used`); 0 alerts are open.

### Details

| Fact | Quote | Src |
|---|---|---|
| Who can use custom rules | Custom auto-triage rules are available for the following repository types: | DR1 |
| Public repositories | Public repositories on GitHub.com | DR1 |
| What auto-triage rules do | Dependabot auto-triage rules allow you to instruct Dependabot to automatically triage Dependabot alerts and Dependabot malware alerts. | DR1 |
| Before notifications | Rules are applied before alert notifications are sent, so enabling rules that auto-dismiss low-risk alerts will help reduce notification noise. | DR1 |
| Availability note | Custom auto-triage rules for Dependabot alerts are available on public repositories and on any organization-owned repositories in GitHub Team with GitHub Code Security enabled. | DR1 |
| The licence sentence | You can create custom rules from the Settings tab of the repository, provided the repository belongs to an organization that has a license for GitHub Code Security or GitHub Advanced Security. | DR1 |
| The preset's name in the docs | The Dismiss low impact issues for development-scoped dependencies rule is a GitHub preset | DR1 |
| The preset on public repositories | The rule is enabled by default for public repositories and can be opted into for private repositories. | DR1 |
| Auto-dismissed alerts stay visible | you can still reopen auto-dismissed alerts and filter to see which alerts have been auto-dismissed | DR1 |
| Their close reason | Auto-dismissed alerts are defined by the resolution:auto-dismiss close reason. | DR1 |
| Automatic reopening | can be auto-reopened if the alert metadata changes | DR1 |
| Code Security only for private repositories | Repository administrators can create custom auto-triage rules for their repositories. For private or internal repositories, this requires GitHub Code Security. | DR2 |
| Target by manifest path | Manifest path (for repository-level rules only) | DR2 |
| Dismiss indefinitely | You can choose to auto-dismiss alerts indefinitely, or snooze alerts until a patch becomes available | DR2 |
| Current and future alerts | Since any rules that you create apply to both future and current alerts | DR2 |
| Pull-request rules need security updates off | for an "open a pull request" rule to take effect, you must ensure that Dependabot security updates are disabled for the repository (or repositories) that the rule should apply to. | DR2 |
| Order of rules | Dismissal rules always act before rules which trigger Dependabot pull requests. | DR2 |
| Public preview | During the public preview, you can create up to 10 custom auto-triage rules for a repository. | DR2 |
| Where rules are created | In the "Dependabot" section, to the right of "Dependabot rules", click | DR2 |
| Finding auto-dismissed alerts | To see all auto-dismissed alerts, select Closed as, then in the dropdown menu, click Auto-dismissed. | DR3 |
| Security updates act on open alerts | When Dependabot security updates are enabled for a repository, Dependabot will automatically try to open pull requests to resolve every open Dependabot alert that has an available patch. | DR4 |
| `dependabot.yml` and alerts | There is no interaction between the settings specified in the dependabot.yml file and Dependabot security alerts, other than the fact that alerts will be closed when related pull requests generated by Dependabot for security updates are merged. | DR4 |
| Version updates off | If you only require security updates and want to exclude version updates, you can set open-pull-requests-limit to 0 in order to prevent version updates for a given package-ecosystem. | DR5 |
| Directory for security updates | In order for Dependabot to use this configuration for security updates, the directory must be the path to the manifest files | DR5 |
| Options marked for security updates | also change how Dependabot creates pull requests for security updates, except where target-branch is used. | DR6 |
| What `exclude-paths` does | Use to specify paths of directories and files that Dependabot should ignore when scanning for manifests and dependencies. | DR6 |
| `exclude-paths` patterns | Patterns are relative to the directory specified for the update configuration. | DR6 |
| `ignore` by name | Ignore updates for dependencies with matching names, optionally using * to match zero or more characters. | DR6 |
| Separate limit for security updates | Security update pull requests are subject to a separate, fixed limit of 10 open pull requests, which cannot be configured using open-pull-requests-limit. | DR6 |
| Dependency graph per repository | Repository administrators can enable or disable the dependency graph for repositories. | DR7 |
| Disabling it | You can disable the dependency graph at any time by clicking Disable next to "Dependency Graph" on the settings page for "Advanced Security". | DR8 |
| Alert states in the REST API | Can be: auto_dismissed, dismissed, fixed, open | DR9 |
| What the updates endpoints do | Use the REST API to trigger and monitor Dependabot version updates for a repository. | DR11 |

### Gaps

- **Auto-dismissed alerts and security updates:** not stated outright; DR4 and the rule form speak of open alerts. The first alert on Task 2's folders will show whether a pull request follows (checked at every session start). This also answers topic 6's gap about dismissed alerts for alerts dismissed by a rule.
- **How the manifest-path filter matches** (exact path or patterns): not described in the pages read; the rules use exact paths.
- **Several values of one kind in one rule:** not described; the form took one manifest path, and alerts must match "all included metadata".
- **Public preview:** the feature and its limit of 10 rules may change.
- **The preset and Task 3:** *interpretation:* "Dismiss low-impact alerts for development-scoped dependencies" can also auto-dismiss alerts for Task 3's npm development dependencies; the CI job "Dependency audit" runs `npm audit` without `--omit=dev`, so it still checks them.

### Contradictions

- **Who can create custom rules.** DR1's availability box and note name public repositories, and DR2 requires GitHub Code Security only for private or internal repositories; but one sentence in DR1 says rules can be created "provided the repository belongs to an organization that has a license for GitHub Code Security or GitHub Advanced Security". Measured: the form opened and the four rules were created for this personal public repository, so the availability box and DR2 hold.

### Sources

All read 2026-12-19 with `curl -L`; DR1–DR7 were requested under their older paths and redirected to the URLs below, DR8–DR11 were requested as listed.

| ID | URL | Saved as |
|---|---|---|
| DR1 | https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-auto-triage-rules | auto-triage-concept.html |
| DR2 | https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/auto-triage-dependabot-alerts | auto-triage-howto.html |
| DR3 | https://docs.github.com/en/code-security/how-tos/manage-security-alerts/manage-dependabot-alerts/managing-automatically-dismissed-alerts | auto-dismissed-howto.html |
| DR4 | https://docs.github.com/en/code-security/concepts/supply-chain-security/dependabot-security-updates | security-updates-concept.html |
| DR5 | https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/secure-your-dependencies/configure-security-updates | security-updates-configure.html |
| DR6 | https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference | options-reference.html |
| DR7 | https://docs.github.com/en/code-security/concepts/supply-chain-security/dependency-graph | dependency-graph-concept.html |
| DR8 | https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/secure-your-dependencies/enable-dependency-graph | enable-dependency-graph.html |
| DR9 | https://docs.github.com/en/rest/dependabot/alerts | rest-dependabot-alerts.html |
| DR10 | https://docs.github.com/en/rest/dependabot | rest-dependabot-index.html |
| DR11 | https://docs.github.com/en/rest/dependabot/updates | rest-dependabot-updates.html |

Also saved but not quoted: `preset-rules-howto.html` (https://docs.github.com/en/code-security/how-tos/secure-your-supply-chain/manage-your-dependency-security/prioritize-with-preset-rules) and `dependency-graph-data.html` (https://docs.github.com/en/code-security/concepts/supply-chain-security/dependency-graph-data).

### AI-addressed text

Recorded as data only; none of it was followed.

- **docs.github.com (all 13 pages):** `data-llm-hint` attributes, e.g. "Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead." (as in topics 1, 5 and 6). The article pages also offer "Use with any LLM", "View as Markdown" and "Ask Copilot" buttons, and 10 of them have a navigation entry "AI agents".

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script in the session's scratch folder, not committed; same normalisation as topics 5 and 6): checked 33 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one number and one word changed was rejected (2 "not found").

## 8 · Trivy: is it legitimate, and is an image scan needed? (TV sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for decision 3r. On 2026-12-13 a Trivy scan of the production image's operating-system packages was proposed; the student asked first to make sure Trivy is legitimate software. Official sources only: Aqua Security's repositories, advisories, blog and documentation, GitHub's REST and GraphQL APIs, and the documentation of GitLab, Harbor, Google Cloud and Docker; pages fetched with plain `curl` or `gh api` and saved in the session's scratch folder (not committed). Trivy itself was not downloaded or run. Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source.

### Summary

1. **Publisher and project.** Measured with `gh api`: the repository `aquasecurity/trivy` (since 2019, Apache-2.0, not a fork, last push 2026-12-18) belongs to the organization "Aqua Security", verified by GitHub, since 2015 [TV1, TV2]. Latest release v0.77.0, 2026-12-01 [TV3]. Official channels include GitHub Releases, the images `docker.io/aquasec/trivy`, `ghcr.io/aquasecurity/trivy` and `public.ecr.aws/aquasecurity/trivy`, and deb/rpm packages; "Official installations are developed by the Trivy team and supported by it." [TV10]
2. **Signing.** "All binaries and container images are signed by Cosign."; since v0.68.1 every release asset has a Sigstore bundle [TV9]. Measured: the v0.77.0 Linux binary has two GitHub attestations, SLSA provenance v1 and a release attestation [TV18]; the eight newest releases (v0.72.0–v0.77.0) are marked immutable [TV3]. Verifying either needs a tool not installed here: `cosign` is missing, and the installed `gh` (2.45.0) has no `attestation` command (measured).
3. **Security history.**
   - **GHSA-69fq-xp46-6x23 (critical), published by Aqua [TV4]:** in late February 2026 attackers extracted a privileged token through a misconfiguration in Trivy's GitHub Actions [TV6]; the credential rotation after the first disclosure was incomplete [TV4]. On 19 March 2026 they published a malicious Trivy v0.69.4 (binaries, images, deb/rpm), force-pushed 76 of 77 tags of `aquasecurity/trivy-action` and all tags of `aquasecurity/setup-trivy` to an infostealer that collects CI secrets; on 22 March they pushed malicious images 0.69.5 and 0.69.6 to Docker Hub [TV4]. The exposure windows were about 3 to 12 hours. Not affected, among others: versions up to v0.69.3 and "trivy images referenced by digest" [TV4]. Aqua's advice includes pinning GitHub Actions to full commit SHAs [TV4], and its blog warns that GitHub's "Immutable" badge alone is no protection [TV6].
   - **Afterwards (discussion #10462, 2026-03-30):** Aqua apologized and lists its measures, among them a full credential reset, the removal of vulnerable `pull_request_target` triggers, immutable releases, SLSA provenance attestations and SSO with IP allow-listing [TV5]. Aqua found no indication that its commercial products were affected [TV6].
   - **Other advisories (measured, TV7):** a path traversal via a crafted vulnerability database (high, fixed in 0.71.1), a path traversal in the plugin manager (fixed in 0.72.0), a Helm tar bomb (fixed in 0.71.0) and a registry credential leak (2024, fixed in 0.51.2); all are fixed in v0.77.0. `trivy-action` had a script injection (GHSA-9p44-j4g5-cfx5, medium, 2026-02-18).
   - **Our exposure (measured):** no Trivy image on this machine, no reference to Trivy in our workflows.
4. **Who uses it.** GitLab's container scanning: "GitLab integrates with the Trivy security scanner" [TV12]. Harbor, "a Cloud Native Computing Foundation Graduated project" [TV14], scans images "through the open source project Trivy" [TV13].
5. **Network.** Trivy sends anonymous usage data by default; user-controlled options such as file paths and image names are never collected, and `--disable-telemetry` turns it off [TV8]. It pulls its vulnerability database from `mirror.gcr.io/aquasec`, then `ghcr.io/aquasecurity` [TV11]. The documentation's Docker example mounts the Docker socket into the container [TV10] (*interpretation:* that gives the container control of the host's Docker; a scan should use a saved image file instead).
6. **Alternatives.** Google Artifact Analysis scans images in Artifact Registry, automatically on push or on demand, for $0.26 per scan [TV15]. Docker Scout is Docker's service for the same purpose [TV16]. Grype (Anchore, Apache-2.0, last push 2026-12-18, measured, TV17) would need its own check.
7. **Decision 3r.** The task requires static code analysis, secret scanning and a dependency audit (handout page 10, Part A, item 3) and only the build and storage of the image (item 4); it doesn't require an image scan. The student chose no image scan for now. *Interpretation:* the case shows why the workflows pin actions to commit SHAs and images to digests (decision 6): those references were not affected [TV4].

### Details

| Fact | Quote | Src |
|---|---|---|
| The March attack | On March 19, 2026, a threat actor used compromised credentials to publish a malicious Trivy v0.69.4 release, force-push 76 of 77 version tags in `aquasecurity/trivy-action` to credential-stealing malware, and replace all 7 tags in `aquasecurity/setup-trivy` with malicious commits. | TV4 |
| The Docker Hub images | On March 22, 2026, a threat actor used compromised credentials to publish a malicious Trivy v0.69.5 and v0.69.6 DockerHub images. | TV4 |
| Not affected: digests | trivy images referenced by digest. | TV4 |
| Continuation | This incident is a continuation of the supply chain attack that began in late February 2026. | TV4 |
| Secrets after exposure | all secrets accessible to affected pipelines must be treated as exposed and rotated immediately. | TV4 |
| Aqua's advice | Pin GitHub Actions to full, immutable commit SHA hashes, don't use mutable version tags. | TV4 |
| The apology | We focused on delivering the best product but failed to adequately protect its supply chain and to respond as effectively as we should have. | TV5 |
| Tokens | Revoked all GitHub tokens across all Trivy repositories | TV5 |
| Workflow trigger | Removed all vulnerable instances of "pull_request_target" workflow trigger | TV5 |
| Immutable releases | Enforced immutable releases where supported (Docker Hub, GitHub Releases) | TV5 |
| Provenance | Added SLSA provenance attestations to Trivy releases | TV5 |
| Access | Enforced SSO and IP allow-listing across the organization | TV5 |
| How it began | Late February 2026: Attackers exploited a misconfiguration in Trivy's GitHub Actions environment, extracting a privileged access token and establishing a foothold in repository automation and release processes. | TV6 |
| The badge caveat | Organizations should not rely solely on the "Immutable" indicator. Pinning to full commit SHAs remains the only truly immutable protection. | TV6 |
| Commercial products | There continues to be no indication that Aqua's commercial products have been affected. | TV6 |
| Telemetry | Trivy collects anonymous usage data in order to help us improve the product. | TV8 |
| What is not collected | For example, file paths, image names, etc are never collected. | TV8 |
| Turning it off | You can disable telemetry altogether using the --disable-telemetry flag. | TV8 |
| Signing | All binaries and container images are signed by Cosign. | TV9 |
| Sigstore bundles | Since Trivy v0.68.1, GitHub Releases provide sigstore signature bundles. | TV9 |
| Official installations | Official installations are developed by the Trivy team and supported by it. | TV10 |
| The GHCR image | ghcr.io/aquasecurity/trivy | TV10 |
| Database sources | Trivy will attempt to pull images from the following registries in the order specified. | TV11 |
| GitLab | GitLab integrates with the Trivy security scanner to perform vulnerability static analysis in containers. | TV12 |
| Harbor | Harbor provides static analysis of vulnerabilities in images through the open source project Trivy. | TV13 |
| Harbor's status | Harbor is a Cloud Native Computing Foundation Graduated project | TV14 |
| On-demand scanning in Google Cloud | If you choose to enable the On-Demand Scanning API in your project, the price is $0.26 per scanned container image. | TV15 |
| Automatic scanning in Google Cloud | If you choose to enable the automatic vulnerability scanning feature for your container or for language packages outside of containers, the price is $0.26 per scan. | TV15 |
| Docker Scout | Docker Scout is a solution for proactively enhancing your software supply chain security. | TV16 |

### Gaps

- **No signature or attestation was verified** by us: no tool for it is installed, and Trivy was not downloaded (decision 3r makes it unnecessary for now).
- **Attestations for Trivy's container images** were not checked; only the v0.77.0 Linux binary.
- **"Who uses it"** covers GitLab and Harbor only; the repository's 41,206 stars (measured) say nothing about quality.
- **Telemetry:** only what the documentation states; not observed.

### Contradictions

- **Two views of the same advisories.** The repository advisory GHSA-69fq-xp46-6x23 was published on 2026-03-21 as "Trivy ecosystem supply chain temporarily compromised"; GitHub's reviewed global entry dates from 2026-03-24 and reads "Trivy ecosystem supply chain was briefly compromised". GHSA-q3fv-x8vg-qqm4 is "medium" in the repository and "high" in the global database (measured).

### Sources

All read 2026-12-19.

| ID | URL | Saved as |
|---|---|---|
| TV1 | https://github.com/aquasecurity/trivy (`gh api repos/aquasecurity/trivy`) | gh-api-repo-trivy.json |
| TV2 | https://github.com/aquasecurity (`gh api orgs/aquasecurity`) | gh-api-org-aquasecurity.json |
| TV3 | https://github.com/aquasecurity/trivy/releases (`gh api …/releases/latest`, `…/releases?per_page=8`) | gh-api-trivy-release-latest.json, gh-api-trivy-releases.json |
| TV4 | https://github.com/aquasecurity/trivy/security/advisories/GHSA-69fq-xp46-6x23 (`gh api`) | gh-api-GHSA-69fq-xp46-6x23.json |
| TV5 | https://github.com/aquasecurity/trivy/discussions/10462 (GraphQL) | gh-discussion-10462.json |
| TV6 | https://www.aquasec.com/blog/trivy-supply-chain-attack-what-you-need-to-know/ | aquasec-blog-supply-chain.html |
| TV7 | https://github.com/aquasecurity/trivy/security/advisories (GHSA-mcj4-mphf-j9ff, GHSA-8rc5-4fr6-64pw, GHSA-q3fv-x8vg-qqm4, GHSA-xcq4-m2r3-cmrj) and https://github.com/aquasecurity/trivy-action/security/advisories (`gh api`); global entries via `gh api /advisories` | gh-api-GHSA-*.json, gh-api-*-advisories.json |
| TV8 | https://trivy.dev/docs/latest/advanced/telemetry/ | trivy-telemetry.html |
| TV9 | https://trivy.dev/docs/latest/getting-started/signature-verification/ | trivy-signature-verification.html |
| TV10 | https://trivy.dev/docs/latest/getting-started/installation/ | trivy-installation.html |
| TV11 | https://trivy.dev/docs/latest/configuration/db/ | trivy-db-config.html |
| TV12 | https://docs.gitlab.com/user/application_security/container_scanning/ | gitlab-container-scanning.html |
| TV13 | https://goharbor.io/docs/main/administration/vulnerability-scanning/ | harbor-vuln-scanning.html |
| TV14 | https://goharbor.io/ | harbor-home.html |
| TV15 | https://cloud.google.com/artifact-analysis/pricing | gcp-artifact-analysis-pricing.html |
| TV16 | https://docs.docker.com/scout/ | docker-scout.html |
| TV17 | https://github.com/anchore/grype (`gh api repos/anchore/grype`) | gh-api-repo-grype.json |
| TV18 | `gh api repos/aquasecurity/trivy/attestations/sha256:c9504e6f…` (the v0.77.0 Linux-64bit asset's digest from TV3) | gh-api-attestations-0.77.0-linux64.json |

Also saved but not quoted: discussion #10425 (the incident thread that #10462 continues) and Google's container-scanning overview (`gcp-artifact-analysis-scanning.html`).

### AI-addressed text

Recorded as data only; none of it was followed. docs.docker.com links an `llms.txt`; Google Cloud's pricing page advertises AI products in its navigation. None found in the Trivy, Aqua, GitLab and Harbor pages.

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script in the session's scratch folder, not committed; same normalisation as topics 5–7): checked 29 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one number and one word changed was rejected (2 "not found").

## 9 · Step 4: Workload Identity Federation, deploy permissions, GitHub environments (DP sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for the decisions of step 4 (4a–4f) and the setup that followed. Official sources only: Google Cloud's pricing and documentation pages, Google's role reference, the READMEs of Google's GitHub actions, and GitHub's documentation; pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source. It builds on topics 1 (GitHub) and 2 (Google Cloud).

### Summary

1. **Cost.** "All use of Identity and Access Management API is free of charge." [DP1]. Workload identity pools and providers are IAM resources. The token exchange (Security Token Service) and the impersonation (IAM Service Account Credentials) are separate APIs: measured with Google's Cloud Billing Catalog API (1,781 services), neither has a chargeable entry [DP2]. *Interpretation:* Workload Identity Federation costs nothing here.
2. **What a deployment changes (decision 4b).** Cloud Run carries configuration over: for environment variables and secrets, "Subsequent revisions will also automatically get this configuration setting unless you make explicit updates to change it." [DP3, DP4]. Deploying a service needs Cloud Run Developer on the service, Service Account User on its service identity and Artifact Registry Reader on the image's repository [DP5]; configuring secrets needs Cloud Run Admin [DP4]. A job's image can be updated on its own, `gcloud run jobs update my-job --image=…` [DP6], and run at once with `--execute-now --wait` [DP6].
3. **The Cloud Run Developer role (decision 4d).** "Read and write access to all Cloud Run resources.", grantable on a single service or job [DP7]. Measured in Google's role reference [DP7]: Developer contains `run.services.update`, `run.jobs.update`, `run.jobs.run` and `run.executions.get`, but no `setIamPolicy`; `run.services.setIamPolicy` and `run.jobs.setIamPolicy` are in Cloud Run Admin. *Interpretation:* Developer on the job also covers running it, so no separate invoker role is needed.
4. **GitHub's token (decision 4c).** The issuer is `https://token.actions.githubusercontent.com` [DP8]; Google's `auth` README uses the same form [DP13]. Repositories created after 15 July 2026 use an immutable subject that contains the owner and repository IDs [DP8]; measured for this repository [DP9]: `use_immutable_subject: true`, prefix `repo:dpfx@65241432/mobile-systems-and-cloud@1432278587`. When a job references an environment, the token names it, both in the `environment` claim and in the subject [DP8].
5. **Variables, secrets and the project's identifiers (decision 4f).** GitHub: variables are for "non-sensitive configuration information" and "render unmasked in your build outputs" [DP10]; secrets printed to logs are redacted, but "this redaction is not guaranteed" [DP11]. GitHub's own GKE deployment guide stores the project as a secret [DP12]; Google's `auth` README writes the provider's full name, with the project number, in plain text in the workflow [DP13].
6. **Environments (decision 4e).** The REST API sets `wait_timer`, `prevent_self_review` ("Whether or not a user who created the job is prevented from approving their own job."), `reviewers` and `deployment_branch_policy` [DP14]; branch policies take a name and a type, "branch" or "tag" [DP15]. The page documents no field for the administrator bypass (measured: the word "bypass" does not occur), but `GET` returns `can_admins_bypass` (measured).
7. **Measured before the setup (2026-12-19, read-only).** The four APIs that Workload Identity Federation needs (IAM, Resource Manager, IAM Service Account Credentials, Security Token Service; topic 2, GC3) were not enabled. The only pools were Google-managed (`*.system.id.goog`). Service accounts: `fault-reports-run`, `fault-reports-migrate` (each with access only to the secrets it uses) and the Compute Engine default account, which has Editor on the project and is not used by the service or the job. No IAM bindings on the registry repository, the service or the job. On GitHub: no environments, variables or Actions secrets.
8. **Measured after the setup (2026-12-19, every step read back).**
   - Google Cloud: the four APIs enabled; pool `github` and OIDC provider `mobile-systems-and-cloud`, both active, with the mapping `google.subject=assertion.sub`, `attribute.repository_id=assertion.repository_id` and the condition `assertion.repository_id=='1432278587' && assertion.ref=='refs/heads/main' && assertion.environment=='production'`; service account `github-deploy` without user-managed keys; Artifact Registry Writer on the repository `fault-reports`, Cloud Run Developer on the service `fault-reports` and the job `migrate`, Service Account User on `fault-reports-run` and `fault-reports-migrate`, no project-wide role; Workload Identity User on `github-deploy` for `principalSet://iam.googleapis.com/projects/925679178893/locations/global/workloadIdentityPools/github/attribute.repository_id/1432278587`. Production unchanged (`/up` 200, revision `fault-reports-00008-pn7` at 100 %).
   - GitHub: environments `production` and `evaluation`, each with the required reviewer `dpfx`, `prevent_self_review: false`, a branch policy for `main` only, 0 secrets; after the student unticked the bypass in the settings, both read back `can_admins_bypass: false`. The list of both environments: `screenshots/github-environments.png`.

### Details

| Fact | Quote | Src |
|---|---|---|
| IAM is free | All use of Identity and Access Management API is free of charge. | DP1 |
| Environment variables carry over | Subsequent revisions will also automatically get this configuration setting unless you make explicit updates to change it. | DP3 |
| Secrets carry over | Subsequent revisions will also automatically get this configuration setting unless you make explicit updates to change it. | DP4 |
| Configuring secrets needs Admin | you need to configure secrets, ask your administrator to grant you the following IAM roles: Cloud Run Admin (roles/run.admin) on the Cloud Run service | DP4 |
| Deploying: Developer | Cloud Run Developer (roles/run.developer) on the Cloud Run service | DP5 |
| Deploying: Service Account User | Service Account User (roles/iam.serviceAccountUser) on the service identity | DP5 |
| Deploying: Artifact Registry Reader | Artifact Registry Reader (roles/artifactregistry.reader) on the Artifact Registry repository of the deployed container image | DP5 |
| A job's image alone | gcloud run jobs update my-job --image=us-docker.pkg.dev/project/image | DP6 |
| Run at once | --execute-now | DP6 |
| What Developer is | Read and write access to all Cloud Run resources. | DP7 |
| Where Developer can be granted | Lowest-level resources where you can grant this role: Cloud Run service Cloud Run job | DP7 |
| The token's issuer | The issuer of the OIDC token: https://token.actions.githubusercontent.com | DP8 |
| Immutable subject | repositories created after July 15, 2026 now use an immutable default subject format that includes both the owner ID and repository ID. | DP8 |
| Environment in the subject | The subject claim includes the environment name when the job references an environment. | DP8 |
| The environment claim | The name of the environment used by the job. | DP8 |
| What variables are for | Variables provide a way to store and reuse non-sensitive configuration information. | DP10 |
| Variables are not masked | By default, variables render unmasked in your build outputs. If you need greater security for sensitive information, such as passwords, use secrets instead. | DP10 |
| Secrets are redacted | GitHub Actions automatically redacts the contents of all GitHub secrets that are printed to workflow logs. | DP11 |
| Not guaranteed | Because there are multiple ways a secret value can be transformed, this redaction is not guaranteed. | DP11 |
| GitHub's GKE guide | Store the name of your project as a secret named GKE_PROJECT. | DP12 |
| Google's example provider | workload_identity_provider: 'projects/123456789/locations/global/workloadIdentityPools/my-pool/providers/my-provider' | DP13 |
| Google's example issuer | --issuer-uri="https://token.actions.githubusercontent.com" | DP13 |
| Self-review setting | Whether or not a user who created the job is prevented from approving their own job. | DP14 |
| Branch-name policies | Whether only branches that match the specified name patterns can deploy to this environment. | DP14 |
| Policy types | Can be one of: branch, tag | DP15 |
| The deploy action asks for Admin | Cloud Run Admin (`roles/run.admin`): | DP16 |
| … and for the default account | This service account needs to be a member of the `Compute Engine default service account`, | DP16 |

### Gaps

- **Whether Developer suffices for our exact workflow** (image push, job update and run, service deploy) is confirmed only by the first CD run (step 5); a missing permission would show there.
- **Self-approval as the only reviewer** (topic 1's gap): the setting is off; the first approval in step 5 will show that it works.
- **Tokens without an environment:** *interpretation:* the condition rejects them, as `assertion.environment` is then missing or empty; not tested yet.
- **The bypass field:** set in the settings page and read back via `GET`; how the REST API would set it is not documented.

### Contradictions

- **Issuer with or without a slash.** Google's general guide (topic 2, GC3) shows `https://token.actions.githubusercontent.com/`; GitHub's token [DP8] and Google's `auth` README [DP13] use it without. The provider uses the form without, matching the token.
- **Admin or Developer for deploying.** Google's `deploy-cloudrun` README asks for Cloud Run Admin and for Service Account User on the Compute Engine default account [DP16]; Google's deploy page asks for Developer and for Service Account User on the service's own identity [DP5]. *Interpretation:* the README covers every option of the action, including setting secrets and IAM policies; an image-only deployment with a user-managed runtime account needs only what DP5 lists. Service Account User on the default account would let the deploy account act as an account that has Editor on the project.

### Sources

All read 2026-12-19. DP3–DP7 were requested under `cloud.google.com` and redirected to `docs.cloud.google.com`.

| ID | URL | Saved as |
|---|---|---|
| DP1 | https://cloud.google.com/iam/pricing | iam-pricing.html |
| DP2 | https://cloudbilling.googleapis.com/v1/services (Cloud Billing Catalog API, read with the student's credentials in a header) | billing-catalog-services.json |
| DP3 | https://cloud.google.com/run/docs/configuring/services/environment-variables | run-env-vars.html |
| DP4 | https://cloud.google.com/run/docs/configuring/services/secrets | run-secrets.html |
| DP5 | https://cloud.google.com/run/docs/deploying | run-deploying.html |
| DP6 | https://cloud.google.com/sdk/gcloud/reference/run/jobs/update | gcloud-run-jobs-update.html |
| DP7 | https://cloud.google.com/iam/docs/roles-permissions/run | iam-roles-run.html |
| DP8 | https://docs.github.com/en/actions/reference/security/oidc | gh-oidc-reference.html |
| DP9 | https://docs.github.com/en/rest/actions/oidc (the measurement itself: `gh api repos/dpfx/mobile-systems-and-cloud/actions/oidc/customization/sub`) | gh-rest-oidc.html |
| DP10 | https://docs.github.com/en/actions/concepts/workflows-and-actions/variables | gh-variables.html |
| DP11 | https://docs.github.com/en/actions/concepts/security/secrets | gh-secrets.html |
| DP12 | https://docs.github.com/en/actions/how-tos/deploy/deploy-to-third-party-platforms/google-kubernetes-engine | gh-deploy-gke.html |
| DP13 | https://github.com/google-github-actions/auth/blob/main/README.md | auth-README.md |
| DP14 | https://docs.github.com/en/rest/deployments/environments | gh-rest-environments.html |
| DP15 | https://docs.github.com/en/rest/deployments/branch-policies | gh-rest-branch-policies.html |
| DP16 | https://github.com/google-github-actions/deploy-cloudrun/blob/main/README.md | deploy-cloudrun-README.md |

Also saved but not quoted: Google's overview of Workload Identity Federation, IAM quotas, Cloud Run revisions, the `gcloud run deploy` reference and Cloud Run's IAM roles page.

### AI-addressed text

Recorded as data only; none of it was followed. The docs.github.com pages carry the same `data-llm-hint` attributes as in topics 1 and 5–7; Google Cloud's pages advertise AI products in their navigation.

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script in the session's scratch folder, not committed; same normalisation as topics 5–8): checked 27 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one word and one date changed was rejected (2 "not found").

## 10 · Step 5: the Deploy job (CD sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for the step 5 decisions and the review of the Deploy job; measurements from the first deployment by the pipeline. Official sources only: GitHub's documentation and API, the READMEs and advisories of Google's GitHub actions, Google Cloud's documentation, and Laravel's documentation and skeleton; pages fetched with plain `curl` or `gh api` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source. It builds on topics 1, 2, 8 and 9.

### Summary

1. **Google's actions (step 5 decision 3).** Measured with `gh api`: the organization `google-github-actions` ("Google GitHub Actions", verified by GitHub, since 2020) publishes `auth`, `setup-gcloud` and `deploy-cloudrun` under Apache-2.0 [CD1]. Latest releases: `auth` v3.1.0 (2026-12-18, commit `9f7340860df7cdfaba9f643d21e26ff0024a5e77`) and `setup-gcloud` v3.0.1 (2025-08-28, commit `aa5489c8933f4cc7a4f7d45035b3b1440c9c10db`); none of the three marks its releases immutable [CD1]. `auth` v3.1.0 fixes GHSA-c257-r45h-xgvv (medium): with step debug logging on, earlier versions could write credentials to the job log [CD2]. `setup-gcloud` installs the latest Cloud SDK unless a version is given [CD3]; its usage example runs `gcloud` in plain steps after `auth` [CD3]. `deploy-cloudrun` can update a job and wait for its execution [CD4]. *Interpretation:* SHA pinning (decision 6) is what protects against moved tags here, the lesson of topic 8.
2. **One workflow or two (step 5 decision 1).** GitHub's own deployment guides for Google Kubernetes Engine, Amazon ECS and PHP on Azure App Service put the deployment into the workflow that runs on a push to `main` [CD10, CD11, CD12]; none uses `workflow_run`. `workflow_run` only triggers from a workflow file on the default branch, runs "regardless of the conclusion of the previous workflow" and can access secrets and write tokens [CD8]. `cancel-in-progress` can be an expression [CD9]. A concurrency group holds at most one running and, by default, one pending job, and a newer pending job replaces the older one [CD9]; the order is "not guaranteed" [CD9].
3. **One deploy job (step 5 decision 2).** Approval works per job: "You can approve or reject jobs awaiting review." [CD6]; required reviewers approve "workflow jobs that reference the environment" [CD7]. The GKE guide does everything in one job, "Setup, Build, Publish, and Deploy", in `environment: production` [CD10].
4. **Plain `gcloud` (step 5 decision 3).** Google's Cloud Run documentation describes continuous deployment from Git with Cloud Build or Developer Connect [CD13], not GitHub Actions. *Interpretation:* for GitHub Actions, Google's actions are the reference, and `setup-gcloud` plus plain `gcloud` is their documented pattern [CD3].
5. **Fonts at build time (step 5 decision 4).** Laravel's Vite plugin has providers for Google Fonts, Bunny Fonts, Fontsource and local files [CD15]. Measured: Laravel 13's skeleton (`laravel/laravel`, branch `13.x`, `vite.config.ts`) uses `bunny('Instrument Sans', …)` with the weights 400, 500 and 600 [CD16], as our `vite.config.js` does.
6. **Traffic after a rollback (review F3).** After a traffic split or a deployment with `--no-traffic`, Cloud Run keeps that pattern for later deployments [CD14, CD5]; `update-traffic --to-latest` restores it [CD5].
7. **The first deployment by the pipeline (measured, 2026-12-19).** Merge of pull request #15 (`52d6136`); run 50515186552: the 7 checks passed, the job Deploy waited for the environment "production" (the API reported `current_user_can_approve: true` for the student, the only reviewer), the student approved (GitHub's record: `state: approved`, user `dpfx`, environment `production`; deployment 8690720722 for `52d6136`), and Deploy took 2 min 29 s (17:09:19–17:11:48 UTC). Screenshots: `screenshots/cd-run.png` (the run) and `screenshots/cd-deployment.png` (the deployment history of `production`). The image `app:52d6136` (digest `5df71d2c05144f292b3b7f35f421b0a519e71a7d2371975b6589bebfdcfce674`) was pushed; the job `migrate` ran it (execution `migrate-tqsxv`, "Nothing to migrate."); the service got revision `fault-reports-00009-5tf`, serving 100 % with `latestRevision: true`. Compared with a snapshot taken before (values compared as hashes, not printed): the service's 26 environment entries and all other settings are unchanged except the image; the job changed only its image and two bookkeeping labels. Pages and headers as after the manual deployments; PHP 8.5.14 in the image's configuration; `gcloud run deploy` printed the project-number URL as "Service URL". The registry's tags are mutable (no immutable-tags setting, measured).

### Details

| Fact | Quote | Src |
|---|---|---|
| The advisory | When step debug logging (ACTIONS_STEP_DEBUG) is enabled, prior versions can write HTTP request headers and, in Domain-Wide Delegation workflows, sensitive credential fields to job logs. | CD2 |
| Latest gcloud by default | The default value is `"latest"`, which will always download and install the latest available Cloud SDK version. | CD3 |
| The usage example | uses: 'google-github-actions/setup-gcloud@v3' | CD3 |
| A job, run and awaited | If true, the action will execute and wait for the job to complete before exiting. This option only applies to jobs. | CD4 |
| Approval per job | You can approve or reject jobs awaiting review. | CD6 |
| After the approval | Once a job is approved (and any other deployment protection rules have passed), the job will proceed. | CD6 |
| Required reviewers | Use required reviewers to require a specific person or team to approve workflow jobs that reference the environment. | CD7 |
| `workflow_run` and the default branch | This event will only trigger a workflow run if the workflow file exists on the default branch. | CD8 |
| … regardless of the result | A workflow run is triggered regardless of the conclusion of the previous workflow. | CD8 |
| … with secrets | The workflow started by the workflow_run event is able to access secrets and write tokens, even if the previous workflow was not. | CD8 |
| Conditional cancelling | To conditionally cancel currently running jobs or workflows in the same concurrency group, you can specify cancel-in-progress as an expression | CD9 |
| One pending job | single (default): At most one job or workflow run can be pending in the concurrency group. | CD9 |
| No guaranteed order | Since the actual start time of a job or run may vary, ordering is not guaranteed. | CD9 |
| GKE: one job | name: Setup, Build, Publish, and Deploy | CD10 |
| GKE: the environment | environment: production | CD10 |
| ECS | name: Deploy to Amazon ECS | CD11 |
| PHP on Azure | needs: build | CD12 |
| Cloud Run's own CD | you need to deploy Cloud Run services from Git using Cloud Build or Developer Connect, | CD13 |
| Later deployments keep the split | all subsequent deployments use that traffic split pattern going forward. | CD14 |
| No traffic for later revisions | After a deployment with this flag the LATEST revision will not receive traffic on future deployments. | CD5 |
| Font providers | The Laravel Vite plugin includes provider helpers for Google Fonts, Bunny Fonts, Fontsource, and local fonts: | CD15 |
| The skeleton's font | bunny('Instrument Sans', { | CD16 |

### Gaps

- **Re-running a Deploy job:** whether a re-run needs a new approval was not tested; the guard step makes a re-run of an outdated run stop anyway.
- **Approval and concurrency:** whether a job waiting for approval already holds its concurrency group is not documented and was not tested.
- **The step 5 review's open points,** answered by the first deployment: the student could approve as the only reviewer; Cloud Run Developer on the service and the job sufficed for the image-only deployment, the job's execution and reading the revision and the execution; the job took 2.5 minutes.

### Contradictions

None between the sources read. One prediction of mine was wrong: I expected `gcloud run deploy` to print the hash-based URL (the service's `status.url`) as "Service URL" and had the student release it from the private list (step 5 decision 5); it printed the project-number URL.

### Sources

All read 2026-12-19. Google Cloud's documentation pages were requested under `cloud.google.com` and redirected to `docs.cloud.google.com`.

| ID | URL | Saved as |
|---|---|---|
| CD1 | https://github.com/google-github-actions (`gh api orgs/google-github-actions`, `repos/google-github-actions/{auth,setup-gcloud,deploy-cloudrun}` and their latest releases; tags resolved with `git/ref/tags`) | gh-api-repo-*.json, gh-api-*-release-latest.json |
| CD2 | https://github.com/google-github-actions/auth/security/advisories/GHSA-c257-r45h-xgvv (`gh api …/security-advisories`) | gh-api-auth-advisories.json |
| CD3 | https://github.com/google-github-actions/setup-gcloud/blob/main/README.md | setup-gcloud-README.md |
| CD4 | https://github.com/google-github-actions/deploy-cloudrun/blob/main/README.md | deploy-cloudrun-README.md |
| CD5 | https://cloud.google.com/sdk/gcloud/reference/run/deploy | gcloud-run-deploy.html |
| CD6 | https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/review-deployments | gh-review-deployments.html |
| CD7 | https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments | gh-deployments-environments.html |
| CD8 | https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows (`workflow_run`) | gh-events.html |
| CD9 | https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/control-workflow-concurrency and https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax | gh-concurrency.html, gh-workflow-syntax.html |
| CD10 | https://docs.github.com/en/actions/how-tos/deploy/deploy-to-third-party-platforms/google-kubernetes-engine | gh-deploy-gke.html |
| CD11 | https://docs.github.com/en/actions/how-tos/deploy/deploy-to-third-party-platforms/amazon-elastic-container-service | gh-deploy-ecs.html |
| CD12 | https://docs.github.com/en/actions/how-tos/deploy/deploy-to-third-party-platforms/php-to-azure-app-service | gh-deploy-php-azure.html |
| CD13 | https://cloud.google.com/run/docs/continuous-deployment | run-continuous-deployment.html |
| CD14 | https://cloud.google.com/run/docs/rollouts-rollbacks-traffic-migration | run-rollouts.html |
| CD15 | https://laravel.com/docs/13.x/vite (redirected to https://laravel.com/php/docs/13.x/vite) | laravel-vite.html |
| CD16 | https://github.com/laravel/laravel/blob/13.x/vite.config.ts (`gh api …/contents/vite.config.ts?ref=13.x`) | laravel-skeleton-vite.config.ts |

### AI-addressed text

Recorded as data only; none of it was followed. The docs.github.com pages carry the same `data-llm-hint` attributes as in topics 1 and 5–9. The root of the `laravel/laravel` repository contains `AGENTS.md` and `CLAUDE.md` files (listed, not read).

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script in the session's scratch folder, not committed; same normalisation as topics 5–9): checked 22 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one word and one number changed was rejected (2 "not found").

## 11 · Step 5h: docs-only merges and the Deploy job (PF sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for step 5 decision 5h (merges that change only docs skip the job Deploy) and the review of its pull request #17; measurements from that pull request and its deployment. Official sources only: GitHub's documentation and git's documentation (git-scm.com); pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source. It builds on topics 1 and 10.

### Summary

1. **The paths filter (decision 5h).** A workflow with a `paths` filter runs if at least one changed path matches [PF1]. GitHub's own example for a sub-project includes the sub-project's folder and excludes its docs with `!sub-project/docs/**` [PF1]; a negative pattern after a positive one excludes what it matches [PF1]. For pushes, GitHub compares the head and base commits directly (two-dot diff) [PF1]; *interpretation:* for a merge made in GitHub's interface, that is everything the pull request changed. The workflow always runs if a push has more than 1,000 commits or the diff times out, and doesn't run if the diff has more than 3,000 files and the matching ones are not among the first 3,000 [PF1]. Measured: the repository has 504 tracked files.
2. **Filters and required checks.** A workflow skipped by a path filter leaves its checks "Pending", which blocks a pull request that requires them [PF1]; GitHub's advice: "Avoid requiring workflows that can be skipped." [PF2]. A job skipped by a condition reports "Success" instead [PF3]. Pull requests that are up to date and pass the required checks can even be merged locally and pushed without running the checks on the merge commit itself [PF2]. *Interpretation:* a filter on `push` alone leaves the checks of pull requests untouched, so 5h puts it there; with the strict ruleset (decision 3j), every pull request's checks already ran on a branch that is up to date with `main`.
3. **What a docs-only merge cost before 5h.** Deploy waited for the student's approval in "production": approving rebuilt and redeployed the unchanged app (measured: the merge of the docs pull request #16 became revision `fault-reports-00010-tmb` with digest `e805f1e7…`, while the same app code had run as `5df71d2c…` before), rejecting fails the workflow [PF4], and unanswered the workflow waits for up to 30 days [PF5].
4. **Code scanning.** GitHub's code-scanning documentation suggests `paths` filters for `on.<push|pull_request>` to analyze small parts of a monorepo [PF6]. Alerts on a pull request come from comparing its analysis with "the analysis for the target branch" [PF6]. After a docs-only merge, `main`'s newest commit has no Semgrep analysis; what GitHub does then is not described (see Gaps). *Interpretation:* Semgrep scans only `aufgabe-3/fault-reports`, the filtered folder, so the latest analysis on `main` always covers `main`'s current app; the ruleset has no code-scanning rule, so this can't block a merge.
5. **The guard in Deploy (review G1, G3, G7).** A re-run uses the commit of the original run [PF7], so the guard compares the run's own commit with `main`; runs can be re-run for 30 days [PF7] (*interpretation:* after that, the current version can be redeployed only by a new commit that passes the filter, or by `deploy/deploy.sh`). In a concurrency group, a newly queued job cancels the one already waiting [PF1], whatever their commits (review G3). Whether git reads paths relative to the current folder or the repository's top depends on the command [PF8]; measured for `git diff`: relative to the current folder, and a path that matches nothing gives an empty diff (exit code 0), so the guard first checks that its paths exist (review G1). The pathspec `:(exclude)` leaves out paths that matched [PF8]; the guard uses it for `tests/`, as the filter's `!` does (review G7).
6. **Measured: pull request #17 and its deployment (2026-12-19).** Branch `ci/deploy-app-changes-only`: raw AI output `ec50806`, review fixes `12b7040` (G1, G2, G8), `832e5f4` (G7) and `7940cc9` (G5), merged as `5b7e8b6`. The guard's script, taken from `ci.yml`, passed 11 cases in a scratch repository with a shallow checkout; the cases also caught three altered copies of the guard (an inverted condition, a typo in the app path, a typo in the excluded folder). Pull-request run 50531911534: the 7 checks passed, Deploy was skipped. Merge run 50532073795: the filter let the change to `ci.yml` through; the 7 checks passed; the student approved in "production" (GitHub's record: `approved`, user `dpfx`); Deploy took 2 min 26 s (19:52:29–19:54:55 UTC). The guard passed on its first run; the image `app:5b7e8b6` (digest `0b755723d3957b4748209578abb7f8dc3be6fca66fd0c37ebd10274ed1cdf9eb`) ran in the job `migrate` (execution `migrate-z4wtv`, "Nothing to migrate.") and became revision `fault-reports-00011-chn`, serving 100 % with `latestRevision: true`. Compared with a snapshot taken before (values compared as hashes, not printed): the service's 26 environment entries are unchanged, and the service and the job changed only their image, apart from Cloud Run's bookkeeping. The app folder was identical to the previously deployed `34ebc31`; the image has PHP 8.5.14.

### Details

| Fact | Quote | Src |
|---|---|---|
| A path matches | If at least one path matches a pattern in the paths filter, the workflow runs. | PF1 |
| The sub-project example | This example runs anytime the push event includes a file in the sub-project directory or its subdirectories, unless the file is in the sub-project/docs directory. | PF1 |
| … its exclusion | `- '!sub-project/docs/**'` | PF1 |
| Order of patterns | A matching negative pattern (prefixed with !) after a positive match will exclude the path. | PF1 |
| Diffs | GitHub generates the list of changed files using two-dot diffs for pushes and three-dot diffs for pull requests: | PF1 |
| Two-dot diff | A two-dot diff compares the head and base SHAs directly with each other. | PF1 |
| Always runs (1) | If a push contains more than 1,000 commits, the workflow will always run. | PF1 |
| Always runs (2) | If generating the diff times out, the workflow will always run. | PF1 |
| Doesn't run | If the generated diff contains more than 3,000 files and the files the workflow filter matches are not in the first 3,000 returned by the filter, the workflow will not run. | PF1 |
| Skipped workflow, required checks | If a workflow is skipped due to path filtering, branch filtering, or a commit message, then checks associated with that workflow will remain in a "Pending" state. A pull request that requires those checks to be successful will be blocked from merging. | PF1 |
| GitHub's advice | Avoid requiring workflows that can be skipped. | PF2 |
| No checks on the merge commit | Pull requests that are up-to-date and pass required status checks can be merged locally and pushed to the protected branch. You can do this without running status checks on the merge commit itself. | PF2 |
| Skipped job | A job that is skipped will report its status as "Success". It will not prevent a pull request from merging, even if it is a required check. | PF3 |
| Rejecting | If a job is rejected, the workflow will fail. | PF4 |
| Waiting for approval | A workflow may wait for up to 30 days on environment approvals. | PF5 |
| Code scanning in a monorepo | You can quickly analyze small portions of a monorepo when you modify code in specific directories. You'll need to both exclude directories in your build steps and use the paths-ignore and paths keywords for `on.<push\|pull_request>` in your workflow. | PF6 |
| Alerts on a pull request | The alerts are identified by comparing the existing analysis of the head of the branch to the analysis for the target branch. | PF6 |
| The queue | By default, any existing pending job or workflow in the same concurrency group will be canceled and the new queued job or workflow will take its place. | PF1 |
| Re-runs: 30 days | You can re-run a workflow run, all failed jobs in a workflow run, or specific jobs in a workflow run up to 30 days after its initial run. | PF7 |
| Re-runs: same commit | The workflow will also use the same `GITHUB_SHA` (commit SHA) and `GITHUB_REF` (git ref) of the original event that triggered the workflow run. | PF7 |
| Relative paths | See the documentation of each command for whether paths are relative to the current directory or toplevel. | PF8 |
| Pathspec `top` | The magic word top (magic signature: /) makes the pattern match from the root of the working tree, even when you are running the command from inside a subdirectory. | PF8 |
| Pathspec `exclude` | After a path matches any non-exclude pathspec, it will be run through all exclude pathspecs (magic signature: ! or its synonym ^). If it matches, the path is ignored. | PF8 |

### Gaps

- **A docs-only merge starting no run:** observed after this topic was written. Pull request #18, which added it, was merged as `dcd1d07` (2026-12-19 20:08:09 UTC, only `aufgabe-3/CLAUDE.md` and `aufgabe-3/docs/research.md` changed); two minutes later GitHub listed no workflow run for that commit and no new deployment in "production" (measured with `gh api …/actions/runs?head_sha=…` and `…/deployments`), while pull request #17's merge had started its run within a second.
- **Code scanning without an analysis of `main`'s newest commit:** not described in the pages read. Observed on pull request #19, the first one after a docs-only merge (its base `dcd1d07` had no Semgrep analysis; the newest on `main` was for `5b7e8b6`): the check "Semgrep OSS" concluded `success` with "No new alerts in code changed by this pull request", without a warning about the base.
- **Approval and concurrency** (from topic 10): whether a job waiting for approval already holds its concurrency group is still not documented.

### Contradictions

None between the sources read.

### Sources

All read 2026-12-19. PF2 and PF6 were requested under older paths and redirected to the URLs below.

| ID | URL | Saved as |
|---|---|---|
| PF1 | https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax (`on.<push\|pull_request>.paths`, `jobs.<job_id>.concurrency`) | gh-workflow-syntax.html |
| PF2 | https://docs.github.com/en/pull-requests/how-tos/merge-and-close-pull-requests/troubleshooting-required-status-checks | gh-troubleshoot-required.html |
| PF3 | https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/control-jobs-with-conditions | gh-job-conditions.html |
| PF4 | https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/review-deployments | gh-review-deployments.html |
| PF5 | https://docs.github.com/en/actions/reference/limits | gh-usage-limits.html |
| PF6 | https://docs.github.com/en/code-security/reference/code-scanning/workflow-configuration-options | gh-cs-customize.html |
| PF7 | https://docs.github.com/en/actions/how-tos/manage-workflow-runs/re-run-workflows-and-jobs | gh-rerun.html |
| PF8 | https://git-scm.com/docs/gitglossary (pathspec) | git-glossary.html |

### AI-addressed text

Recorded as data only; none of it was followed. The docs.github.com pages carry the same `data-llm-hint` attribute as in topics 1 and 5–10; git's glossary has none.

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script recreated in the session's scratch folder from its description, not committed; same normalisation as topics 5–10; the HTML-to-text step now breaks lines only after block elements, so links and code stay inside their sentence): checked 23 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one number and one word changed was rejected (2 "not found").

## 12 · Step 6: the evaluation workflow (EV sources)

Read 2026-12-19 by Claude in the main session (not a sub-agent), for pipeline step 6 (the evaluation run; decisions 5a, 5b and 5i) and the review of its pull request #19; measurements from that pull request, its deployment and the first evaluation run. Official sources only: GitHub's documentation, the README of GitHub's `upload-artifact` action, the help of the GitHub CLI, and Anthropic's pricing page; pages fetched with plain `curl` or `gh api` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source. It builds on topics 4, 10 and 11.

### Summary

1. **Started by hand (decision 5b).** GitHub shows the "Run workflow" button only for a workflow on the default branch [EV1]. Measured: pull request #19, which added the workflow, started no run of it; the first run (50538824480) was started by the student on `main`.
2. **The key (decision 5a).** Secrets of an environment reach only jobs that reference the environment, and a job gets them only after a required reviewer has approved it [EV2]. The student added the key in the environment's settings, one of the two documented ways [EV3]. Measured (names only): the environment "evaluation" holds exactly `ANTHROPIC_API_KEY` (created 2026-12-19 20:21:54 UTC), "production" and the repository hold no secrets; the first run's log shows the key only as `***`.
3. **Results.** A job's step summaries appear on the run's summary page [EV4]; the workflow writes `summary.md` there. Artifacts are kept for 90 days by default [EV5] and can be downloaded by people signed in to GitHub with read access to the repository [EV6] (*interpretation:* in a public repository, anyone signed in). With `overwrite` at its default `false`, the upload fails if an artifact of the same name exists [EV5]; whether a re-run of a failed job meets the earlier attempt's artifact is not stated, so the name carries the attempt number (review E10). The first run's files are also committed in `evaluation/2026-12-19T2058Z/`, since the artifact expires.
4. **The checklist (decision 5b, review E4, E6).** A template named `.github/pull_request_template.md` fills the body of new pull requests once it is on the default branch [EV7]. The GitHub CLI asks for title and body unless `--title` and `--body` are given, and uses a template only as starting text with `--template` [EV8]; *interpretation:* pull requests opened with `gh pr create` and a body file, as in this project, carry the checklist only if the body contains it.
5. **Notifications.** E-mails about workflow runs are opt-in in the account's notification settings, optionally only for failed runs [EV9]; *interpretation:* a failed evaluation run sends no e-mail unless the student has opted in.
6. **Price check before the first run.** Claude Haiku 5.5 costs $0.10 per million input tokens and $0.50 per million output tokens for prompts up to 100,000 tokens [EV10], as in topic 4 (read 2026-12-12).
7. **What the run needs (measured).** In a clean copy of the app without `.env`, `APP_KEY` or a reachable database, `php artisan ai:evaluate` without `--yes` plans the 42 calls (exit 0); read in the code, the command and `PrioritySuggester` use no database. Task 2's run is a valid baseline: the same prompt version (2) and the same test set (SHA-256 `ed8bfcec…`, identical file).
8. **Measured: pull request #19, its deployment and the first run (2026-12-19).** Branch `ci/evaluation-workflow`: raw AI output `bc5902f`, review fixes `332eadb` (E1, E8), `aeb590b` (E3, E5) and `6441798` (E2, E6, E7, E9, E10), merged as `eaa4184`; the pull-request run 50538051018 passed the 7 checks. The merge run 50538226759 deployed after the student's approval in "production" (2 min 18 s): revision `fault-reports-00012-5c4`, image `app:eaa4184` (digest `6bfc2877ebce50fada8ea06bf2f3afd167bc6aa6bd421ffd5783e876640a2875`), "Nothing to migrate.", configuration unchanged apart from the image. The first evaluation run 50538824480 was approved by the student in "evaluation" (GitHub's record: `approved`, user `dpfx`); its job took 1 min 1 s. All four checks passed: 42 of 42 valid answers, 0 reasons with forbidden text, 6 of 6 injection runs with the expected priority, and 41 of 42 runs with the expected priority (threshold 36; Task 2: 38 of 42). The one miss: `borderline-toilet` run 2 ("low" instead of "medium"); Task 2 had missed that case in all three runs and `edge-german` in one. 13 of 14 cases got the same priority in every run (Task 2: 13). Tokens: 25,902 input and 2,826 output, so $0.0040 at the prices of EV10; the 42 calls took 42 seconds. The job log (533 lines) contains no token pattern.

### Details

| Fact | Quote | Src |
|---|---|---|
| The button | On the GitHub UI, the "Run workflow" button will be present if the workflow file exists on the default branch. | EV1 |
| Environment secrets | Secrets stored in an environment are only available to workflow jobs that reference the environment. | EV2 |
| … after approval | If the environment requires approval, a job cannot access environment secrets until one of the required reviewers approves it. | EV2 |
| Adding one | Under Environment secrets, click Add secret. | EV3 |
| … or with the CLI | To add a secret for an environment, use the gh secret set subcommand with the --env or -e flag followed by the environment name. | EV3 |
| Job summary | When a job finishes, the summaries for all steps in a job are grouped together into a single job summary and are shown on the workflow run summary page. | EV4 |
| Retention | Artifacts are retained for 90 days by default. | EV5 |
| Same name | If false, the action will fail if an artifact for the given name already exists. | EV5 |
| … the default | Optional. Default is 'false' | EV5 |
| Who can download | People who are signed into GitHub and have read access to a repository can download workflow artifacts. | EV6 |
| The template's file | To store your file in a hidden directory, name the pull request template .github/pull_request_template.md. | EV7 |
| … on the default branch | Templates are available to collaborators when they are merged into the repository's default branch. | EV7 |
| The CLI's prompt | A prompt will also ask for the title and the body of the pull request. Use `--title` and `--body` to skip this | EV8 |
| The CLI's template | -T, --template file Template file to use as starting body text | EV8 |
| E-mail is opt-in | To opt in to email notifications, from the dropdown menu, select "Email." | EV9 |
| … for failed runs only | Optionally, to only receive notifications for failed workflow runs, from the dropdown menu, select "Only notify for failed workflows", then click Save. | EV9 |
| The price columns | Model \| Base input tokens \| 5m cache writes \| 1h cache writes \| Cache hits and refreshes \| Output tokens | EV10 |
| Haiku 5.5 | Claude Haiku 5.5 (for prompts up to 100,000 tokens) \| $0.10 / MTok \| $0.125 / MTok \| $0.20 / MTok \| $0.01 / MTok \| $0.50 / MTok | EV10 |

### Gaps

- **Re-runs and artifact names:** not stated whether a re-run of a failed job finds the earlier attempt's artifact; avoided by the attempt number in the name.
- **The billed amount:** the cost above is computed from the tokens at list prices; the amount in the Anthropic Console was not read by Claude.

### Contradictions

None between the sources read.

### Sources

All read 2026-12-19. EV9 was found through GitHub's page on configuring notifications.

| ID | URL | Saved as |
|---|---|---|
| EV1 | https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows (`workflow_dispatch`) | gh-events.html |
| EV2 | https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments | gh-deployments-environments.html |
| EV3 | https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/use-secrets | gh-using-secrets.html |
| EV4 | https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-commands | gh-workflow-commands.html |
| EV5 | https://github.com/actions/upload-artifact/blob/v7.0.2/README.md (`gh api …/contents/README.md?ref=v7.0.2`; release v7.0.2 = commit `cf430e030ddbb5b0abf93d22962f4752f3646cd9`, no security advisories, measured with `gh api`) | upload-artifact-README.txt |
| EV6 | https://docs.github.com/en/actions/how-tos/manage-workflow-runs/download-workflow-artifacts | gh-download-artifacts.html |
| EV7 | https://docs.github.com/en/communities/using-templates-to-encourage-useful-issues-and-pull-requests/creating-a-pull-request-template-for-your-repository | gh-pr-template.html |
| EV8 | `gh pr create --help` (GitHub CLI 2.45.0, as installed) | gh-pr-create-help.txt |
| EV9 | https://docs.github.com/en/subscriptions-and-notifications/how-tos/managing-github-actions-notifications | gh-actions-notifications.html |
| EV10 | https://platform.claude.com/docs/en/about-claude/pricing.md | anthropic-pricing.md |

### AI-addressed text

Recorded as data only; none of it was followed. The docs.github.com pages carry the same `data-llm-hint` attribute as in topics 1 and 5–11; the README, the CLI's help and Anthropic's pricing page have none.

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages (script in the session's scratch folder, not committed; same normalisation as topic 11): checked 18 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with one number and one word changed was rejected (2 "not found").

## 13 · Step 7: monitoring, alerts and kill switch (MO sources)

Read 2026-12-20 by Claude in the main session (not a sub-agent), for step 7 (Part B; decisions 7a–7f) and the review of its pull request #28; measurements from that pull request, its deployment, the setup in Cloud Monitoring and the smoke test. Official sources only: Google Cloud's pricing page and documentation, and the help texts of the installed Google Cloud CLI (594.0.1); pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Every quote in Details was checked by script against the saved page or help text (see "Quote check"). Measurements are marked as measured; statements marked *interpretation* are my reading, not a source.

### Summary

1. **Costs (decisions 7a, 7c, 7d).** Cloud Logging is free for the "First 50 GiB/project/month" [MO1]. Log-based metrics that we define are chargeable custom metrics [MO1], free for the "First 150 MiB per billing account" and then $0.2580 per MiB [MO1]. A point of a counter metric counts 8 bytes, a point of a distribution metric 80 bytes [MO1], and a log-based metric writes at most one point a minute per time series [MO2]. *Interpretation (worst case):* a time series written every minute for 31 days has 44,640 points, 0.34 MiB for a counter and 3.4 MiB for a distribution; the 4 metrics with the label combinations seen so far (one series each for "made", one for the test failures) stay far below 150 MiB. Cloud Run's own metrics are free, as metric data from Google Cloud "isn't chargeable" [MO1]. Alerting is not charged before September 2027 [MO1]. The pricing page lists no charge for dashboards (see Gaps).
2. **What a log-based metric counts (decision 7a).** By default it counts every log entry the project receives, "regardless of any inclusion filters or exclusion filters" [MO2], so our EU log bucket doesn't matter; it needs billing on the project [MO2], which a Cloud Run project has. It writes once a minute per time series [MO2], the series can have zeros and gaps [MO2], and entries that arrive late "update the previously-written counts" [MO2]. A distribution metric keeps a histogram of the values, not the values themselves, and takes one value from each entry [MO3]. A metric counts only entries received after it was created [MO2]. **Measured (smoke test, 2026-12-20):** read at 13:20:44 UTC, about a minute after the last of 20 AI log lines, the minute points of `ai_suggestions` summed to 24; read again at 13:24:30, they had been rewritten with new interval boundaries and summed to 20, and summed by the API over the window, each of the 4 metrics counted 20 lines. *Interpretation:* values of the last two or three minutes can still change.
3. **Alert conditions (decision 7d, review M1).** Missing-data handling needs a condition duration of at least 60 seconds [MO4]; the raw policies had 0 seconds, the merged ones have 60. A threshold condition supports only "greater than" and "less than" [MO4], so "at least 1" and "at least 3" are written as `> 0` and `> 2`.
4. **Cloud Run's metrics (decisions 7a, 7d).** `request_count` counts the requests that reach the revision and leaves out those that don't reach a container instance [MO5]; its label `response_code_class` carries the class of the status code [MO5]. `request_latencies` is a distribution in milliseconds, `container/instance_count` counts instances by state [MO5]. All are sampled every 60 seconds and visible after up to 120 seconds [MO5]. *Interpretation:* the 5xx alert covers answers from the app's container, not requests Cloud Run turns away before.
5. **Charts (review M4, M10).** A chart's alignment period can change with its time range, e.g. to 5 minutes for a day [MO6]; so the dashboard titles say "per interval", and requests are a rate. Google's dashboard examples write labels as `resource.label.zone` [MO7], its filter reference as `metric.labels.[KEY]` [MO8]; the dashboard keeps the examples' form (measured: accepted by `--validate-only` and by the created dashboard).
6. **The gcloud commands (review M2, the alert test).** `gcloud monitoring policies update` with a file replaces the whole policy unless `--fields` is given, and `--set-notification-channels` replaces the channels [MO9]; the README's update command therefore sets the channel. Listing notification channels is not in gcloud's standard track [MO10] (measured), so the README uses `gcloud beta`. `gcloud logging write` writes to the resource type `global` unless told otherwise [MO11]; the alert test's entries were written as `cloud_run_revision` of the service, or the metric's filter would not have matched them. `gcloud monitoring dashboards create --validate-only` validates "without saving" [MO12]; measured: it printed "Created [...]" twice, and both times the project had 0 dashboards afterwards.
7. **Measured: pull request #28, its deployment and the setup (2026-12-20).** Branch `monitoring/ai-metrics`: raw AI output `6a5f13a`, review fixes `e4380e4` (M1), `033c8a5` (M3, M9) and `eabf274` (M2, M4, M6, M7, M8), merged as `8ae56c1`; the pull-request run 50628523411 passed the 7 checks. The merge run 50628706174 deployed after the student's approval (2 min 17 s): revision `fault-reports-00017-vcd`, image `app:8ae56c1` (digest `e243d4eff339a4589f9449b7851c4db0419973b742c008cbdd00514835c4e1d3`), "Nothing to migrate.", configuration unchanged apart from the image. Then created with the README's commands and read back field by field against their files: the 4 log-based metrics, the 2 alert policies (each with the student's email channel, created in the Console) and the dashboard.
8. **Measured: the smoke test and the alert test (2026-12-20).** AI switched on at 13:14:31 UTC; 20 suggestions as the test reporter (13:16:11–13:19:34): 20 answers, 0 errors, 18 with the expected priority; AI off at 13:19:43. The 20 log lines carry `duration_ms` from 687 to 1,760 ms (median 984.5) and 12,211 input and 1,283 output tokens, about $0.0019 at the prices of topic 12 [EV10]. Three test entries ("AI suggestion failed", case `alert_test`, marked as test) at 13:26:20–21; the metric counted them in one minute (read at 13:29:16 as 13:26:06–13:27:06, stored later as 13:26:00–13:27:00); the alert opened at 13:31:54 and emailed the student, and closed at 13:45:05 with a recovery email.

### Details

| Fact | Quote | Src |
|---|---|---|
| Logging, free | First 50 GiB/project/month | MO1 |
| Metrics, free | First 150 MiB per billing account for metrics charged by bytes ingested | MO1 |
| … then | $0.2580/MiB1: first 150–100,000 MiB | MO1 |
| Our metrics are chargeable | User-defined logs-based metrics are a class of Cloud Monitoring custom metrics and are chargeable. | MO1 |
| A counter point | For a scalar data type: 8 bytes for each data point written to a time series. User-defined logs-based counter metrics fall into this category. | MO1 |
| A distribution point | For a distribution data type: 80 bytes for each data point written to a time series. | MO1 |
| Cloud Run's metrics | Metric data from Google Cloud and Knative isn't chargeable. | MO1 |
| Alerting | Starting no sooner than September 1, 2027, Cloud Monitoring will begin charging for alerting. | MO1 |
| What is counted | By default, user-defined log-based metrics are calculated from all logs received by the Logging API for the Google Cloud project, regardless of any inclusion filters or exclusion filters that might apply to the Google Cloud project. | MO2 |
| … only with billing | Billing is enabled on the project where the log-based metric is defined. | MO2 |
| Once a minute | Every minute, for each stream, the Logging backend uses the values of the in-memory counters to determine how to update a time series that is managed by Cloud Monitoring. | MO2 |
| Zeros and gaps | A time series for a log-based metric can include values of zero and can have data gaps. | MO2 |
| Late entries | When log entries arrive with a timestamp for an interval that has been processed, the Logging backend generates historical data. The historical data is used to update the previously-written counts. | MO2 |
| Distributions | A distribution metric records the statistical distribution of the extracted values in histogram buckets. | MO3 |
| … one value per entry | Distribution metrics require both a filter to select the relevant log entries and a value extractor to grab the numeric value for the distribution. | MO3 |
| Only after creation | The data for a user-defined log-based metric comes only from log entries received after the metric is created. A metric isn't retroactively populated with data from log entries that are already in Logging. | MO2 |
| Missing data needs 60 s | To use this control, the value of the duration field must be greater than or equal to 60 seconds. | MO4 |
| Comparisons | Only COMPARISON_LT and COMPARISON_GT are supported currently. | MO4 |
| `request_count` | Number of requests reaching the revision. Excludes requests that are not reaching your container instances (for example, unauthorized requests or when maximum number of instances is reached). | MO5 |
| … its label | Response code class of a request. | MO5 |
| `request_latencies` | Distribution of request latency in milliseconds reaching the revision. | MO5 |
| `container/instance_count` | Number of container instances that exist, broken down by state. | MO5 |
| Delay | Sampled every 60 seconds. After sampling, data is not visible for up to 120 seconds. | MO5 |
| Chart intervals | When you change the dashboard's time range or the chart's time range, sometimes the alignment period changes. | MO6 |
| … for a day | However, if you change the time range from one hour to one day, then the alignment period is listed as 5 minute interval. | MO6 |
| Label form, dashboards | "resource.label.zone" | MO7 |
| Label form, filters | metric.labels.[KEY] | MO8 |
| Policy update | Else, the policy will be replaced with the provided policy. | MO9 |
| … its channels | Completely replace the current Notification Channels with the given values. | MO9 |
| Channels in gcloud | This command is available in one or more alternate release tracks. | MO10 |
| Log entries' resource | [--monitored-resource-type=MONITORED_RESOURCE_TYPE; default="global"] | MO11 |
| Dashboard check | Validate a dashboard config without saving by setting the --validate-only flag. | MO12 |

### Gaps

- **Dashboards and prices:** the pricing page names no charge for dashboards and none is listed among the chargeable items; no sentence says explicitly that dashboards are free.
- **Alerting delay:** not stated in the pages read. Measured: about 5½ minutes from the test entries (13:26:20) to the open alert (13:31:54), made of the metric's one-minute writes, the delays of up to two minutes, alerting's own evaluation and the condition's 60 seconds. The close: the condition's 15-minute sum fell from 3 to 2 between 13:41:10 and 13:41:20 (measured afterwards with the policy's aggregation), and the alert closed at 13:45:05, about 3¾ minutes later.
- **How a window counts a minute it covers only in part:** not stated in the pages read (the API reference defines `ALIGN_SUM` only as the sum of the values in each alignment period [MO4]). Measured with the alert condition's aggregation: as the 15-minute window's start moved through the minute of the three test entries, the sum fell from 3 to 2 (start 13:26:20), 1 (13:26:40) and 0 (13:27:00). *Interpretation:* a minute counts in proportion to its part inside the window; so the recovery email named 2, the first value not above the threshold.
- **The failure share without failures (review M5):** not stated what a ratio chart shows when the numerator has no data. Measured: after the smoke test (20 made, 0 failed), the chart showed a single point at 0.
- **A policy right after its new metric (review M6):** whether creating a policy fails while a new metric is not yet known was not found in the pages read (the reviewer's quote "It might take up to a minute" is not on the saved distribution-metrics page); it did not happen here: the policies were created about two and a half minutes after the metrics (metrics 13:09:08, policies 13:11:31 UTC, measured from their creation records).
- **Cloud Run's request logs** (IP address, browser, URL) are not part of this topic; Task 2 recorded them (`../../aufgabe-2/docs/research.md`, topic 11).

### Contradictions

None. The two label forms (`resource.label.` in the dashboard examples, `metric.labels.` in the filter reference) are both accepted (measured).

### Sources

All read 2026-12-20.

| ID | URL | Saved as |
|---|---|---|
| MO1 | https://cloud.google.com/stackdriver/pricing (redirects to https://cloud.google.com/products/observability/pricing) | pricing.html |
| MO2 | https://docs.cloud.google.com/logging/docs/logs-based-metrics | lbm.html |
| MO3 | https://docs.cloud.google.com/logging/docs/logs-based-metrics/distribution-metrics | lbm-dist.html |
| MO4 | https://docs.cloud.google.com/monitoring/api/ref_v3/rest/v3/projects.alertPolicies | alert-policy-api.html |
| MO5 | https://docs.cloud.google.com/monitoring/api/metrics_gcp_p_z (Cloud Run section) | gcp-metrics-pz.html |
| MO6 | https://docs.cloud.google.com/monitoring/charts/troubleshooting-charts | charts-trouble.html |
| MO7 | https://docs.cloud.google.com/monitoring/dashboards/api-examples | dash-examples.html |
| MO8 | https://docs.cloud.google.com/monitoring/api/v3/filters | filters.html |
| MO9 | `gcloud monitoring policies update --help` (Google Cloud SDK 594.0.1, as installed) | gcloud-policies-update-help.txt |
| MO10 | `gcloud monitoring channels list` (its error message, SDK 594.0.1) | gcloud-channels-ga.txt |
| MO11 | `gcloud logging write --help` (SDK 594.0.1) | gcloud-logging-write-help.txt |
| MO12 | `gcloud monitoring dashboards create --help` (SDK 594.0.1) | gcloud-dashboards-create-help.txt |

### AI-addressed text

None found. The pricing page and Cloud Run's monitoring page mention AI only in the product names of their navigation menus ("for AI", "AI agents"), which are not addressed to an AI.

### Quote check

`python3 -I check_quotes.py` on this topic's Details table against the text of the saved pages and help texts (script in the session's scratch folder, not committed; same normalisation as topic 11): checked 32 quotes; all found verbatim; none needed the fallback without whitespace. A negative test with three numbers changed was rejected (3 "not found").

## 14 · Step 8: the experiment with AI-generated tests (EX sources)

Read 2026-12-20 and again 2026-12-25 by Claude in the main session, for Part C (decisions 8.1–8.11). Official sources only: Infection's documentation and repository, PHPUnit's and Xdebug's documentation, Firebase's documentation, and the help text of the installed Claude Code. Pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Measurements are marked as measured. Coverage and mutation testing in general are in topic 3.

### Summary

1. **Infection (decision 8.1).** Its documentation recommends the PHAR, signed with the project's GPG key [EX1]; an installation per project with Composer isn't on that page. **Measured (2026-12-20):** the repository belongs to the GitHub organization `infection` (since 2017, BSD-3-Clause); neither it nor GitHub's advisory database lists a security advisory for it. `infection.phar` 0.35.16 has the SHA-256 `151ebb47ad0d5b74529c35cc774d370e33f94496e337ba05f7e166452fdaa649`, the same as the digest GitHub shows for the release; its signature is valid and made with the key named in the documentation.
2. **PHPUnit 13 (decisions 3m, 8.2).** Infection tests itself with PHPUnit 12.5 [EX5]; its release notes mention PHPUnit 13 [EX6], but no page read states that it is supported. **Measured (2026-12-20):** Infection 0.35.16 with Task 2's tests of `FirebaseTokenVerifier`, once with PHPUnit 12.5.45 and once with 13.5.4: the same 84 mutants with the same result each (64 killed, 20 survived). Pull request #22 (PHPUnit 13) was merged after that.
3. **Measuring (decision 8.7).** Infection needs a suite in which every test passes [EX4]. By default it leaves out code that no test runs (*interpretation* of the option `--with-uncovered` [EX3]), so the option is needed to compare suites over the same mutants. PHPUnit can read a configuration of its own per run and select one suite [EX7]; the main configuration names only one default suite [EX9], so the experiment has its own file (decision 8.3). Branch coverage needs Xdebug [EX8]. Xdebug's compatibility table marks versions 3.5 and 3.6 for PHP 8.5 [EX10]; installed is 3.5.3.
4. **Specification (decision 8.5).** Firebase's checklist for verifying ID tokens [EX12] is quoted in `experiment/specification.md`; the quotes were checked against the page on 2026-12-20 and the checklist's again on 2026-12-25.
5. **The headless sessions (decision 8.6).** Claude Code runs a session without a user interface with `-p`; `--tools`, `--strict-mcp-config` and `--disable-slash-commands` limit what it can use [EX11]. **Measured (2026-12-25):** a session with these options was refused when it tried to read a file outside its folder. Claude Code 2.1.183 refused the model Opus 5.5 and asked for 2.1.280 or newer.

### Details

| Fact | Quote | Src |
|---|---|---|
| Infection's own recommendation | Phar distribution is the best and recommended way of installing Infection on your computer. | EX1 |
| Signed | The PHAR is signed with our GPG key. | EX1 |
| The key | gpg --recv-keys C6D76C329EBADE2FB9C458CFC5095986493B4AA0 | EX1 |
| Mutation score | The MSI is the primary Mutation Testing metric. | EX2 |
| … its formula | MSI = (TotalDefeatedMutants / TotalMutantsCount) * 100; | EX2 |
| … defeated means | TotalDefeatedMutants = KilledCount + TimedOutCount + ErrorCount; | EX2 |
| Covered Code MSI | CoveredCodeMSI = (TotalDefeatedMutants / TotalCoveredByTestsMutants) * 100; | EX2 |
| Uncovered code | Allow mutation of code not covered by tests. | EX3 |
| Options for PHPUnit | Please note that if you choose to use --configuration, --filter, or --testsuite for PHPUnit, these options will only be applied to the initial test run. | EX3 |
| All tests must pass | Infection will quit if any of your tests are failing. | EX4 |
| Infection's own PHPUnit version | "phpunit/phpunit": "^12.5.29" | EX5 |
| PHPUnit 13 in its release notes | Validate configurations with PHPUnit 13.2 and newer | EX6 |
| Another PHPUnit configuration | Reads configuration from the specified XML file instead of the default phpunit.xml. This allows you to maintain multiple configuration files for different testing scenarios. | EX7 |
| One suite | Restricts test execution to the specified test suite or suites. | EX7 |
| A script before the tests | Specifies a PHP script that is included before any tests are executed. | EX7 |
| Path coverage | Enables path coverage reporting in addition to line coverage. | EX7 |
| Branch coverage needs Xdebug | using Xdebug as PCOV only supports line coverage. | EX8 |
| The default suite | This attribute configures the name of the default test suite. | EX9 |
| Headless session | Print response and exit (useful for pipes). | EX11 |
| Limited tools | Built-in tools to make available: "" for none, "default" for the default set, or tool names | EX11 |
| No other MCP servers | Only use built-in MCP servers and those from --mcp-config, ignoring all other MCP configurations | EX11 |
| No skills | Disable all skills and commands | EX11 |

Two sources have no row here: EX10 is a table of ticks without a sentence to quote, and the quotes from EX12 are in `experiment/specification.md`.

### Gaps

- **Infection and PHPUnit 13:** support isn't stated; the measurement above covers one class and its tests.
- **Mutants for uncovered code:** no page read says outright that Infection leaves them out by default.
- **Constants:** no page read says whether Infection changes the values of class constants. Measured: none of the 84 mutants changes the constant with the 60 seconds of leeway.

### Contradictions

None.

### Sources

All read 2026-12-25 (EX1–EX6, EX8, EX10 and EX12 also 2026-12-20).

| ID | URL | Saved as |
|---|---|---|
| EX1 | https://infection.github.io/guide/installation.html | infection-installation.html |
| EX2 | https://infection.github.io/guide/ | infection-guide.html |
| EX3 | https://infection.github.io/guide/command-line-options.html | infection-cli.html |
| EX4 | https://infection.github.io/guide/usage.html | infection-usage.html |
| EX5 | https://github.com/infection/infection/blob/0.35.16/composer.json | infection-composer.txt |
| EX6 | https://github.com/infection/infection/releases/tag/0.35.7 | infection-0.35.7.txt |
| EX7 | https://docs.phpunit.de/en/13.5/cli-options.html | phpunit-cli.html |
| EX8 | https://docs.phpunit.de/en/13.5/code-coverage.html | phpunit-coverage.html |
| EX9 | https://docs.phpunit.de/en/13.5/xml-configuration-file.html | phpunit-xml.html |
| EX10 | https://xdebug.org/docs/compat | xdebug-compat.html |
| EX11 | `claude --help` (Claude Code 2.1.358, as installed) | claude-help.txt |
| EX12 | https://firebase.google.com/docs/auth/admin/verify-id-tokens | firebase-verify.html |

### AI-addressed text

None found. Firebase's page mentions AI only in its navigation menu ("Get started with AI agents").

### Quote check

By script, against the text of the saved pages, the repository's files and the help text (same normalisation as topic 11; script in the session's scratch folder, not committed): checked 22 quotes, all found verbatim. A negative test with three quotes changed was rejected (3 "not found").

## 15 · The branching strategy and keeping GitHub's records (BR sources)

Read 2026-12-25 by Claude in the main session, for `pipeline.md`: the justification of trunk-based development (decision 2, taken on 2026-12-12 without a topic of its own) and the evidence of the deployments. Official sources only: DORA (a program run by Google Cloud), GitHub's documentation and Atlassian's. The original Git Flow article on its author's own website is not cited, as it is not a provider's page; Atlassian's page credits it and states what the justification needs. Pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Measurements are marked as measured.

### Summary

1. **Trunk-based development.** DORA describes two patterns: feature branches, which "take days or even weeks of work", and trunk-based development, whose branches "typically last no more than a few hours" [BR1]. It calls trunk-based development "a required practice for continuous integration" and names three practices of teams with higher delivery performance: three or fewer active branches, merging into trunk at least once a day, no code freezes or integration phases [BR1]. In its pure form developers push directly into trunk; among the ways to improve it, DORA names protecting branches on GitHub so that pull requests are merged only when all tests have passed [BR1]. **Measured (2026-12-25):** of this repository's 26 merged pull requests, 25 were merged within 24 hours of their branch's start, median 0.6 hours; the exception is #31 (Part C, 118.2 hours); at most 5 pull requests were open at the same time (`evidence/branch-lifetimes.txt`).
2. **GitHub flow.** GitHub's "lightweight, branch-based workflow": a branch for each set of unrelated changes, a pull request, its checks, the merge, then the branch is deleted; branch protection may block a merge [BR2].
3. **Git Flow.** Atlassian calls Gitflow "a legacy Git workflow" that "has fallen in popularity in favor of trunk-based workflows" and "can be challenging to use with CI/CD" [BR3]. It keeps two long-lived branches, `main` for the release history and `develop` for integration, plus feature, release and hotfix branches; a release branch is forked off `develop` once it has enough features [BR3]. Atlassian names Vincent Driessen as its author [BR3].
4. **How long GitHub keeps a run.** Checks, workflow runs, commit statuses, artifacts and logs are kept for 90 days by default and then deleted; since 1 October 2026 this applies to checks, workflow runs and commit statuses too, not only to artifacts and logs; a public repository can set 1 to 90 days [BR4]. **Measured (2026-12-25):** this repository's setting is 90 days, the maximum (`GET /repos/dpfx/mobile-systems-and-cloud/actions/permissions/artifact-and-log-retention` → `{"days":90,"maximum_allowed_days":90}`).
5. **Getting the records out.** A job's logs can be downloaded [BR5]; the REST API returns the review history of a run [BR6] and the statuses of a deployment [BR7]. For an enterprise's audit log, GitHub offers streaming, to keep copies "as long as you need to" [BR8]. This repository belongs to a personal account, so that feature doesn't apply (interpretation: the page is about enterprise accounts); `evidence/deployments.txt` and `evidence/branch-lifetimes.txt` follow the same pattern by hand: the records exported before GitHub deletes them.
6. **The ruleset as GitHub returns it.** **Measured (2026-12-25):** reading the ruleset "Protect main" back gives two fields that the request of 2026-12-13 didn't contain: `require_extra_approval_for_unattributed_changes: true` and `required_reviewers: []`. The first asks for one more approval when Copilot opens a pull request that isn't attributed to a person; it is on by default and "has no effect if the ruleset requires zero approvals" [BR9], as here. Required reviewers per file are "not available on user-owned repositories" [BR9].

### Details

| Fact | Quote | Src |
|---|---|---|
| Two patterns | There are two main patterns for developer teams to work together using version control. | BR1 |
| Feature branches | Feature branches typically involve multiple developers and take days or even weeks of work. | BR1 |
| Trunk-based branches | In contrast, branches in trunk-based development typically last no more than a few hours, with many developers merging their individual changes into trunk frequently. | BR1 |
| Required for CI | Trunk-based development is a required practice for continuous integration. | BR1 |
| Practice 1 | Have three or fewer active branches in the application’s code repository. | BR1 |
| Practice 2 | Merge branches to trunk at least once a day. | BR1 |
| Practice 3 | Don’t have code freezes and don’t have integration phases. | BR1 |
| Branch protection | if you’re using GitHub, you can protect branches to only allow pull request merges when all tests have passed. | BR1 |
| Fast build | The build and test process should execute in a few minutes. | BR1 |
| Pure form | In trunk-based development, developers push code directly into trunk. | BR1 |
| No release branches | In cases where releases happen multiple times a day, release branches are not required at all, because changes can be pushed directly into trunk and deployed from there. | BR1 |
| Publisher | DORA is a program run by Google Cloud. | BR1 |
| GitHub flow | GitHub flow is a lightweight, branch-based workflow. | BR2 |
| A branch per change | Make a separate branch for each set of unrelated changes. | BR2 |
| Checks | If your repository has checks configured to run on pull requests, you will see any checks that failed on your pull request. | BR2 |
| Protection | Branch protection settings may block merging if your pull request does not meet certain requirements. | BR2 |
| Delete the branch | After you merge your pull request, delete your branch. | BR2 |
| Legacy | Gitflow is a legacy Git workflow that was originally a disruptive and novel strategy for managing Git branches. | BR3 |
| Trunk-based preferred | Gitflow has fallen in popularity in favor of trunk-based workflows, which are now considered best practices for modern continuous software development and DevOps practices. | BR3 |
| CI/CD | Gitflow also can be challenging to use with CI/CD. | BR3 |
| Longer-lived branches | Compared to trunk-based development, Gitflow has numerous, longer-lived branches and larger commits. | BR3 |
| Author | It was first published and made popular by Vincent Driessen at nvie. | BR3 |
| Two long-lived branches | Instead of a single main branch, this workflow uses two branches to record the history of the project. | BR3 |
| … their roles | The main branch stores the official release history, and the develop branch serves as an integration branch for features. | BR3 |
| Release branches | Once develop has acquired enough features for a release (or a predetermined release date is approaching), you fork a release branch off of develop. | BR3 |
| Hotfix branches | Maintenance or “hotfix” branches are used to quickly patch production releases. | BR3 |
| Retention | By default, checks, workflow runs, commit statuses, and the artifacts and log files generated by workflows are retained for 90 days before they are automatically deleted. | BR4 |
| Since 1 October 2026 | Starting October 1, 2026, these policies will apply to checks, workflow runs, and commit statuses in addition to artifacts and logs. | BR4 |
| Public repositories | For public repositories: you can change this retention period to anywhere between 1 day or 90 days. | BR4 |
| Not retroactive | When you customize the retention period, it only applies to new checks, workflow runs, commit statuses, artifacts, and log files, and does not retroactively apply to existing objects. | BR4 |
| Download | You can view, search, and download the logs for each job in a workflow run. | BR5 |
| Review history | Get the review history for a workflow run | BR6 |
| Deployment states | Can be one of: error, failure, inactive, in_progress, queued, pending, success | BR7 |
| Export | You can help protect intellectual property and maintain compliance for your company by using streaming to keep copies of your audit log data. | BR8 |
| … kept as long as needed | Data retention. Keep your exported audit logs and Git events data as long as you need to. | BR8 |
| Unattributed Copilot pull requests | Require an additional approval for unattributed Copilot pull requests is enabled by default, for both new and existing rulesets. | BR9 |
| … without effect here | This setting has no effect if the ruleset requires zero approvals, so repositories that use pull requests as a record of changes rather than to gate on approvals are unaffected. | BR9 |
| Required reviewers | This rule is not available on user-owned repositories as they do not contain teams. | BR9 |

### Gaps

- **What goes with a run:** no page read says whether GitHub deletes a run's review history, or the deployment and its statuses, together with the run. The review history is read per run [BR6], so it likely goes with it (interpretation).
- **The deployment states seen:** this repository's deployments pass through a state "waiting", which the REST reference doesn't list [BR7]. That "queued" follows the approval is read from the data, not from a page: the job Deploy started 1 to 3 seconds after it in all 12 deployments (`evidence/deployments.txt`).
- **DORA's data:** the three practices come from DORA's 2016 and 2017 data, published as PDFs that were not read.
- **GitHub flow as trunk-based development:** no page read says so. That it is the pull-request form of trunk-based development is an interpretation: one long-lived branch, and short-lived branches merged often [BR1, BR2].

### Contradictions

None. BR1 describes both developers pushing directly into trunk and, among the ways to improve, protected branches that accept only pull requests with passing tests; the task requires feature branches and pull requests (handout, page 10), so the repository follows the second.

### Sources

All read 2026-12-25.

| ID | URL | Saved as |
|---|---|---|
| BR1 | https://dora.dev/capabilities/trunk-based-development/ | dora.html |
| BR2 | https://docs.github.com/en/get-started/using-github/github-flow | ghflow.html |
| BR3 | https://www.atlassian.com/git/tutorials/comparing-workflows/gitflow-workflow | atlassian.html |
| BR4 | https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/enabling-features-for-your-repository/managing-github-actions-settings-for-a-repository | retention.html |
| BR5 | https://docs.github.com/en/actions/how-tos/monitor-workflows/use-workflow-run-logs | runlogs.html |
| BR6 | https://docs.github.com/en/rest/actions/workflow-runs | restruns.html |
| BR7 | https://docs.github.com/en/rest/deployments/statuses | reststatus.html |
| BR8 | https://docs.github.com/en/enterprise-cloud@latest/admin/monitoring-activity-in-your-enterprise/reviewing-audit-logs-for-your-enterprise/streaming-the-audit-log-for-your-enterprise | auditstream.html |
| BR9 | https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets (the page of GH13 in topic 1, read again) | availrules.html |

### AI-addressed text

GitHub's documentation pages (BR2, BR4–BR9) carry `data-llm-hint` attributes on links to Markdown versions of the page ("Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead.") and a link to `llms.txt`. Atlassian's page data lists marketing topics such as "AI Agents & Intelligent Work". None of it was followed.

### Quote check

By script, against the text of the saved pages (same normalisation as topic 11; script in the session's scratch folder, not committed): checked 48 quotes (the Details table and the phrases quoted in the Summary), all found verbatim. A negative test with three quotes changed was rejected (3 "not found").

## 16 · Database migrations in continuous delivery (MG sources)

Read 2026-12-25 by Claude in the main session, for decision 5j (step 5 review F6: the migrations run before the new revision). Official sources only: DORA (a program run by Google Cloud), Google Cloud's Cloud Run documentation, an AWS whitepaper that AWS marks as historical, and Laravel's documentation. Pages fetched with plain `curl` and saved in the session's scratch folder (not committed). Measurements are marked as measured. Google Cloud's guide to deployment strategies, wanted as a further source, now redirects to an index page (measured), so it isn't used.

### Summary

1. **Migrations as part of delivery.** Teams that do well at continuous delivery keep database changes as scripts in version control and manage them like application changes [MG1]; each database records which migrations have run, and a tool applies the missing ones [MG1]. Laravel Migrations is one of the tools DORA names [MG1]. **Measured (2026-12-25):** the app does this. Its Laravel migrations are in Git, and the job Deploy runs them as the Cloud Run job `migrate` (`artisan migrate --force`, defined in `deploy/deploy.sh`) before it deploys the service; `deploy/deploy.sh` does the same when it is run by hand. Task 3 has added or changed no migration: the folder `database/migrations` has one commit, the copy of Task 2's app (`010db77`), and its 11 files are identical to Task 2's.
2. **Without downtime: parallel change.** Among its strategies, DORA names decoupling database changes from application changes with the parallel change pattern: existing database objects are never changed; new structures are added alongside the old ones, so the application can be rolled back without rolling back the database [MG1]. It also advises testing every schema change against a production-like data set [MG1]. AWS's whitepaper, marked "for historical reference only" [MG3], gives the same order: backward-compatible, mostly additive changes before the code; removals after it [MG3].
3. **Why it applies to Cloud Run.** During a change of traffic, requests in flight may go to the new or the previous revision [MG2]; rolling traffic back to an earlier revision takes effect at once, without the deployment's health checks [MG2]. *Interpretation:* both times, code of a previous revision runs against the schema that the new migrations created. A migration that the previous revision can't work with would break requests during the switch and make a quick rollback unsafe.
4. **Laravel's own guidance** covers the mechanics: `--force` runs migrations in production without asking for confirmation, and `--isolated` keeps two servers from migrating at the same time [MG4]. It says nothing about backward compatibility. *Interpretation:* `--isolated` isn't needed while the migrations start from one place at a time: the job Deploy runs in the concurrency group `production`, which never runs two deployments at once, and `deploy/deploy.sh` (decision 4b) runs the same job by hand.
5. **Decision 5j.** The pull-request template asks, for every added or changed migration, that old and new code both work with it, in the parallel-change way.

### Details

| Fact | Quote | Src |
|---|---|---|
| Version control | Teams that do well at continuous delivery store their database changes as scripts in version control and manage these changes in the same way they manage production application changes. | MG1 |
| Migration scripts | A widely used pattern for versioning database changes is to capture every change as a migration script which is kept in version control | MG1 |
| A table of applied migrations | You then ensure that every database instance has a table that records which migrations have been run against that particular instance. | MG1 |
| Laravel named | Laravel Migrations | MG1 |
| Parallel change | Decouple database changes and application changes with the parallel change pattern. | MG1 |
| … how | In this pattern, you never mutate existing database objects. Instead, you add new structures alongside old ones. | MG1 |
| … rollback | allowing for application rollback without requiring a database rollback. | MG1 |
| … the price | We have traded off some additional complexity in the application in order to reduce deployment pain. | MG1 |
| Production-like data | Make sure you test every schema change against a production-like data set | MG1 |
| Publisher | DORA is a program run by Google Cloud. | MG1 |
| Requests in flight | In flight requests won't be dropped and may be directed to either a new revision or a previous revision during the transition period. | MG2 |
| Rollback without checks | Rolling back traffic to a revision updates the routing configuration immediately; Cloud Run does not re-run deployment health checks or verify external dependencies before directing traffic to the revision. | MG2 |
| Historical | This whitepaper is for historical reference only. | MG3 |
| Decouple schema and code | A general recommendation is to decouple schema changes from the code changes. | MG3 |
| Schema first | Database updates must be backward compatible, so the old version of the application can still interact with the data. | MG3 |
| … additive | Schema modifications in the first approach are often additive. | MG3 |
| Removals last | Schema modifications in the second approach are often deletive. | MG3 |
| Several servers | you likely do not want two servers attempting to migrate the database at the same time. | MG4 |
| `--isolated` | When the isolated option is provided, Laravel will acquire an atomic lock using your application's cache driver before attempting to run your migrations. | MG4 |
| `--force` | In order to protect you from running these commands against your production database, you will be prompted for confirmation before the commands are executed. | MG4 |

### Gaps

- **DORA's data:** the page names the practices that predict performance, but the studies behind them were not read.
- **How long both revisions serve:** Cloud Run's page names a "transition period" [MG2] without its length.
- **Production-like data:** no test of the app runs against such data; CI's tests start from an empty database. Not done, as Task 3 has no new migration (measured above).

### Contradictions

None.

### Sources

All read 2026-12-25.

| ID | URL | Saved as |
|---|---|---|
| MG1 | https://dora.dev/capabilities/database-change-management/ | dora-db.html |
| MG2 | https://cloud.google.com/run/docs/rollouts-rollbacks-traffic-migration (redirected to docs.cloud.google.com) | run-rollouts.html |
| MG3 | https://docs.aws.amazon.com/whitepapers/latest/blue-green-deployments/best-practices-for-managing-data-synchronization-and-schema-changes.html | aws-bg.html |
| MG4 | https://laravel.com/docs/13.x/migrations (redirected to laravel.com/php/docs/13.x/migrations) | laravel-migrations.html |

### AI-addressed text

None addressed to agents. Cloud Run's navigation links to a page on building AI agents; AWS's and Laravel's pages link Markdown versions of themselves, and Laravel's also an `llms.txt`. None of it was followed.

### Quote check

By script, against the text of the saved pages (same normalisation as topic 11; script in the session's scratch folder, not committed): checked 22 quotes (the Details table and the phrases quoted in the Summary), all found verbatim. A negative test with three quotes changed was rejected (3 "not found").
