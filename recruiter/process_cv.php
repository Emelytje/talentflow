<?php
require __DIR__ . '/vendor/autoload.php';
include '../config/ai/openai.php';
use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\IOFactory;

session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

$error_log_path = __DIR__ . '/../logs/error_log.txt';

function logError($message) {
    global $error_log_path;
    $log_dir = dirname($error_log_path);
    if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
    file_put_contents($error_log_path, date('[Y-m-d H:i:s] ') . $message . PHP_EOL, FILE_APPEND);
}

function curlBase(): array {
    $host     = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
    $is_local = in_array($host, ['localhost', '127.0.0.1', '::1']) || str_contains($host, 'localhost');
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_FOLLOWLOCATION => true,
    ];
    if ($is_local) {
        $opts[CURLOPT_SSL_VERIFYPEER] = false;
        $opts[CURLOPT_SSL_VERIFYHOST] = 0;
    }
    return $opts;
}

// ─── ConvertAPI: PDF → DOCX ──────────────────────────────────────────────────
function convertPdfToDocxViaConvertAPI(string $pdf_path, string $upload_dir): ?string {
    $api_secret = '3xQjngRZSdRSjGjRXJnCxeuslvlLcGEZ';

    $ch = curl_init('https://v2.convertapi.com/convert/pdf/to/docx?Secret=' . $api_secret);
    curl_setopt_array($ch, curlBase() + [
        CURLOPT_POST       => true,
        CURLOPT_TIMEOUT    => 120,
        CURLOPT_POSTFIELDS => [
            'File' => new CURLFile($pdf_path, 'application/pdf', basename($pdf_path)),
        ],
    ]);

    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);

    logError("ConvertAPI - HTTP: $http_code, cURL: $curl_err");

    if ($curl_err || $http_code !== 200) {
        logError("ConvertAPI fout: " . substr($response, 0, 300));
        return null;
    }

    $result = json_decode($response, true);

    // ConvertAPI geeft base64-geëncodeerde bestanden terug
    $file_data_b64 = $result['Files'][0]['FileData'] ?? null;
    $file_name_out = $result['Files'][0]['FileName'] ?? 'converted.docx';

    if (!$file_data_b64) {
        logError("ConvertAPI: geen FileData in response.");
        return null;
    }

    $docx_path = $upload_dir . pathinfo($pdf_path, PATHINFO_FILENAME) . '_converted.docx';
    file_put_contents($docx_path, base64_decode($file_data_b64));
    logError("ConvertAPI: DOCX opgeslagen (" . filesize($docx_path) . " bytes): $docx_path");
    return $docx_path;
}

// ─── DOCX tekst extractie ─────────────────────────────────────────────────────
function extractTextFromDocx(string $file_path): string {
    $text = '';
    try {
        $phpWord = IOFactory::load($file_path);
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
                    $text .= $element->getText() . ' ';
                } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
                    foreach ($element->getElements() as $child) {
                        if ($child instanceof \PhpOffice\PhpWord\Element\Text) {
                            $text .= $child->getText() . ' ';
                        }
                    }
                }
            }
        }
    } catch (Exception $e) {
        logError("DOCX extractie fout: " . $e->getMessage());
    }
    return $text;
}

// ─── Hoofd logica ─────────────────────────────────────────────────────────────
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['resume'])) {
        echo json_encode(['error' => 'Invalid request.']); exit;
    }

    if ($_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form limit.',
            UPLOAD_ERR_PARTIAL    => 'File only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write to disk.',
            UPLOAD_ERR_EXTENSION  => 'PHP extension stopped upload.',
        ];
        echo json_encode(['error' => $uploadErrors[$_FILES['resume']['error']] ?? 'Upload failed.']); exit;
    }

    $upload_dir = __DIR__ . '/../uploads/';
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
        $text = extractTextFromDocx($file_path);

        $base_url    = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $file_url    = $base_url . '/' . ltrim($directory, '/');
        $preview_url = 'https://docs.google.com/viewer?url=' . urlencode($file_url) . '&embedded=true';
        $pdf_directory = null;

    } elseif ($is_pdf) {

        // Stap 1: PdfParser (werkt voor tekst-PDFs)
        try {
            $parser = new Parser();
            $pdf    = $parser->parseFile($file_path);
            $text   = $pdf->getText();
            logError("PdfParser: " . mb_strlen(trim($text)) . " tekens.");
        } catch (Exception $e) {
            logError("PdfParser fout: " . $e->getMessage());
        }

        // Stap 2: ConvertAPI fallback (PDF → DOCX)
        if (mb_strlen(trim($text)) < 50) {
            logError("ConvertAPI fallback starten.");
            $docx_path = convertPdfToDocxViaConvertAPI($file_path, $upload_dir);

            if ($docx_path && file_exists($docx_path)) {
                $docx_text = extractTextFromDocx($docx_path);
                logError("ConvertAPI + PhpWord: " . mb_strlen(trim($docx_text)) . " tekens.");

                if (mb_strlen(trim($docx_text)) >= 50) {
                    $text      = $docx_text;
                    $directory = 'uploads/' . basename($docx_path);
                    $is_word   = true;
                }
            } else {
                logError("ConvertAPI mislukt.");
            }
        }

        $base_url    = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $file_url    = $base_url . '/' . ltrim($directory, '/');
        $preview_url = $is_word
            ? 'https://docs.google.com/viewer?url=' . urlencode($file_url) . '&embedded=true'
            : $file_url;
        $pdf_directory = $is_word ? null : $directory;

    } else {
        echo json_encode(['error' => 'Unsupported file type. Upload a PDF or Word document.']); exit;
    }

    if (empty(trim($text))) {
        echo json_encode(['error' => 'No text found in the file. The PDF may be scanned or image-based.']); exit;
    }

    try {
        $openai          = new OpenAI();
        $structured_data = $openai->analyzeCV($text);

        if ($structured_data === null) {
            echo json_encode(['error' => 'Failed to process text with OpenAI.']); exit;
        }

        $structured_data['directory']     = $directory;
        $structured_data['pdf_directory'] = $pdf_directory ?? null;
        $structured_data['preview_url']   = $preview_url;
        $structured_data['file_type']     = $is_word ? 'word' : 'pdf';

        if (isset($structured_data['programming_languages_and_software'])) {
            $structured_data['skills'] = $structured_data['programming_languages_and_software'];
            unset($structured_data['programming_languages_and_software']);
        }

        logError("Structured Data: " . json_encode($structured_data));
        echo json_encode($structured_data);
        exit;

    } catch (Exception $e) {
        logError("OpenAI error: " . $e->getMessage());
        echo json_encode(['error' => 'Failed to process with OpenAI.']); exit;
    }

} catch (Throwable $e) {
    logError("Unexpected error: " . $e->getMessage());
    echo json_encode(['error' => 'Unexpected server error: ' . $e->getMessage()]); exit;
}