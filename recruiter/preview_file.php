<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['type_id']) || !in_array((int)$_SESSION['type_id'], [1, 2], true)) {
    http_response_code(403);
    exit('Unauthorized access.');
}

include __DIR__ . '/../config/database/connect.php';

if (!isset($_GET['id'])) {
    http_response_code(400);
    exit('Missing file id.');
}

$file_id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT id, original_name, file_path
    FROM consultant_files
    WHERE id = :id
    LIMIT 1
");
$stmt->execute(['id' => $file_id]);
$file = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$file) {
    http_response_code(404);
    exit('File not found.');
}

$baseDir = realpath(__DIR__ . '/../');
if ($baseDir === false) {
    http_response_code(500);
    exit('Base directory not found.');
}

$absolutePath = realpath($baseDir . '/' . ltrim((string)$file['file_path'], '/'));

if ($absolutePath === false || !is_file($absolutePath)) {
    http_response_code(404);
    exit('File not found.');
}

$baseDirNorm = str_replace('\\', '/', $baseDir);
$filePathNorm = str_replace('\\', '/', $absolutePath);

if (strpos($filePathNorm, $baseDirNorm) !== 0) {
    http_response_code(403);
    exit('Invalid file path.');
}

$extension = strtolower(pathinfo((string)$file['original_name'], PATHINFO_EXTENSION));

$mimeTypes = [
    'pdf'  => 'application/pdf',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'txt'  => 'text/plain; charset=UTF-8',
];

if (!isset($mimeTypes[$extension])) {
    http_response_code(415);
    exit('Preview not available for this file type.');
}

// Extra check voor PDF: bestaat het echt uit een PDF?
if ($extension === 'pdf') {
    $fh = fopen($absolutePath, 'rb');
    $firstBytes = $fh ? fread($fh, 5) : false;
    if ($fh) {
        fclose($fh);
    }

    if ($firstBytes !== '%PDF-') {
        http_response_code(500);
        exit('Invalid PDF file.');
    }
}

// Verwijder alle output buffers zodat er geen extra tekst vóór de file komt
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $mimeTypes[$extension]);
header('Content-Disposition: inline; filename="' . basename((string)$file['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Content-Length liever alleen zetten als zeker
$filesize = filesize($absolutePath);
if ($filesize !== false) {
    header('Content-Length: ' . $filesize);
}

$handle = fopen($absolutePath, 'rb');
if ($handle === false) {
    http_response_code(500);
    exit('Failed to open file.');
}

fpassthru($handle);
fclose($handle);
exit();