<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Response;

/** Consistent JSON error envelope: {"error": {"status": 422, "message": "...", "fields": {...}}} */
final class ApiResponse
{
    public static function error(int $status, string $message, array $extra = []): Response
    {
        return Response::json(['error' => ['status' => $status, 'message' => $message] + $extra], $status);
    }

    /** @param array<string, string> $fields */
    public static function validation(array $fields, string $message = 'The given data was invalid.'): Response
    {
        return self::error(422, $message, ['fields' => $fields]);
    }
}
