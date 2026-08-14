<?php
require __DIR__ . '/vendor/autoload.php';
use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\IOFactory;

if (session_status() === PHP_SESSION_NONE) { session_start(); }

include __DIR__ . '/../config/database/connect.php';

$error_log_path = __DIR__ . '/../logs/error_log.txt';
function logError($message) {
    global $error_log_path;
    file_put_contents($error_log_path, date('[Y-m-d H:i:s] ') . $message . PHP_EOL, FILE_APPEND);
}

// ── Token-gebaseerde toegang (voor Google Docs Viewer) ────────────────────
define('TOKEN_SECRET', 'talentflow_cv_preview_2025');

// ── GET: preview via file ID (vanuit manage_consultant_files.php) ─────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id']) && !isset($_GET['action'])) {

    if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
        http_response_code(403); exit('Unauthorized.');
    }

    $file_id = (int)$_GET['id'];

    $stmt = $pdo->prepare("
        SELECT file_name, original_name, file_path
        FROM consultant_files
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $file_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row['file_name']) {
        http_response_code(404); exit('File not found.');
    }

    // file_path is "/uploads/58/683196f873120_file.docx" → strip leading slash
    $relative_path = ltrim($row['file_path'], '/');  // "uploads/58/683196f873120_file.docx"
    $file_name     = basename($row['file_name']);     // "683196f873120_file.docx"
    $ext           = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Token gebaseerd op het volledige relatieve pad (uniek per bestand)
    $token = sha1($relative_path . TOKEN_SECRET);

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? '';
    $script   = $_SERVER['SCRIPT_NAME'] ?? '/admin/recruite/preview_cv.php';

    if (in_array($ext, ['doc', 'docx'], true)) {
        $url = $protocol . '://' . $host . $script
             . '?action=preview&file=' . urlencode($relative_path)
             . '&token=' . urlencode($token);
        header('Location: ' . $url);
        exit();
    } elseif ($ext === 'pdf') {
        $url = $protocol . '://' . $host . $script
             . '?action=raw&file=' . urlencode($relative_path)
             . '&token=' . urlencode($token);
        header('Location: ' . $url);
        exit();
    } else {
        http_response_code(415); exit('Unsupported file type.');
    }
}

