<?php

/*
 * Rate limits against runaway costs and floods of requests (finding S2,
 * decision 4b), used by the limiters in AppServiceProvider. Plain numbers, not
 * environment variables, like the timeouts in config/services.php: changing
 * them is a code change. A minute, hour or day starts with the first counted
 * request, not on the clock (e.g. not at midnight).
 */
return [
    // "Suggest priority", per person. A click counts once it is past the
    // limits, even if it then fails (invalid text, the AI switched off, or
    // Claude doesn't answer; decision 5b). A click refused by a limit
    // doesn't count.
    'ai_suggestions_per_minute' => 5,
    'ai_suggestions_per_day' => 30,

    // All people together: an upper bound for the AI costs of one day.
    'ai_suggestions_per_day_total' => 300,

    // Saving a report, per person.
    'reports_per_hour' => 10,

    // Signing in (handing over the Firebase token), per IP address. A demo
    // value: on a campus network many people can share one address.
    'sign_ins_per_minute' => 20,
];
