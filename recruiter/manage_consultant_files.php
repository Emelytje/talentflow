<?php
session_start();

if (!isset($_SESSION['type_id']) || !in_array((int)$_SESSION['type_id'], [1, 2], true)) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include __DIR__ . '/../config/database/connect.php';

define('CLOUDCONVERT_API_KEY', 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIxIiwianRpIjoiNTNjZTY3YWZjYzQ3YjY0MjViODdiZTRkMDFjODE1MGVjMGMzMDYxODg3NTE1N2U3NjY1NjNhOTBkNTU5N2ZiNGM2YzQ2NzYzMDMzODNiOTMiLCJpYXQiOjE3NzQzNTE0MjQuNTE3NDgsIm5iZiI6MTc3NDM1MTQyNC41MTc0ODEsImV4cCI6NDkzMDAyNTAyNC41MTA0NDgsInN1YiI6Ijc0ODMwNTI5Iiwic2NvcGVzIjpbInRhc2sucmVhZCIsInRhc2sud3JpdGUiXX0.Xg3lpS5lvC8WNhVybQTwNH4P6GweAt-JlD9W9v0lnDS1_KW7S5UQBY2IQ-wTZ-Ec-ShkoiHwGBTBsWsaPQ0Y9d80MoxuMv1LGBxBkSeFFubztAmgtwio1zo_AZ3tRiDPJLVfduNL9RNMPDUScXI8xlGa8vL6ehqcApmnELm7T-JXgdPe145eR7Df3LfpUqObHM142qb6SxRbQyJ4NZGxsF0mbsqKqDPm5TAthZBLFpwK2i2q62yncA5p3KAbjJ1AncDhM6eEdEerdOaCmSQ3s7PMYuu7BsCN-Xm-Peeh48sIpOAHFtNRBKLhar6AgfycwuTnMeLGJBw2whEMrT3WPSSfTlcQIuWiwnnvwMnD5-bF9-ZdIDva24KOgHlH72xn0HB51OzO_BWVDFVGia9Un8aH-EIauG69n-uzs-LF4xeg1C9N1KNZ3LF10Q8ml6M3wt_IvubslhJjkAbxEPmhlWK0EyD8oDiP_koeVhtCkj0M04zr-4DC_L1NY2j0Bts0i6WTD8Amycg-qsBLlF3xvp_Euedl757GO0aEncC4FigOwF2glkp85_mD5kUlLsDI_nESnPe11tG5yxHQXVucaLZQse89qEJTFtt4rJj8Lpm-TYcS8fjuNxQ14NhrJ1t84h0mRfYcjmRyZEtTjgyZokKhB1DwtY9wv-87j0r5_ok');

if (!isset($_GET['consultant_id'])) {
    header("Location: bekijk_consultants.php?error=Select a consultant.");
    exit();
}

$consultant_id  = (int)$_GET['consultant_id'];
$current_folder = isset($_GET['folder']) ? trim((string)$_GET['folder']) : '';

$stmt = $pdo->prepare("SELECT first_name, last_name FROM consultant WHERE id = :id");
$stmt->execute(['id' => $consultant_id]);
$consultant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$consultant) {
    header("Location: bekijk_consultants.php?error=Consultant not found.");
    exit();
}

function redirectWithMessage(int $consultant_id, string $folder, string $type, string $message): void
{
    $url = "manage_consultant_files.php?consultant_id={$consultant_id}";
    if ($folder !== '') $url .= "&folder=" . urlencode($folder);
    $url .= "&{$type}=" . urlencode($message);
    header("Location: {$url}");
    exit();
}

function projectRoot(): string
{
    return realpath(__DIR__ . '/../') ?: (__DIR__ . '/../');
}

function baseUploadDir(int $consultant_id): string
{
    return projectRoot() . "/uploads/{$consultant_id}";
}

