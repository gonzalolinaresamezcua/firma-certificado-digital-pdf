<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

$token = sanitizeToken((string) ($_GET['token'] ?? ''));
$name = (string) ($_GET['name'] ?? 'documento_firmado.pdf');

if (strlen($token) !== 32) {
    http_response_code(400);
    echo 'Token inválido.';
    exit;
}

$path = resolveSignedPath($token);
if ($path === null) {
    http_response_code(404);
    echo 'Archivo no encontrado.';
    exit;
}

$safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name) ?: 'documento_firmado.pdf';
if (!str_ends_with(strtolower($safeName), '.pdf')) {
    $safeName .= '.pdf';
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $safeName . '"');
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: no-store');

readfile($path);
exit;
