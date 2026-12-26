<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;

/** Every API answer is `{code, message, details}`; the message is in the request language (spec 4.0). */
final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string|int>  $headers
     */
    public static function error(string $code, int $status, array $details = [], array $headers = []): JsonResponse
    {
        return self::body($code, (string) __('errors.'.$code), $status, $details, $headers);
    }

    /** The message comes from the `$group` language file (`identity`, `catalog`). */
    public static function success(string $code, int $status = 200, string $group = 'identity'): JsonResponse
    {
        return self::body($code, (string) __($group.'.'.$code), $status, [], []);
    }

    /**
     * Turns domain field reasons into messages: `{field: message}` under `details.errors`.
     *
     * @param  array<string, string>  $reasons
     */
    public static function validationFailed(array $reasons): JsonResponse
    {
        $errors = [];
        foreach ($reasons as $field => $reason) {
            $errors[$field] = (string) __('identity.reasons.'.$reason, ['field' => __('identity.fields.'.$field)]);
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
