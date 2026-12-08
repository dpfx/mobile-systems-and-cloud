<?php

namespace App\Exceptions;

use Anthropic\Messages\Message;
use RuntimeException;
use Throwable;

/**
 * No AI suggestion could be made. The message is safe to show to the person
 * using the form: it never names operator details such as the .env file
 * (finding AI-S6). What went wrong is in $case and in the log.
 */
class AiSuggestionFailed extends RuntimeException
{
    /** Probably temporary: the network, a timeout, an overloaded service or an unusable answer. */
    public const TRY_AGAIN = 'The AI could not suggest a priority right now. Please try again, or choose a priority yourself.';

    /** Needs the operator (switched off, no key, a rejected key or request), or the daily total for everyone was reached (AppServiceProvider). */
    public const UNAVAILABLE = 'AI suggestions are not available right now. Please choose a priority yourself.';

    /** This person's limit per minute or per day was reached, so no request was sent (decision 5b; the limiter in AppServiceProvider). */
    public const LIMIT_REACHED = 'You have reached the limit for AI suggestions for now. Please choose a priority yourself, or try again later.';

    /**
     * $answer is Claude's answer when the app refused it (an invalid answer,
     * a refusal, a stop at max_tokens), and $check the check it failed. Both
     * are for diagnosis, e.g. by php artisan ai:evaluate: the answer is never
     * shown and never logged, because its text can repeat the report
     * (review R1 of Part D).
     */
    public function __construct(
        public readonly string $case,
        string $message,
        ?Throwable $previous = null,
        public readonly ?Message $answer = null,
        public readonly ?string $check = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