function currentUploadDir(int $consultant_id, string $folder): string
{
    return baseUploadDir($consultant_id) . ($folder !== '' ? '/' . $folder : '');
}

function ensureDir(string $dir): bool
{
    return is_dir($dir) || mkdir($dir, 0777, true);
}

function normalizeDbPath(string $absolutePath): string
{
    $root = str_replace('\\', '/', projectRoot());
    $absolutePath = str_replace('\\', '/', $absolutePath);
    return ltrim(str_replace($root, '', $absolutePath), '/');
}

function safeRelativePath(string $path): bool
{
    $path = str_replace('\\', '/', $path);
    if (strpos($path, "\0") !== false) return false;
    if (preg_match('#(^|/)\.\.(/|$)#', $path)) return false;
    return true;
}

function insertFolderRecord(PDO $pdo, int $consultant_id, string $folder_name): void
{
    if ($folder_name === '') return;
    $check = $pdo->prepare("SELECT id FROM consultant_files WHERE consultant_id = :consultant_id AND folder_name = :folder_name AND file_name IS NULL LIMIT 1");
    $check->execute(['consultant_id' => $consultant_id, 'folder_name' => $folder_name]);
    if ($check->fetch()) return;
    $stmt = $pdo->prepare("INSERT INTO consultant_files (consultant_id, folder_name, file_name, original_name, file_path, uploaded_at) VALUES (:consultant_id, :folder_name, NULL, NULL, NULL, NOW())");
    $stmt->execute(['consultant_id' => $consultant_id, 'folder_name' => $folder_name]);
}

function insertFolderTree(PDO $pdo, int $consultant_id, string $folder_name): void
{
    $folder_name = trim($folder_name, '/');
    if ($folder_name === '') return;
    $parts = explode('/', $folder_name);
    $running = '';
    foreach ($parts as $part) {
        $running = $running === '' ? $part : $running . '/' . $part;
        insertFolderRecord($pdo, $consultant_id, $running);
    }
}

function insertFileRecord(PDO $pdo, int $consultant_id, string $folder_name, string $file_name, string $original_name, string $file_path): void
{
    $stmt = $pdo->prepare("INSERT INTO consultant_files (consultant_id, folder_name, file_name, original_name, file_path, uploaded_at) VALUES (:consultant_id, :folder_name, :file_name, :original_name, :file_path, NOW())");
    $stmt->execute(['consultant_id' => $consultant_id, 'folder_name' => $folder_name, 'file_name' => $file_name, 'original_name' => $original_name, 'file_path' => $file_path]);
}

