{{-- The privacy notice (finding D2), following Art. 13 GDPR point by point.
     The facts come from docs/research.md (topic 2: Anthropic; topic 11: GDPR,
     Firebase Authentication, Neon, Cloud Run and Cloud Logging, the EU-US Data
     Privacy Framework, the supervisory authority; topic 12: the log bucket in
     Belgium and the checks on the deployed service in step 6c, e.g. what the
     request log records; topic 14: cookies and browser storage under § 25
     TDDDG, measured on the live app) and from the code. Who is responsible
     and the deletion date come from config/privacy.php, set where the app is
     deployed. Check the regions, the request log and the browser storage
     again when the deployment changes. --}}

@php
    $controller = config('privacy.controller');
    $contact = config('privacy.contact');
    $deleteBy = config('privacy.delete_by');
    // The session's lifetime in minutes (SESSION_LIFETIME); the cookie lasts as long.
    $sessionMinutes = config('session.lifetime');
@endphp

<x-layout title="Privacy">
    <article class="space-y-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Privacy notice</h1>
            <p class="mt-1 text-sm text-slate-500">As of December 2026</p>
        </div>

        <p class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-900">
            This app is a student project for a university course, not a public service. Please use invented data
            only: a test email address (it must be able to receive the confirmation email), and no real names or
            details about other people in your reports.
        </p>

        <section>
            <h2 class="text-lg font-semibold">Who is responsible</h2>
            <dl class="mt-2 space-y-2">
                <div>
                    <dt class="text-sm font-medium text-slate-500">Controller</dt>
                    <dd class="whitespace-pre-line">{{ filled($controller) ? $controller : 'Not configured.' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Contact</dt>
                    <dd>{{ filled($contact) ? $contact : 'Not configured.' }}</dd>
                </div>
            </dl>
            <p class="mt-2">No data protection officer has been appointed.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">What is processed, why, and on which legal basis</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li>
                    <strong>Your account:</strong> your email address and password, managed by Google Firebase (the
                    password only as a hash), and in this app your email address and whether it is verified, a
                    Firebase user ID, your role, whether your account is approved, and when the account was created
                    and last changed. The facility team sees your email address when it approves accounts.
                    Purpose: signing you in and showing you your reports. Legal basis: Art. 6(1)(b) GDPR, providing
                    the app you use.
                </li>
                <li>
                    <strong>Your reports:</strong> title, location, description, priorities and status, with the time
                    and your account, and, if you used the AI suggestion, the suggested priority and reason, the AI
                    model and the number of tokens used. The facility team sees all reports together with the
                    reporter's email address. Purpose: getting the fault fixed. Legal basis: Art. 6(1)(b) GDPR.
                </li>
                <li>
                    <strong>AI suggestion (optional):</strong> only when you click "Suggest priority", the title,
                    location and description of your report are sent to Anthropic, which returns a suggested priority
                    and a reason. Your email address and other account details are not sent. Legal basis:
                    Art. 6(1)(b) GDPR, a feature you ask for with the click.
                </li>
                <li>
                    <strong>Security:</strong> your IP address and browser (user agent) in the session record; the
                    hosting's request logs, which record for each request the time, your IP address and browser,
                    the address requested and the method, the page you came from (if your browser sends it), the
                    response status, and the size and duration of the request; the app's own log lines, which
                    contain your account ID or Firebase user ID (an error message from the database can also contain
                    parts of the record concerned); and counters of sign-in attempts, AI suggestions and saved reports.
                    Firebase also uses IP addresses and browser details to prevent abuse. Purpose: keeping the app
                    secure and preventing misuse and runaway costs. Legal basis: Art. 6(1)(f) GDPR; the legitimate
                    interest is an app that can't be misused or attacked.
                </li>
                <li>
                    <strong>Cookies and browser storage:</strong> one cookie, for {{ $sessionMinutes }} minutes, which
                    holds your session: it keeps you signed in and protects the forms against forged requests (part
                    of your account, Art. 6(1)(b) GDPR). The app sets it on every page, also before you sign in. On
                    the sign-in, registration and password-reset pages, the code of Firebase (Google) also keeps a
                    small record in your browser's storage (IndexedDB, "firebase-heartbeat-database"): at most one entry
                    a day, with the date and the versions of Firebase's code, no account details. Firebase's code sends the
                    stored entries to Google with the next sign-in, registration or password-reset request and then
                    deletes them; the database itself stays in your browser. The app's own code doesn't use it.
                </li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Who receives the data</h2>
            <p class="mt-2">These providers process the data for this app, under their data processing terms:</p>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Google</strong> (Firebase Authentication): your account, as processor.
                    <a href="https://cloud.google.com/terms/data-processing-addendum" class="text-blue-700 hover:underline">Cloud Data Processing Addendum</a></li>
                <li><strong>Google</strong> (Cloud Run and Cloud Logging): runs the app and keeps its logs, under the
                    same addendum. Google's own data about the use of its cloud services is covered by the
                    <a href="https://cloud.google.com/terms/cloud-privacy-notice" class="text-blue-700 hover:underline">Google Cloud Privacy Notice</a>.</li>
                <li><strong>Databricks, Inc.</strong> (Neon): the database, as processor.
                    <a href="https://www.databricks.com/legal/dpa" class="text-blue-700 hover:underline">Data Processing Addendum</a></li>
                <li><strong>Anthropic</strong>: the report text for AI suggestions, as processor.
                    <a href="https://www.anthropic.com/legal/data-processing-addendum" class="text-blue-700 hover:underline">Data Processing Addendum</a></li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Transfers outside the EU</h2>
            <p class="mt-2">For transfers to companies in the USA that participate in the EU–U.S. Data Privacy
                Framework, the European Commission adopted an adequacy decision on 10 July 2023 (Art. 45 GDPR).</p>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Firebase Authentication</strong> runs only in data centres in the USA. Google LLC
                    participates in the Data Privacy Framework, so the adequacy decision applies; otherwise standard
                    contractual clauses apply
                    (<a href="https://cloud.google.com/terms/alternative-transfer-solution" class="text-blue-700 hover:underline">Google's transfer terms</a>,
                    <a href="https://cloud.google.com/terms/sccs/eu-c2p" class="text-blue-700 hover:underline">standard contractual clauses</a>).</li>
                <li><strong>Cloud Run</strong> runs the app in Belgium (EU). Under Google's data processing terms,
                    Google and its subprocessors may also process data in other countries, e.g. for technical
                    support around the world; the same adequacy decision and standard contractual clauses apply.</li>
                <li><strong>Google Cloud Logging</strong> stores the request logs and the
                    app's own log lines in Belgium (EU). As with Cloud Run, Google and its subprocessors may also
                    process them in other countries; the same adequacy decision and standard contractual clauses apply.</li>
                <li><strong>Neon</strong> keeps the database in Frankfurt (EU). Support staff and subprocessors of
                    Databricks outside the EU may access it. Databricks, Inc. and Neon, LLC participate in the Data
                    Privacy Framework, so the adequacy decision applies; their data processing addendum also provides
                    standard contractual clauses.</li>
                <li><strong>Anthropic</strong> processes AI requests in the USA or elsewhere in the world. Its terms
                    don't mention the Data Privacy Framework; the transfers use the standard contractual clauses in
                    its data processing addendum.</li>
            </ul>
            <p class="mt-2">Copies of these safeguards: through the links on this page, or from the contact above.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">How long the data are kept</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Accounts and reports:</strong> until the course project ends, at the latest until
                    <strong>{{ filled($deleteBy) ? $deleteBy : 'a date that is not configured' }}</strong>; then the
                    database, the Firebase project and the cloud project are deleted. The providers then delete their
                    copies within their own periods: Neon within 7 days, Google after a recovery period of up to
                    30 days and then within 180 days. Earlier on request.</li>
                <li><strong>Session records:</strong> they expire {{ $sessionMinutes }} minutes after your last request
                    and are deleted some time after that.</li>
                <li><strong>Counters for the limits:</strong> they count for a minute, an hour or a day; the stored
                    entries stay until the database is deleted at the latest.</li>
                <li><strong>Request logs and the app's own log lines:</strong> 30 days.</li>
                <li><strong>Firebase:</strong> IP addresses for a few weeks; the other account data until the account
                    is deleted, then out of Google's systems within 180 days.</li>
                <li><strong>Anthropic:</strong> deleted within 30 days; up to two years if a request is flagged by its
                    safety checks.</li>
                <li><strong>Neon:</strong> database backups for 30 days, change history for 6 hours.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Your rights</h2>
            <p class="mt-2">You have the right to access your data (Art. 15 GDPR), to have it corrected (Art. 16),
                erased (Art. 17) or its processing restricted (Art. 18), to receive the data you provided (Art. 20),
                and to object to processing based on legitimate interests (Art. 21). To use them, write to the contact
                above.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Complaints</h2>
            <p class="mt-2">You can complain to a data protection supervisory authority (Art. 77 GDPR), in particular
                in the EU country where you live or work or where the infringement took place. The authority for
                Baden-Württemberg, where this project is run, is:
                Der Landesbeauftragte für den Datenschutz und die Informationsfreiheit Baden-Württemberg,
                Postfach 10 29 32, 70025 Stuttgart
                (<a href="https://www.baden-wuerttemberg.datenschutz.de/beschwerde/" class="text-blue-700 hover:underline">complaints</a>).</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Do you have to provide the data?</h2>
            <p class="mt-2">An account needs an email address and a password; without them you can't use the app.
                The AI suggestion is optional: you can always choose the priority yourself.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Automated decisions</h2>
            <p class="mt-2">There are none in the sense of Art. 22 GDPR. The AI only suggests a priority: you keep or
                change it, and the facility team sets the final priority.</p>
        </section>
    </article>
</x-layout>
