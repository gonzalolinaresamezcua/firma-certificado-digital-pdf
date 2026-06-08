<?php
declare(strict_types=1);

const UPLOAD_DIR = __DIR__ . '/uploads';
const SIGNED_DIR = __DIR__ . '/signed';
const MAX_FILE_SIZE = 15 * 1024 * 1024;

function ensureDirectories(): void
{
    foreach ([UPLOAD_DIR, SIGNED_DIR] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }
}

function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function generateToken(): string
{
    return bin2hex(random_bytes(16));
}

function sanitizeToken(string $token): string
{
    return preg_replace('/[^a-f0-9]/', '', strtolower($token)) ?? '';
}

function resolveUploadPath(string $token): ?string
{
    $token = sanitizeToken($token);
    if (strlen($token) !== 32) {
        return null;
    }

    $path = UPLOAD_DIR . '/' . $token . '.pdf';
    return is_file($path) ? $path : null;
}

function resolveSignedPath(string $token): ?string
{
    $token = sanitizeToken($token);
    if (strlen($token) !== 32) {
        return null;
    }

    $path = SIGNED_DIR . '/' . $token . '_firmado.pdf';
    return is_file($path) ? $path : null;
}

function isValidPdf(string $path): bool
{
    if (!is_readable($path)) {
        return false;
    }

    $header = file_get_contents($path, false, null, 0, 4);
    return $header === '%PDF';
}
