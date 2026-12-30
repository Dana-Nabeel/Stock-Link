<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\AccountError;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\DeactivateAccount;
use App\Domain\Identity\ReactivateAccount;
use App\Domain\Shared\Result;
use App\Http\ApiResponse;
use App\Infrastructure\Identity\Queries\AccountDetails;
use App\Infrastructure\Identity\Queries\ApprovedAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 11, administrator only: the approved accounts, one account's details, deactivate and reactivate. An account is
 * addressed by its user id; an id that is not a whole number is NotFound like any other.
 */
final class AccountController
{
    /** Reads `page`, `search` (part of the business name) and `status`; an unknown value is ignored. */
    public function index(Request $request, ApprovedAccounts $accounts): JsonResponse
    {
        $search = $request->query('search');
        $status = $request->query('status');

        return new JsonResponse($accounts->page(
            self::page($request),
            is_string($search) ? $search : '',
            is_string($status) ? AccountStatus::tryFrom($status) : null,
        ));
    }

    public function show(string $account, AccountDetails $details): JsonResponse
    {
        $found = $details->forUser(self::id($account));

        return $found === null ? ApiResponse::error('NotFound', 404) : new JsonResponse($found);
    }

    public function deactivate(Request $request, string $account, DeactivateAccount $deactivate): JsonResponse
    {
        return self::answer($deactivate(self::id($account), self::administrator($request)), 'AccountDeactivated');
    }

    public function reactivate(Request $request, string $account, ReactivateAccount $reactivate): JsonResponse
    {
        return self::answer($reactivate(self::id($account), self::administrator($request)), 'AccountReactivated');
    }

    /** @param  Result<null, AccountError>  $result */
    private static function answer(Result $result, string $success): JsonResponse
    {
        return match ($result->error) {
            null => ApiResponse::success($success),
            AccountError::NotFound => ApiResponse::error('NotFound', 404),
            AccountError::CannotDeactivateAdmin => ApiResponse::error('CannotDeactivateAdmin', 403),
            // The usual text of this code speaks to the account's owner; here an administrator reads it.
            AccountError::NotApproved => ApiResponse::error('NotApproved', 403, message: (string) __('identity.AccountNotApproved')),
            AccountError::AlreadySuspended => ApiResponse::error('AlreadySuspended', 409),
            AccountError::AlreadyActive => ApiResponse::error('AlreadyActive', 409),
        };
    }

    /** 0, which is no account, for a text that is not a whole number. */
    private static function id(string $account): int
    {
        return ctype_digit($account) ? (int) $account : 0;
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

    private static function administrator(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
