<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;

/** Every API answer is `{code, message, details}`; the message is in the request language (spec 4.0). */
final class ApiResponse
{
    /**
     * The message is the code's text in `errors`, unless `$message` says it better for this reader.
     *
     * @param  array<string, mixed>  $details
     * @param  array<string, string|int>  $headers
     */
    public static function error(string $code, int $status, array $details = [], array $headers = [], ?string $message = null): JsonResponse
    {
        return self::body($code, $message ?? (string) __('errors.'.$code), $status, $details, $headers);
    }

    /**
     * The message comes from the `$group` language file (`identity`, `catalog`).
     *
     * @param  array<string, mixed>  $details
     */
    public static function success(string $code, int $status = 200, string $group = 'identity', array $details = []): JsonResponse
    {
        return self::body($code, (string) __($group.'.'.$code), $status, $details, []);
    }

    /**
     * Turns domain field reasons into messages: `{field: message}` under `details.errors`. Field names come from
     * `$fields` (`identity.fields`, or `catalog.fields` for products, whose `name` is the product name).
     *
     * @param  array<string, string>  $reasons
     */
    public static function validationFailed(array $reasons, string $fields = 'identity.fields'): JsonResponse
    {
        $errors = [];
        foreach ($reasons as $field => $reason) {
            $errors[$field] = (string) __('identity.reasons.'.$reason, ['field' => __($fields.'.'.$field)]);
        }

        return self::error('ValidationFailed', 422, ['errors' => $errors]);
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string|int>  $headers
     */
    private static function body(string $code, string $message, int $status, array $details, array $headers): JsonResponse
    {
        return new JsonResponse(
            ['code' => $code, 'message' => $message, 'details' => (object) $details],
            $status,
            $headers,
        );
    }
}
