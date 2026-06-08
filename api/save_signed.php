<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
}

ensureDirectories();

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['success' => false, 'message' => 'JSON inválido.'], 400);
}

$token = sanitizeToken((string) ($input['token'] ?? ''));
$signedBase64 = (string) ($input['signedBase64'] ?? '');
$filename = (string) ($input['filename'] ?? 'documento_firmado.pdf');

if (strlen($token) !== 32) {
    jsonResponse(['success' => false, 'message' => 'Token inválido.'], 400);
}

if ($signedBase64 === '') {
    jsonResponse(['success' => false, 'message' => 'No se recibió el PDF firmado.'], 400);
}

$signedBinary = base64_decode($signedBase64, true);
if ($signedBinary === false || !str_starts_with($signedBinary, '%PDF')) {
    jsonResponse(['success' => false, 'message' => 'El PDF firmado recibido no es válido.'], 422);
}

if (strlen($signedBinary) > MAX_FILE_SIZE) {
    jsonResponse(['success' => false, 'message' => 'El PDF firmado supera el tamaño máximo permitido.'], 422);
}

$signedPath = SIGNED_DIR . '/' . $token . '_firmado.pdf';
if (file_put_contents($signedPath, $signedBinary) === false) {
    jsonResponse(['success' => false, 'message' => 'No se pudo guardar el PDF firmado.'], 500);
}

$safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'documento_firmado.pdf';
if (!str_ends_with(strtolower($safeName), '.pdf')) {
    $safeName .= '.pdf';
}

jsonResponse([
    'success' => true,
    'token' => $token,
    'filename' => $safeName,
    'downloadUrl' => 'api/download.php?token=' . urlencode($token) . '&name=' . urlencode($safeName),
]);
