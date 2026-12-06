{{-- The privacy notice (finding D2), following Art. 13 GDPR point by point.
     The facts come from docs/research.md (topic 2: Anthropic; topic 11: GDPR,
     Firebase Authentication, Neon, Cloud Run and Cloud Logging, supervisory
     authority). Who is responsible and the deletion date come from
     config/privacy.php, set where the app is deployed. --}}

@php
    $notSet = 'Not set in this copy of the app; it is set where the app is deployed.';
    // Inside a sentence (storage periods), a placeholder that reads as part of it.
    $dateNotSet = 'a date that is not set in this copy of the app';
@endphp

<x-layout title="Privacy">
    <article class="space-y-6 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Privacy notice</h1>
            <p class="mt-1 text-sm text-slate-500">As of December 2026</p>
        </div>

        <p class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-900">
            This app is a student project for a university course, not a public service. Please use invented data
            only: an email address you don't mind using for a test, and no real names or details about other people
            in your reports.
        </p>

        <section>
            <h2 class="text-lg font-semibold">Who is responsible</h2>
            <dl class="mt-2 space-y-2">
                <div>
                    <dt class="text-sm font-medium text-slate-500">Controller</dt>
                    <dd class="whitespace-pre-line">{{ config('privacy.controller') ?: $notSet }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Contact</dt>
                    <dd>{{ config('privacy.contact') ?: $notSet }}</dd>
                </div>
            </dl>
            <p class="mt-2">No data protection officer has been appointed.</p>
        </section>

        <section>
            <h2 class="text-lg font-semibold">What is processed, why, and on which legal basis</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li>
                    <strong>Your account:</strong> your email address and password, managed by Google Firebase (the
                    password only as a hash), and in this app your email address, a Firebase user ID, your role and
                    whether your account is approved. Purpose: signing you in and showing you your reports.
                    Legal basis: Art. 6(1)(b) GDPR, providing the app you use.
                </li>
                <li>
                    <strong>Your reports:</strong> title, location, description, priorities and status, with the time
                    and your account. The facility team sees all reports together with the reporter's email address.
                    Purpose: getting the fault fixed. Legal basis: Art. 6(1)(b) GDPR.
                </li>
                <li>
                    <strong>AI suggestion (optional):</strong> only when you click "Suggest priority", the title,
                    location and description of your report are sent to Anthropic, which returns a suggested priority
                    and a reason. Your email address and other account details are not sent. Legal basis: Art. 6(1)(b) GDPR, a feature
                    you ask for with the click.
                </li>
                <li>
                    <strong>Security:</strong> your IP address and browser (user agent) in the session record and in
                    the hosting's request logs, and counters of sign-in attempts, AI suggestions and saved reports.
                    Firebase also uses IP addresses and browser details to prevent abuse. Purpose: keeping the app
                    secure and preventing misuse and runaway costs. Legal basis: Art. 6(1)(f) GDPR; the legitimate
                    interest is an app that can't be misused or attacked.
                </li>
                <li>
                    <strong>Cookies:</strong> two cookies that last two hours: one keeps you signed in, the other
                    protects forms against cross-site request forgery. They are needed for the app to work.
                </li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Who receives the data</h2>
            <p class="mt-2">These providers process the data on our behalf (as processors), under their data
                processing terms:</p>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Google</strong> (Firebase Authentication): your account.
                    <a href="https://cloud.google.com/terms/data-processing-addendum" class="text-blue-700 hover:underline">Cloud Data Processing Addendum</a></li>
                <li><strong>Google</strong> (Cloud Run and Cloud Logging): runs the app and keeps its logs.</li>
                <li><strong>Databricks, Inc.</strong> (Neon): the database.
                    <a href="https://www.databricks.com/legal/dpa" class="text-blue-700 hover:underline">Data Processing Addendum</a></li>
                <li><strong>Anthropic</strong>: the report text for AI suggestions.
                    <a href="https://www.anthropic.com/legal/data-processing-addendum" class="text-blue-700 hover:underline">Data Processing Addendum</a></li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Transfers outside the EU</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Firebase Authentication</strong> runs only in data centres in the USA. Google LLC is
                    certified under the EU–U.S. Data Privacy Framework; otherwise standard contractual clauses apply
                    (<a href="https://cloud.google.com/terms/alternative-transfer-solution" class="text-blue-700 hover:underline">Google's transfer terms</a>,
                    <a href="https://cloud.google.com/terms/sccs/eu-c2p" class="text-blue-700 hover:underline">standard contractual clauses</a>).</li>
                <li><strong>Anthropic</strong> processes AI requests in the USA or elsewhere in the world, under the
                    standard contractual clauses in its data processing addendum.</li>
                <li><strong>Neon</strong> keeps the database in Frankfurt (EU). Support staff and subprocessors of
                    Databricks outside the EU may access it; Databricks, Inc. and Neon, LLC are certified under the
                    EU–U.S. Data Privacy Framework, and their data processing addendum provides standard contractual
                    clauses.</li>
                <li><strong>Google Cloud Logging</strong> stores the app's logs in Google's worldwide log storage
                    unless it is configured otherwise; the same Data Privacy Framework certification and standard
                    contractual clauses apply.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-semibold">How long the data are kept</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5">
                <li><strong>Accounts and reports:</strong> until the course project ends, at the latest until
                    <strong>{{ config('privacy.delete_by') ?: $dateNotSet }}</strong>; then the database, the Firebase
                    project and the cloud project are deleted. Earlier on request.</li>
                <li><strong>Session records:</strong> they expire two hours after your last request and are then
                    cleaned up.</li>
                <li><strong>Hosting logs:</strong> 30 days.</li>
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
