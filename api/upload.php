<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
}

ensureDirectories();

if (!isset($_FILES['pdf'])) {
    jsonResponse(['success' => false, 'message' => 'No se recibió ningún PDF.'], 400);
}

$file = $_FILES['pdf'];
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'message' => 'Error al subir el archivo PDF.'], 400);
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
$size = (int) ($file['size'] ?? 0);

if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    jsonResponse(['success' => false, 'message' => 'El archivo temporal no es válido.'], 400);
}

if ($size <= 0 || $size > MAX_FILE_SIZE) {
    jsonResponse([
        'success' => false,
        'message' => 'El PDF debe tener un tamaño entre 1 byte y 15 MB.',
    ], 422);
}

if (!isValidPdf($tmpPath)) {
    jsonResponse(['success' => false, 'message' => 'El archivo subido no parece ser un PDF válido.'], 422);
}

$token = generateToken();
$destPath = UPLOAD_DIR . '/' . $token . '.pdf';

if (!move_uploaded_file($tmpPath, $destPath)) {
    jsonResponse(['success' => false, 'message' => 'No se pudo guardar el PDF en el servidor.'], 500);
}

$originalName = basename((string) ($file['name'] ?? 'documento.pdf'));
$originalName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName) ?: 'documento.pdf';

$pdfBase64 = base64_encode((string) file_get_contents($destPath));

jsonResponse([
    'success' => true,
    'token' => $token,
    'filename' => $originalName,
    'size' => $size,
    'pdfBase64' => $pdfBase64,
]);
