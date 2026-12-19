<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One-time form tokens for money-critical submissions (orders, payments,
 * checkout, bookings, shop registration). A double-click, refresh-resubmit
 * or back-button replay can never create a duplicate record: each issued
 * token is consumed on first use.
 *
 * Semantics:
 *  - A rendered form always carries a token. The first submit consumes
 *    it; a replay carrying the same (now consumed) token is rejected.
 *  - Up to 5 live tokens per form, so opening the form in a second tab
 *    does not invalidate the first tab.
 *  - A request with no token never rendered the form (CSRF still
 *    applies in the browser) and is allowed, keeping direct/test posts
 *    working. Browser replays always resend the hidden token field,
 *    so they are still caught.
 */
class FormToken
{
    private const MAX_LIVE_TOKENS = 5;

    public static function issue(string $form): string
    {
        $token = Str::random(40);
        $tokens = session()->get("form_token.{$form}", []);
        $tokens = is_array($tokens) ? $tokens : [$tokens];
        $tokens[] = $token;
        session()->put("form_token.{$form}", array_slice($tokens, -self::MAX_LIVE_TOKENS));

        return $token;
    }

    public static function field(string $form): string
    {
        return '<input type="hidden" name="form_token" value="' . e(self::issue($form)) . '">';
    }

    /**
     * Consume the token. Returns true when this submission is the first
     * use of an issued token (or carries no token at all).
     */
    public static function consume(Request $request, string $form): bool
    {
        $given = (string) $request->input('form_token', '');

        if ($given === '') {
            return true;
        }

        $tokens = session()->get("form_token.{$form}", []);
        $tokens = is_array($tokens) ? $tokens : [$tokens];

        foreach ($tokens as $index => $expected) {
            if (hash_equals((string) $expected, $given)) {
                unset($tokens[$index]);
                session()->put("form_token.{$form}", array_values($tokens));

                return true;
            }
        }

        return false;
    }
}
