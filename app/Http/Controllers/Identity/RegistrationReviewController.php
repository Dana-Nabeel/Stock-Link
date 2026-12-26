<?php

namespace App\Http\Controllers\Identity;

use App\Domain\Identity\ApproveRegistration;
use App\Domain\Identity\DecisionError;
use App\Domain\Identity\RejectRegistration;
use App\Domain\Shared\Result;
use App\Http\ApiResponse;
use App\Infrastructure\Identity\Queries\PendingRegistrations;
use App\Infrastructure\Identity\Queries\RegistrationDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 14, administrator only: the pending queue, one registration's details, approve and reject. A registration is
 * addressed by its applicant's user id; an id that is not a whole number is NotFound like any other.
 */
final class RegistrationReviewController
{
    public function queue(Request $request, PendingRegistrations $queue): JsonResponse
    {
        $page = $request->query('page', '1');
        $page = is_string($page) && ctype_digit($page) ? (int) $page : 1;
        $result = $queue->page($page);

        return new JsonResponse([
            'items' => array_map(fn (array $row) => [
                'id' => (int) $row['user_id'],
                'role' => $row['role'],
                'name' => $row['name'],
                'business_name' => $row['business_name'],
                'license_number' => $row['license_number'],
            ], $result['items']),
            'total' => $result['total'],
        ]);
    }

    public function show(string $registration, RegistrationDetails $details): JsonResponse
    {
        $found = ctype_digit($registration) ? $details->forUser((int) $registration) : null;

        return $found === null ? ApiResponse::error('NotFound', 404) : new JsonResponse($found);
    }

    public function approve(Request $request, string $registration, ApproveRegistration $approve): JsonResponse
    {
        if (! ctype_digit($registration)) {
            return ApiResponse::error('NotFound', 404);
        }

        return self::answer($approve((int) $registration, self::administrator($request)), 'RegistrationApproved');
    }

    public function reject(Request $request, string $registration, RejectRegistration $reject): JsonResponse
    {
        if (! ctype_digit($registration)) {
            return ApiResponse::error('NotFound', 404);
        }
        $reason = $request->json('reason', $request->input('reason'));

        return self::answer(
            $reject((int) $registration, self::administrator($request), is_string($reason) ? $reason : null),
            'RegistrationRejected',
        );
    }

    /** @param  Result<null, DecisionError>  $result */
    private static function answer(Result $result, string $success): JsonResponse
    {
        return match ($result->error) {
            null => ApiResponse::success($success),
            DecisionError::NotFound => ApiResponse::error('NotFound', 404),
            DecisionError::NotPending => ApiResponse::error('NotPending', 409),
            DecisionError::ValidationFailed => ApiResponse::validationFailed($result->details['errors']),
        };
    }

    private static function administrator(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
