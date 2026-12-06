<?php

/*
 * Details for the privacy notice at /privacy (finding D2). Who is responsible
 * and until when the data are kept come from the environment where the app
 * runs, so the repository holds no personal details (step 5b, decisions 2 and
 * 4). Where a value is empty, the page says it isn't set in this copy.
 */
return [
    // Who is responsible (Art. 13(1)(a) GDPR): name and postal address.
    'controller' => env('PRIVACY_CONTROLLER'),

    // How to reach them, e.g. an email address.
    'contact' => env('PRIVACY_CONTACT'),

    // The date by which accounts and reports are deleted at the latest,
    // shown as written, e.g. "31 March 2027".
    'delete_by' => env('PRIVACY_DELETE_BY'),
];
