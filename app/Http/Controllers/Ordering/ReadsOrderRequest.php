<?php

namespace App\Http\Controllers\Ordering;

use Illuminate\Http\Request;

/** What the order routes read from a request: the order's id, the list's page and the logged-in user. */
trait ReadsOrderRequest
{
    /** 0, which is no order, for a text that is not a whole number. */
    private static function id(string $order): int
    {
        return ctype_digit($order) ? (int) $order : 0;
    }

    /** A page past any possible list (more than 9 digits) is out of range like page 0: an empty page. */
    private static function page(Request $request): int
    {
        $page = $request->query('page', '1');
        if (! is_string($page) || ! ctype_digit($page)) {
            return 1;
        }

        return strlen(ltrim($page, '0')) > 9 ? 0 : (int) $page;
    }

    private static function user(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