function convertWordToPdfAndStore(PDO $pdo, int $consultant_id, string $folder_name, string $source_file_path, string $original_name, string $output_dir): bool
{
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    if (!in_array($extension, ['doc', 'docx'], true)) return false;
    if (!is_file($source_file_path)) { error_log('CloudConvert: source file not found: ' . $source_file_path); return false; }
    if (!ensureDir($output_dir)) { error_log('CloudConvert: output dir not available: ' . $output_dir); return false; }

    $apiKey = CLOUDCONVERT_API_KEY;
    if ($apiKey === '') { error_log('CloudConvert: API key is not set.'); return false; }

    // Stap 1: Maak job aan
    $jobPayload = json_encode([
        'tasks' => [
            'upload-file'  => ['operation' => 'import/upload'],
            'convert-file' => ['operation' => 'convert', 'input' => 'upload-file', 'input_format' => $extension, 'output_format' => 'pdf'],
            'export-file'  => ['operation' => 'export/url', 'input' => 'convert-file'],
        ],
    ]);

    $ch = curl_init('https://api.cloudconvert.com/v2/jobs');
    curl_setopt_array($ch, [
        CURLOPT_SSL_VERIFYPEER => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_SSL_VERIFYHOST => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $jobPayload,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('CloudConvert: failed to create job. HTTP ' . $httpCode . ' — ' . $curlErr . ' — ' . $response);
        return false;
    }

    $job = json_decode($response, true);
    if (!isset($job['data']['tasks']) || !is_array($job['data']['tasks'])) {
        error_log('CloudConvert: invalid job response: ' . $response);
        return false;
    }

    $tasks = [];
    foreach ($job['data']['tasks'] as $task) {
        if (isset($task['name'])) $tasks[$task['name']] = $task;
    }

    // Stap 2: Upload Word bestand
    $uploadTask = $tasks['upload-file'] ?? null;
    if (!$uploadTask || !isset($uploadTask['result']['form']['url'])) {
        error_log('CloudConvert: upload task/form missing: ' . print_r($uploadTask, true));
        return false;
    }

    $uploadUrl    = $uploadTask['result']['form']['url'];
    // CloudConvert gebruikt 'fields' of 'parameters' afhankelijk van versie
    $uploadFields = $uploadTask['result']['form']['fields'] ?? $uploadTask['result']['form']['parameters'] ?? [];

    $postFields         = $uploadFields;
    $postFields['file'] = new CURLFile($source_file_path, 'application/octet-stream', basename($original_name));

    $ch = curl_init($uploadUrl);
    curl_setopt_array($ch, [
        CURLOPT_SSL_VERIFYPEER => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_SSL_VERIFYHOST => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postFields,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $uploadResponse = curl_exec($ch);
    $uploadHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $uploadCurlErr  = curl_error($ch);
    curl_close($ch);

    if ($uploadResponse === false || $uploadHttpCode >= 300) {
        error_log('CloudConvert upload failed. HTTP ' . $uploadHttpCode . ' — ' . $uploadCurlErr . ' — ' . $uploadResponse);
        return false;
    }

    // Stap 3: Polling tot job klaar is (max 60 sec)
    $jobId     = $job['data']['id'] ?? null;
    if (!$jobId) { error_log('CloudConvert: job ID missing.'); return false; }

    $exportUrl = null;

    for ($try = 0; $try < 20; $try++) {
        sleep(3);

        $ch = curl_init('https://api.cloudconvert.com/v2/jobs/' . $jobId);
        curl_setopt_array($ch, [
            CURLOPT_SSL_VERIFYPEER => false,  // SSL fix voor WAMP/lokaal
            CURLOPT_SSL_VERIFYHOST => false,  // SSL fix voor WAMP/lokaal
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $statusResponse = curl_exec($ch);
        $statusHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $statusCurlErr  = curl_error($ch);
        curl_close($ch);

        if ($statusResponse === false || $statusHttpCode >= 300) {
            error_log('CloudConvert status check failed. HTTP ' . $statusHttpCode . ' — ' . $statusCurlErr);
            return false;
        }

        $statusData = json_decode($statusResponse, true);
        $status     = $statusData['data']['status'] ?? '';

        if ($status === 'error') { error_log('CloudConvert: job failed — ' . $statusResponse); return false; }

        if ($status === 'finished') {
            foreach (($statusData['data']['tasks'] ?? []) as $task) {
                if (($task['name'] ?? '') === 'export-file' && isset($task['result']['files'][0]['url'])) {
                    $exportUrl = $task['result']['files'][0]['url'];
                    break;
                }
            }
            break;
        }
    }

    if ($exportUrl === null) { error_log('CloudConvert: timed out waiting for result.'); return false; }

    // Stap 4: Download PDF en sla op
    $ch = curl_init($exportUrl);
    curl_setopt_array($ch, [
        CURLOPT_SSL_VERIFYPEER => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_SSL_VERIFYHOST => false,  // SSL fix voor WAMP/lokaal
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $pdfData     = curl_exec($ch);
    $pdfHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $pdfCurlErr  = curl_error($ch);
    curl_close($ch);

    if ($pdfData === false || $pdfHttpCode >= 300 || strlen($pdfData) === 0) {
        error_log('CloudConvert: failed to download PDF. HTTP ' . $pdfHttpCode . ' — ' . $pdfCurlErr);
        return false;
    }

    $pdfOriginalName = pathinfo($original_name, PATHINFO_FILENAME) . '.pdf';
    $pdfStoredName   = uniqid('', true) . '_' . $pdfOriginalName;
    $finalPdfPath    = rtrim($output_dir, '/\\') . '/' . $pdfStoredName;

    if (file_put_contents($finalPdfPath, $pdfData) === false) {
        error_log('CloudConvert: failed to write PDF to disk.');
        return false;
    }

    insertFileRecord($pdo, $consultant_id, $folder_name, $pdfStoredName, $pdfOriginalName, normalizeDbPath($finalPdfPath));
    return true;
}

function deleteDirectoryRecursive(string $folder_path): bool
{
    if (!is_dir($folder_path)) return false;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder_path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) {
        if ($item->isDir()) { if (!@rmdir($item->getRealPath())) return false; }
        else                { if (!@unlink($item->getRealPath())) return false; }
    }
    return @rmdir($folder_path);
}

// Folder creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['folder_name']) && !isset($_FILES['files']) && !isset($_FILES['folder_files'])) {
    $new_folder_name = trim((string)$_POST['folder_name']);
    if ($new_folder_name === '') redirectWithMessage($consultant_id, $current_folder, 'error', 'Folder name cannot be empty.');
    if (!preg_match('/^[^\/\\\\:*?"<>|]+$/', $new_folder_name)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Invalid folder name.');
    $parent_dir      = currentUploadDir($consultant_id, $current_folder);
    $new_folder_path = $parent_dir . '/' . $new_folder_name;
    if (!ensureDir($parent_dir)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Failed to create parent directory.');
    if (is_dir($new_folder_path)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Folder already exists.');
    if (!mkdir($new_folder_path, 0777, true)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Failed to create folder.');
    $folder_db_path = ($current_folder !== '' ? $current_folder . '/' : '') . $new_folder_name;
    insertFolderRecord($pdo, $consultant_id, $folder_db_path);
    redirectWithMessage($consultant_id, $current_folder, 'success', 'Folder created successfully.');
}

// Folder deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_folder_name'])) {
    $folder_name = trim((string)$_POST['delete_folder_name']);
    if (!safeRelativePath($folder_name)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Invalid folder path.');
    $base_dir = realpath(baseUploadDir($consultant_id));
    if ($base_dir === false) redirectWithMessage($consultant_id, $current_folder, 'error', 'Base upload directory not found.');
    $folder_path = realpath($base_dir . '/' . $folder_name);
    if ($folder_path === false || strpos(str_replace('\\', '/', $folder_path), str_replace('\\', '/', $base_dir)) !== 0 || !is_dir($folder_path)) {
        redirectWithMessage($consultant_id, $current_folder, 'error', 'Invalid folder path.');
    }
    if (!deleteDirectoryRecursive($folder_path)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Failed to delete folder.');
    $stmt = $pdo->prepare("DELETE FROM consultant_files WHERE consultant_id = :cid AND (folder_name = :folder_name OR folder_name LIKE :folder_like)");
    $stmt->execute(['cid' => $consultant_id, 'folder_name' => $folder_name, 'folder_like' => $folder_name . '/%']);
    $parent_folder = dirname($folder_name);
    if ($parent_folder === '.') $parent_folder = '';
    redirectWithMessage($consultant_id, $parent_folder, 'success', 'Folder deleted successfully.');
}

// Single/multi file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    $upload_dir = currentUploadDir($consultant_id, $current_folder);
    if (!ensureDir($upload_dir)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Failed to create upload directory.');
    $files_array = $_FILES['files'];
    $uploaded = 0;
    $converted = 0;
    $uploaded_names = [];
    for ($i = 0; $i < count($files_array['name']); $i++) {
        if (empty($files_array['name'][$i])) continue;
        $original_name = basename((string)$files_array['name'][$i]);
        $tmp_name      = $files_array['tmp_name'][$i];
        $error         = (int)$files_array['error'][$i];
        if ($error !== UPLOAD_ERR_OK) continue;
        $stored_name = uniqid('', true) . '_' . $original_name;
        $target_path = $upload_dir . '/' . $stored_name;
        if (!move_uploaded_file($tmp_name, $target_path)) continue;
        insertFileRecord($pdo, $consultant_id, $current_folder, $stored_name, $original_name, normalizeDbPath($target_path));
        $uploaded_names[] = $original_name;
        $uploaded++;
        if (convertWordToPdfAndStore($pdo, $consultant_id, $current_folder, $target_path, $original_name, $upload_dir)) $converted++;
    }
    if ($uploaded === 0) redirectWithMessage($consultant_id, $current_folder, 'error', 'No files were uploaded.');
    include_once __DIR__ . '/activity_logger.php';
    $consultant_name = trim($consultant['first_name'] . ' ' . $consultant['last_name']);
    foreach ($uploaded_names as $uname) {
        log_activity($pdo, 'bestand_geupload', 'bestand', $consultant_id, $consultant_name, $uname);
    }
    $message = $converted > 0 ? "Files uploaded successfully. {$converted} Word file(s) converted to PDF." : "Files uploaded successfully.";
    redirectWithMessage($consultant_id, $current_folder, 'success', $message);
}

// Folder upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['folder_files'])) {
    $upload_dir = currentUploadDir($consultant_id, $current_folder);
    if (!ensureDir($upload_dir)) redirectWithMessage($consultant_id, $current_folder, 'error', 'Failed to create upload directory.');
    $files_array = $_FILES['folder_files'];
    $uploaded = 0;
    $converted = 0;
    $uploaded_names = [];
    for ($i = 0; $i < count($files_array['name']); $i++) {
        if (empty($files_array['name'][$i])) continue;
        $browser_relative_path = str_replace('\\', '/', (string)$files_array['name'][$i]);
        if (!safeRelativePath($browser_relative_path)) continue;
        $original_name = basename($browser_relative_path);
        $tmp_name      = $files_array['tmp_name'][$i];
        $error         = (int)$files_array['error'][$i];
        if ($error !== UPLOAD_ERR_OK) continue;
        $sub_path = dirname($browser_relative_path);
        if ($sub_path === '.') $sub_path = '';
        $db_folder       = trim(($current_folder !== '' ? $current_folder . '/' : '') . $sub_path, '/');
        $physical_folder = $upload_dir . ($sub_path !== '' ? '/' . $sub_path : '');
        if (!ensureDir($physical_folder)) continue;
        insertFolderTree($pdo, $consultant_id, $db_folder);
        $stored_name = uniqid('', true) . '_' . $original_name;
        $target_path = $physical_folder . '/' . $stored_name;
        if (!move_uploaded_file($tmp_name, $target_path)) continue;
        insertFileRecord($pdo, $consultant_id, $db_folder, $stored_name, $original_name, normalizeDbPath($target_path));
        $uploaded_names[] = $original_name;
        $uploaded++;
        if (convertWordToPdfAndStore($pdo, $consultant_id, $db_folder, $target_path, $original_name, $physical_folder)) $converted++;
    }
    if ($uploaded === 0) redirectWithMessage($consultant_id, $current_folder, 'error', 'No folder files were uploaded.');
    include_once __DIR__ . '/activity_logger.php';
    $consultant_name = trim($consultant['first_name'] . ' ' . $consultant['last_name']);
    foreach ($uploaded_names as $uname) {
        log_activity($pdo, 'bestand_geupload', 'bestand', $consultant_id, $consultant_name, $uname);
    }
    $message = $converted > 0 ? "Folder uploaded successfully. {$converted} Word file(s) converted to PDF." : "Folder uploaded successfully.";
    redirectWithMessage($consultant_id, $current_folder, 'success', $message);
}

// File delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file_id'])) {
    $file_id = (int)$_POST['delete_file_id'];
    $stmt = $pdo->prepare("SELECT id, file_path FROM consultant_files WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $file_id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$file) redirectWithMessage($consultant_id, $current_folder, 'error', 'File not found.');
    $absolute_path = projectRoot() . '/' . ltrim((string)$file['file_path'], '/');
    if (is_file($absolute_path)) @unlink($absolute_path);
    $stmt = $pdo->prepare("DELETE FROM consultant_files WHERE id = :id");
    $stmt->execute(['id' => $file_id]);
    redirectWithMessage($consultant_id, $current_folder, 'success', 'File deleted successfully.');
}

// File download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_file_id'])) {
    $file_id = (int)$_POST['download_file_id'];
    $stmt = $pdo->prepare("SELECT file_name, original_name, file_path FROM consultant_files WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $file_id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$file) redirectWithMessage($consultant_id, $current_folder, 'error', 'File not found.');
    $absolute_path = projectRoot() . '/' . ltrim((string)$file['file_path'], '/');
    if (!is_file($absolute_path)) redirectWithMessage($consultant_id, $current_folder, 'error', 'File not found on disk.');
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename((string)$file['original_name']) . '"');
    header('Content-Length: ' . filesize($absolute_path));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Expires: 0');
    readfile($absolute_path);
    exit();
}

// Load folders/files
if ($current_folder === '') {
    $folders_stmt = $pdo->prepare("SELECT DISTINCT folder_name FROM consultant_files WHERE consultant_id = :cid AND folder_name != '' AND folder_name NOT LIKE '%/%' ORDER BY folder_name ASC");
    $folders_stmt->execute(['cid' => $consultant_id]);
} else {
    $folders_stmt = $pdo->prepare("SELECT DISTINCT folder_name FROM consultant_files WHERE consultant_id = :cid AND folder_name LIKE CONCAT(:fld, '/%') AND folder_name NOT LIKE CONCAT(:fld, '/%/%') ORDER BY folder_name ASC");
    $folders_stmt->execute(['cid' => $consultant_id, 'fld' => $current_folder]);
}
$folders = $folders_stmt->fetchAll(PDO::FETCH_ASSOC);

$files_stmt = $pdo->prepare("SELECT id, folder_name, file_name, original_name, file_path FROM consultant_files WHERE consultant_id = :cid AND folder_name = :fld AND file_name IS NOT NULL AND file_name != '' ORDER BY original_name ASC");
$files_stmt->execute(['cid' => $consultant_id, 'fld' => $current_folder]);
$files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
<!-- TalentFlow forest remap -->
<script>
tailwind.config={darkMode:'class',theme:{extend:{colors:{
indigo:{50:'#eef3ef',100:'#d6e2da',200:'#adc5b5',300:'#7fa389',400:'#568063',500:'#3a6647',600:'#2c5238',700:'#234a34',800:'#1c3a29',900:'#16301f',950:'#0f2116'},
forest:{50:'#eef3ef',100:'#d6e2da',200:'#adc5b5',300:'#7fa389',400:'#568063',500:'#3a6647',600:'#2c5238',700:'#234a34',800:'#1c3a29',900:'#16301f',950:'#0f2116'},
copper:{50:'#f8f1ea',100:'#ead8c4',200:'#d7b592',300:'#c49463',400:'#b3793f',500:'#8b5e3c',600:'#754d31',700:'#5f3e28',800:'#4a3020',900:'#3a261a'},
cream:{50:'#faf7f0',100:'#f5f1e8',200:'#ece5d5',300:'#ddd2ba'}}}}};
</script>
<style>
html:not(.dark) body{background-color:#f5f1e8;}
html:not(.dark) .bg-gray-50{background-color:#faf7f0;}
html:not(.dark) .bg-gray-100{background-color:#f1ebdd;}
</style>

    <style>
        .icon { display: inline-block; width: 24px; height: 24px; margin-right: 8px; vertical-align: middle; }
        .icon-folder { background: url('../icons/folder-icon.png') no-repeat center center; background-size: contain; }
        .icon-file   { background: url('../icons/file-icon.png') no-repeat center center; background-size: contain; }
    </style>
</head>
<body class="bg-red-50 text-gray-800">
    <div class="flex h-screen">
        <aside class="w-64 bg-red-600 p-4 flex flex-col">
            <h1 class="text-xl font-bold mb-4 text-white">File Manager</h1>
            <nav>
                <ul>
                    <li class="mb-2">
                        <a href="manage_consultant_files.php?consultant_id=<?= $consultant_id ?>" class="block px-4 py-2 bg-red-500 rounded text-white hover:bg-red-400">My Files</a>
                    </li>
                    <li class="mb-2">
                        <form method="POST" class="flex items-center">
                            <input type="text" name="folder_name" placeholder="New Folder" class="w-full px-2 py-1 rounded bg-red-500 text-white placeholder-red-200">
                            <button type="submit" class="ml-2 bg-red-700 text-white px-4 py-2 rounded hover:bg-red-600">Create</button>
                        </form>
                    </li>
                </ul>
            </nav>
            <div class="mt-auto">
                <p class="text-sm text-red-200">Uploads consultant #<?= $consultant_id ?></p>
            </div>
        </aside>

        <main class="flex-1 p-6 overflow-auto">
            <div class="flex justify-between items-center flex-wrap gap-3">
                <h2 class="text-2xl font-bold text-red-700">
                    Files for <?= htmlspecialchars($consultant['first_name'] . ' ' . $consultant['last_name']) ?>
                </h2>
                <div class="flex flex-wrap gap-2 items-center">
                    <a href="bekijk_consultants.php" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-400">Home</a>
                    <?php if ($current_folder !== ''): ?>
                        <?php $parent_folder = dirname($current_folder) === '.' ? '' : dirname($current_folder); ?>
                        <a href="manage_consultant_files.php?consultant_id=<?= $consultant_id ?>&folder=<?= urlencode($parent_folder) ?>" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-400">Back</a>
                    <?php endif; ?>
                    <form method="POST" enctype="multipart/form-data" class="flex items-center" id="uploadForm">
                        <input type="file" id="filesInput" name="files[]" multiple class="text-gray-800">
                        <button type="submit" class="ml-2 bg-red-700 text-white px-4 py-2 rounded hover:bg-red-600">Upload Files</button>
                    </form>
                    <form method="POST" enctype="multipart/form-data" class="flex items-center" id="uploadFolderForm">
                        <input type="file" id="folderFilesInput" name="folder_files[]" multiple webkitdirectory directory class="text-gray-800">
                        <button type="submit" class="ml-2 bg-red-700 text-white px-4 py-2 rounded hover:bg-red-600">Upload Folder</button>
                    </form>
                </div>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="mt-4 bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded">
                    <?= htmlspecialchars((string)$_GET['success']) ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="mt-4 bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded">
                    <?= htmlspecialchars((string)$_GET['error']) ?>
                </div>
            <?php endif; ?>

            <div id="progressBarContainer" class="mt-4 hidden">
                <div class="w-full bg-red-300 rounded">
                    <div id="progressBar" class="bg-red-700 text-xs leading-none py-1 text-center text-white rounded" style="width: 0%;">0%</div>
                </div>
            </div>

            <div class="mt-4 bg-white p-4 rounded shadow">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th class="text-left text-red-700 py-2">Name</th>
                            <th class="text-left text-red-700 py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($folders as $folder): ?>
                            <tr class="border-t">
                                <td class="py-2">
                                    <a href="manage_consultant_files.php?consultant_id=<?= $consultant_id ?>&folder=<?= urlencode($folder['folder_name']) ?>" class="text-red-600 hover:underline">
                                        <span class="icon icon-folder"></span><?= htmlspecialchars(basename($folder['folder_name'])) ?>
                                    </a>
                                </td>
                                <td class="py-2">
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this folder and all contents?')">
                                        <input type="hidden" name="delete_folder_name" value="<?= htmlspecialchars($folder['folder_name']) ?>">
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php foreach ($files as $file): ?>
                            <?php
                            $preview_id = (int)$file['id'];
                            $file_ext   = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
                            if (in_array($file_ext, ['doc', 'docx'], true)) {
                                $pdf_name = pathinfo($file['original_name'], PATHINFO_FILENAME) . '.pdf';
                                $stmt_pdf = $pdo->prepare("SELECT id FROM consultant_files WHERE consultant_id = :cid AND folder_name = :folder_name AND original_name = :pdf_name ORDER BY id DESC LIMIT 1");
                                $stmt_pdf->execute(['cid' => $consultant_id, 'folder_name' => $file['folder_name'], 'pdf_name' => $pdf_name]);
                                $pdf = $stmt_pdf->fetch(PDO::FETCH_ASSOC);
                                if ($pdf) $preview_id = (int)$pdf['id'];
                            }
                            ?>
                            <tr class="border-t">
                                <td class="text-gray-800 py-2">
                                    <span class="icon icon-file"></span>
                                    <?= htmlspecialchars($file['original_name']) ?>
                                </td>
                                <td class="py-2">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="download_file_id" value="<?= (int)$file['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:underline">Download</button>
                                    </form>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this file?')">
                                        <input type="hidden" name="delete_file_id" value="<?= (int)$file['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:underline ml-2">Delete</button>
                                    </form>
                                    <button type="button" class="text-forest-600 hover:underline ml-2" onclick="previewFile(<?= $preview_id ?>)">Preview</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (empty($folders) && empty($files)): ?>
                    <p class="text-gray-500 text-center mt-4">No files or folders found in this directory.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        const progressBarContainer = document.getElementById('progressBarContainer');
        const progressBar          = document.getElementById('progressBar');

        function uploadFormAjax(form) {
            if (!form) return;
            const formData = new FormData(form);
            const xhr      = new XMLHttpRequest();
            xhr.open('POST', window.location.href, true);
            xhr.upload.onprogress = function (event) {
                if (event.lengthComputable) {
                    const pct = Math.round((event.loaded / event.total) * 100);
                    progressBar.style.width = pct + '%';
                    progressBar.textContent = pct + '%';
                }
            };
            xhr.onloadstart = function () {
                progressBarContainer.classList.remove('hidden');
                progressBar.style.width = '0%';
                progressBar.textContent = '0%';
            };
            xhr.onload  = function () {
                if (xhr.status >= 200 && xhr.status < 400) { window.location.reload(); }
                else { alert('Upload failed.'); }
            };
            xhr.onerror = function () { alert('Upload failed.'); };
            xhr.send(formData);
        }

        const uploadForm       = document.getElementById('uploadForm');
        const uploadFolderForm = document.getElementById('uploadFolderForm');
        const filesInput       = document.getElementById('filesInput');
        const folderFilesInput = document.getElementById('folderFilesInput');

        if (filesInput && uploadForm) {
            filesInput.addEventListener('change', function () {
                if (filesInput.files.length > 0) uploadFormAjax(uploadForm);
            });
        }
        if (folderFilesInput && uploadFolderForm) {
            folderFilesInput.addEventListener('change', function () {
                if (folderFilesInput.files.length > 0) uploadFormAjax(uploadFolderForm);
            });
        }

        function previewFile(fileId) {
            window.open('preview_cv.php?id=' + fileId, '_blank', 'width=1000,height=700');
        }
    </script>
</body>
</html>