// ── POST: CV upload verwerken ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {

    header('Content-Type: application/json; charset=utf-8');
    ini_set('display_errors', 0);

    if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
        echo json_encode(['error' => 'Unauthorized.']); exit;
    }

    if ($_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [UPLOAD_ERR_INI_SIZE=>'File exceeds server limit.',UPLOAD_ERR_FORM_SIZE=>'File exceeds form limit.',UPLOAD_ERR_PARTIAL=>'Partially uploaded.',UPLOAD_ERR_NO_FILE=>'No file uploaded.',UPLOAD_ERR_NO_TMP_DIR=>'Missing temp folder.',UPLOAD_ERR_CANT_WRITE=>'Failed to write.',UPLOAD_ERR_EXTENSION=>'Extension stopped upload.'];
        echo json_encode(['error' => $uploadErrors[$_FILES['resume']['error']] ?? 'Upload failed.']); exit;
    }

    $upload_dir    = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $original_name = basename($_FILES['resume']['name']);
    $file_ext      = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $file_name     = uniqid() . '_' . $original_name;
    $file_path     = $upload_dir . $file_name;

    if (!move_uploaded_file($_FILES['resume']['tmp_name'], $file_path)) {
        echo json_encode(['error' => 'Failed to upload file.']); exit;
    }

    $text      = '';
    $directory = 'uploads/' . $file_name;
    $is_word   = in_array($file_ext, ['doc', 'docx'], true);
    $is_pdf    = $file_ext === 'pdf';

    if ($is_word) {
        try {
            $phpWord = IOFactory::load($file_path);
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
                        $text .= $element->getText() . ' ';
                    } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
                        foreach ($element->getElements() as $child) {
                            if ($child instanceof \PhpOffice\PhpWord\Element\Text) $text .= $child->getText() . ' ';
                        }
                    }
                }
            }
        } catch (Exception $e) { logError("Word parsing: " . $e->getMessage()); }

        $token       = sha1($directory . TOKEN_SECRET);
        $protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host        = $_SERVER['HTTP_HOST'] ?? '';
        $script      = $_SERVER['SCRIPT_NAME'] ?? '/admin/recruite/preview_cv.php';
        $rawUrl      = $protocol . '://' . $host . $script . '?action=raw&file=' . urlencode($directory) . '&token=' . urlencode($token);
        $preview_url = 'https://docs.google.com/viewer?url=' . urlencode($rawUrl) . '&embedded=true';
        $pdf_directory = null;

    } elseif ($is_pdf) {
        try {
            $pdf  = (new Parser())->parseFile($file_path);
            $text = $pdf->getText();
        } catch (Exception $e) {
            echo json_encode(['error' => 'Failed to extract text from PDF.']); exit;
        }

        $token       = sha1($directory . TOKEN_SECRET);
        $protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host        = $_SERVER['HTTP_HOST'] ?? '';
        $script      = $_SERVER['SCRIPT_NAME'] ?? '/admin/recruite/preview_cv.php';
        $preview_url = $protocol . '://' . $host . $script . '?action=raw&file=' . urlencode($directory) . '&token=' . urlencode($token);
        $pdf_directory = $directory;

    } else {
        echo json_encode(['error' => 'Unsupported file type. Upload a PDF or Word document.']); exit;
    }

    // Tekst normaliseren
    $text = trim(preg_replace('/\s+/', ' ', $text));
    if (mb_strlen($text) < 30) {
        echo json_encode(['error' => 'No readable text found in the file.']); exit;
    }

    // Eenvoudige parsers
    function findEmail(string $t): string { preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',$t,$m); return trim($m[0]??''); }
    function findPhone(string $t): string { foreach(['/(?:\+32|0032)\s?[0-9]{1,3}(?:[\s.\-\/]?[0-9]{2,3}){2,4}/','/0[1-9](?:[\s.\-\/]?[0-9]{2,3}){3,4}/'] as $p){if(preg_match($p,$t,$m))return trim($m[0]);} return ''; }
    function findBirthdate(string $t): string { foreach(['/\b(\d{4}-\d{2}-\d{2})\b/','/\b(\d{2}[\/\-\.]\d{2}[\/\-\.]\d{4})\b/'] as $p){if(preg_match($p,$t,$m)){$raw=$m[1];if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$raw))return $raw;$n=str_replace(['.','/'],['-','-'],$raw);$dt=DateTime::createFromFormat('d-m-Y',$n);if($dt)return $dt->format('Y-m-d');}} return ''; }
    function findName(string $t, string $e=''): array { $lines=preg_split('/\n+/',$t);$skip=['curriculum vitae','cv','resume','ervaring','opleiding','vaardigheden','talen','profiel','contact'];foreach($lines as $l){$l=trim($l);if($l===''||mb_strlen($l)<3||mb_strlen($l)>80)continue;$low=mb_strtolower($l);$s=false;foreach($skip as $w){if(str_contains($low,$w)){$s=true;break;}}if($s)continue;if(preg_match('/^[A-ZÀ-ÿ][A-Za-zÀ-ÿ\'\-]+(?:\s+[A-ZÀ-ÿ][A-Za-zÀ-ÿ\'\-]+){1,3}$/u',$l)){$p=preg_split('/\s+/',$l,2);return['first_name'=>$p[0]??'','last_name'=>$p[1]??''];}}if($e!==''){$loc=preg_replace('/[.\-_]+/',' ',preg_replace('/[^a-zA-Z.\-_]/',' ',explode('@',$e)[0]));$p=preg_split('/\s+/',ucwords(trim($loc)),2);return['first_name'=>$p[0]??'','last_name'=>$p[1]??''];}return['first_name'=>'','last_name'=>'']; }
    function findAddress(string $t): string { foreach(preg_split('/\n+/',$t) as $l){$l=trim($l);if(preg_match('/\b\d{4}\b/',$l)&&preg_match('/\b(straat|laan|lei|weg|steenweg|avenue|road|rue|boulevard)\b/i',$l))return $l;}foreach(preg_split('/\n+/',$t) as $l){$l=trim($l);if(preg_match('/\b\d{4}\b/',$l)&&mb_strlen($l)>=8)return $l;}return ''; }
    function findLanguages(string $t): string { $k=['Nederlands','Frans','Engels','Duits','Spaans','Arabisch','Turks','Italiaans'];$f=[];foreach($k as $l){if(preg_match('/\b'.preg_quote($l,'/').'\\b/i',$t))$f[]=$l;}return implode(', ',array_map(fn($l)=>$l.', Basic',$f)); }
    function findSkills(string $t): array { $k=['Excel','Word','PowerPoint','Outlook','SAP','Python','JavaScript','PHP','HTML','CSS','SQL','Git','Laravel'];$f=[];foreach($k as $s){if(preg_match('/\b'.preg_quote($s,'/').'\\b/i',$t))$f[]=$s;}return array_values(array_unique($f)); }
    function findDiplomas(string $t): array { $h=[];foreach(preg_split('/\n+/',$t) as $l){$l=trim($l);if(preg_match('/\b(bachelor|master|secundair|diploma|opleiding|graduaat|certificaat)\b/i',$l))$h[]=$l;}return array_slice(array_values(array_unique($h)),0,10); }
    function findWorkExperience(string $t): array { $i=[];foreach(preg_split('/\n+/',$t) as $l){$l=trim($l);if($l==='')continue;if(preg_match('/\b(19|20)\d{2}\b/',$l))$i[]=['position'=>$l,'company'=>''];}return array_slice($i,0,10); }

    $email = findEmail($text);
    $name  = findName($text, $email);

    echo json_encode([
        'first_name'      => $name['first_name'],
        'last_name'       => $name['last_name'],
        'email'           => $email,
        'birthdate'       => findBirthdate($text),
        'phone_number'    => findPhone($text),
        'diplomas'        => findDiplomas($text),
        'languages'       => findLanguages($text),
        'skills'          => findSkills($text),
        'work_experience' => findWorkExperience($text),
        'address'         => findAddress($text),
        'directory'       => $directory,
        'pdf_directory'   => $pdf_directory,
        'preview_url'     => $preview_url,
        'file_type'       => $is_word ? 'word' : 'pdf',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── GET: bestand serveren (raw) of Word preview pagina tonen ─────────────
$action    = $_GET['action'] ?? 'preview';
$file_name = $_GET['file'] ?? '';
$token     = $_GET['token'] ?? '';

if ($file_name === '' || $token !== sha1($file_name . TOKEN_SECRET)) {
    http_response_code(403); exit('Unauthorized.');
}

// Ondersteunt zowel flat "uploads/file.pdf" als submap "uploads/58/file.docx"
$project_root  = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
$absolute_path = $project_root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file_name);
$ext           = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

if (!is_file($absolute_path)) { http_response_code(404); exit('File not found.'); }

// Raw serveren (voor Google Docs Viewer of directe iframe)
if ($action === 'raw') {
    if ($ext === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($file_name) . '"');
    } elseif ($ext === 'docx') {
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: inline; filename="' . basename($file_name) . '"');
    } else {
        header('Content-Type: application/msword');
        header('Content-Disposition: inline; filename="' . basename($file_name) . '"');
    }
    header('Content-Length: ' . filesize($absolute_path));
    header('Cache-Control: public, max-age=600');
    readfile($absolute_path);
    exit();
}

