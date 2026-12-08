<?php

/*
 * Details for the privacy notice at /privacy (finding D2). Who is responsible
 * and until when the data are kept come from the environment where the app
 * runs, so the repository holds no personal details (step 5b, decisions 2 and
 * 4). Where a value is empty, the page says it isn't set in this copy.
 */
return [
    // Who is responsible (Art. 13(1)(a) GDPR): name and postal address. The
    // legal notice at /legal-notice shows the same value; § 18(1) MStV asks
    // for the full first name and surname and an address where legal
    // documents can be served (no PO box; research.md topic 14). The privacy
    // page also says that no data protection officer has been appointed,
    // which assumes a private person runs the app (step 5b, decision 2).
    // Values with spaces need quotes in .env; "\n" starts a new line, e.g.
    // PRIVACY_CONTROLLER="Name\nStreet 1\n12345 Town".
    'controller' => env('PRIVACY_CONTROLLER'),

    // How to reach them, e.g. an email address.
    'contact' => env('PRIVACY_CONTACT'),

    // The date by which accounts and reports are deleted at the latest,
    // shown as written, e.g. "31 March 2027".
    'delete_by' => env('PRIVACY_DELETE_BY'),
];
