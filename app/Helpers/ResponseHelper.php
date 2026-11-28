<?php
/** JSON / HTML responses. */

class ResponseHelper
{
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok(array $data = [], ?string $message = null): void
    {
        $payload = ['success' => true];
        if ($message !== null)
            $payload['message'] = $message;
        self::json(array_merge($payload, $data));
    }

    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        self::json(['success' => false, 'message' => $message, 'errors' => $errors], $status);
    }
}
