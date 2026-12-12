<?php

namespace App\Exceptions;

use Exception;

/**
 * The ID token failed one of Firebase's checks (expired, wrong project, bad
 * signature, …). Expected when someone sends a forged or old token, so it is
 * logged as a warning, not as an error.
 */
class InvalidFirebaseToken extends Exception {}