// Word preview pagina
if (in_array($ext, ['doc', 'docx'], true)) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? '';
    $script   = $_SERVER['SCRIPT_NAME'] ?? '/admin/recruite/preview_cv.php';
    $rawUrl   = $protocol . '://' . $host . $script . '?action=raw&file=' . urlencode($file_name) . '&token=' . urlencode($token);
    $dlUrl    = $protocol . '://' . $host . $script . '?action=download&file=' . urlencode($file_name) . '&token=' . urlencode($token);
    $gdocsUrl = 'https://docs.google.com/viewer?url=' . urlencode($rawUrl) . '&embedded=true';
    ?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(basename($file_name)) ?></title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f1f1f1; display:flex; flex-direction:column; height:100vh; }
        .toolbar { background:#fff; border-bottom:1px solid #ddd; padding:10px 16px; display:flex; align-items:center; justify-content:space-between; flex-shrink:0; }
        .toolbar .name { font-size:0.95rem; font-weight:600; color:#333; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:70%; }
        .toolbar a { background:#2563eb; color:#fff; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:0.85rem; }
        .toolbar a:hover { background:#1d4ed8; }
        .viewer { flex:1; position:relative; }
        iframe { width:100%; height:100%; border:none; }
        .loading { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; color:#666; font-size:0.9rem; }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="name"><?= htmlspecialchars(basename($file_name)) ?></span>
        <a href="<?= htmlspecialchars($dlUrl) ?>">Download</a>
    </div>
    <div class="viewer">
        <div class="loading" id="loading">Preview laden...</div>
        <iframe src="<?= htmlspecialchars($gdocsUrl) ?>" onload="document.getElementById('loading').style.display='none'"></iframe>
    </div>
</body>
</html>
    <?php
    exit();
}

// Download fallback
if ($action === 'download') {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file_name) . '"');
    header('Content-Length: ' . filesize($absolute_path));
    readfile($absolute_path);
    exit();
}