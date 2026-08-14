<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include __DIR__ . '/../config/database/connect.php';

$type   = $_GET['type'] ?? '';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? 'preview';
$token  = $_GET['token'] ?? '';

// Token-based access for Google Docs Viewer (no session needed)
// Token = sha1 of id + type + secret
define('TOKEN_SECRET', 'talentflow_preview_2025');
$valid_token = sha1($id . $type . TOKEN_SECRET);

$authenticated = (isset($_SESSION['type_id']) && in_array((int)$_SESSION['type_id'], [1, 2], true))
              || ($token === $valid_token);

if (!$authenticated) { http_response_code(403); exit('Unauthorized.'); }

if ($id <= 0 || !in_array($type, ['consultant', 'customer'])) {
    http_response_code(400); exit('Invalid request.');
}

$stmt = $pdo->prepare(
    $type === 'consultant'
        ? "SELECT file_name, file_path FROM consultant_contracts WHERE id = :id LIMIT 1"
        : "SELECT file_name, file_path FROM customer_contracts WHERE id = :id LIMIT 1"
);
$stmt->execute(['id' => $id]);
$file = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$file) { http_response_code(404); exit('File not found.'); }

$root          = realpath(__DIR__ . '/../') ?: (__DIR__ . '/../');
$absolute_path = rtrim(str_replace('\\', '/', $root), '/') . '/' . ltrim(str_replace('\\', '/', $file['file_path']), '/');
$ext           = strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION));
$filename      = basename($file['file_name']);

if (!is_file($absolute_path)) { http_response_code(404); exit('File not found on disk.'); }

// ── PDF: inline ────────────────────────────────────────────────────────────
if ($ext === 'pdf') {
    if ($action === 'download') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
    } else {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
    }
    header('Content-Length: ' . filesize($absolute_path));
    header('Cache-Control: private, max-age=0');
    readfile($absolute_path);
    exit();
}

// ── Word: Google Docs Viewer with token ───────────────────────────────────
if (in_array($ext, ['doc', 'docx'], true)) {

    // Raw serve (called by Google Docs Viewer using token)
    if ($action === 'raw') {
        $mime = $ext === 'docx'
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/msword';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($absolute_path));
        header('Cache-Control: public, max-age=600');
        readfile($absolute_path);
        exit();
    }

    // Download
    if ($action === 'download') {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($absolute_path));
        readfile($absolute_path);
        exit();
    }

    // Build URLs
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? '';
    $script   = $_SERVER['SCRIPT_NAME'] ?? '/admin/preview_contract.php';
    $rawUrl   = $protocol . '://' . $host . $script
              . '?type=' . urlencode($type)
              . '&id=' . $id
              . '&action=raw'
              . '&token=' . urlencode($valid_token);
    $dlUrl    = $protocol . '://' . $host . $script
              . '?type=' . urlencode($type)
              . '&id=' . $id
              . '&action=download'
              . '&token=' . urlencode($valid_token);
    $gdocsUrl = 'https://docs.google.com/viewer?url=' . urlencode($rawUrl) . '&embedded=true';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($filename) ?></title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f1f1f1; display:flex; flex-direction:column; height:100vh; }
        .toolbar { background:#fff; border-bottom:1px solid #ddd; padding:10px 16px; display:flex; align-items:center; justify-content:space-between; flex-shrink:0; }
        .toolbar .name { font-size:0.95rem; font-weight:600; color:#333; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:70%; }
        .toolbar a { background:#2563eb; color:#fff; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:0.85rem; white-space:nowrap; }
        .toolbar a:hover { background:#1d4ed8; }
        .viewer { flex:1; position:relative; }
        iframe { width:100%; height:100%; border:none; }
        .loading { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; color:#666; font-size:0.9rem; }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="name"><?= htmlspecialchars($filename) ?></span>
        <a href="<?= htmlspecialchars($dlUrl) ?>">Download</a>
    </div>
    <div class="viewer">
        <div class="loading" id="loading">Loading preview...</div>
        <iframe src="<?= htmlspecialchars($gdocsUrl) ?>" onload="document.getElementById('loading').style.display='none'"></iframe>
    </div>
</body>
</html>
    <?php
    exit();
}

// Other → download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($absolute_path));
readfile($absolute_path);
exit();