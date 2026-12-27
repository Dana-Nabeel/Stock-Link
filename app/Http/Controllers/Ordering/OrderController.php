<?php

namespace App\Http\Controllers\Ordering;

use App\Domain\Ordering\PlacedOrder;
use App\Domain\Ordering\SubmitCart;
use App\Domain\Ordering\SubmitError;
use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Story 6, store owner only: submits the logged-in store's cart. The key comes in the `Idempotency-Key` header; a
 * repeated request answers 200 with the first result (AC 6.5).
 */
final class OrderController
{
    public function submit(Request $request, SubmitCart $submit): JsonResponse
    {
        $result = $submit(
            (int) $request->user()?->getAuthIdentifier(),
            $request->header('Idempotency-Key'),
            $request->json('note'),
        );
        if ($result->ok) {
            return ApiResponse::success('OrdersSubmitted', $result->value->replayed ? 200 : 201, 'ordering', [
                'orders' => array_map(fn (PlacedOrder $order) => [
                    'reference' => $order->reference,
                    'business_name' => $order->businessName,
                    'total' => $order->total,
                ], $result->value->orders),
            ]);
        }

        return match ($result->error) {
            SubmitError::IdempotencyKeyRequired => ApiResponse::error('IdempotencyKeyRequired', 400),
            SubmitError::ValidationFailed => ApiResponse::validationFailed($result->details['errors'], 'ordering.order_fields'),
            SubmitError::RateLimited => ApiResponse::error('RateLimited', 429, headers: ['Retry-After' => $result->details['retry_after']]),
            SubmitError::IdempotencyKeyReused => ApiResponse::error('IdempotencyKeyReused', 409),
            SubmitError::CartEmpty => ApiResponse::error('CartEmpty', 409),
            SubmitError::CartChanged => ApiResponse::error('CartChanged', 409, $result->details),
            SubmitError::ReferenceSequenceExhausted, null => ApiResponse::error('ReferenceSequenceExhausted', 503),
        };
    }
}
