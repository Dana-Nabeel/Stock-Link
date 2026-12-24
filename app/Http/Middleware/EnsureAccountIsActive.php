<?php

namespace App\Http\Middleware;

use App\Domain\Identity\Ports\AccountRepository;
use App\Http\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Spec 4.1 "Sessions": every authenticated request reads the account again. An account that was suspended, or is no
 * longer approved, gets Unauthenticated and its session is deleted, so it stays out after being restored.
 */
final readonly class EnsureAccountIsActive
{
    public function __construct(private AccountRepository $accounts) {}

    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->user()?->getAuthIdentifier();
        $account = is_numeric($id) ? $this->accounts->findById((int) $id) : null;

        if ($account === null || $account->refusal() !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return ApiResponse::error('Unauthenticated', 401);
        }

        return $next($request);
    }
}
