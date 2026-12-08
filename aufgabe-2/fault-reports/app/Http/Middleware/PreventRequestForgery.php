<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;

/**
 * Laravel's protection against cross-site request forgery, unchanged, but
 * without the XSRF-TOKEN cookie (Part E, decision (a)).
 *
 * Laravel sets that cookie on every response "primarily as a developer
 * convenience" for JavaScript libraries such as Axios, which read it and send
 * it back as a header. This app doesn't: its forms send the token as a hidden
 * field (@csrf). Under § 25 TDDDG, storing information in the browser without
 * consent is allowed only where it is strictly necessary, and a cookie nothing
 * uses isn't (research.md topic 14).
 */
class PreventRequestForgery extends Middleware
{
    /**
     * Don't set the XSRF-TOKEN cookie on responses.
     *
     * @var bool
     */
    protected $addHttpCookie = false;
}
