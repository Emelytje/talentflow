<?php
ini_set('memory_limit', '512M');
ini_set('max_execution_time', '300');
set_time_limit(300);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

include '../config/database/connect.php';
require '../config/ai/openai.php';
require 'vendor/autoload.php';

// Vertaal AJAX handler
if (isset($_GET['translate']) && isset($_POST['translate_text'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $text_to_translate = trim($_POST['translate_text'] ?? '');
    if ($text_to_translate === '') {
        echo json_encode(['error' => 'Geen tekst ontvangen.']);
        exit();
    }
    try {
        $openai = new OpenAI();
        $translated = $openai->translateToEnglish($text_to_translate);
        if ($translated) {
            echo json_encode(['translated' => $translated]);
        } else {
            echo json_encode(['error' => 'Vertaling mislukt. Controleer de API key.']);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit();
}

use Smalot\PdfParser\Parser;
use Smalot\PdfParser\Config as PdfConfig;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Style\Color;

if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2], true)) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

$debug_logs = [];
$ai_recommendations = [];
$ai_unsuitable = [];
$search_message = '';

if (!isset($pdo)) {
    die("Databaseverbinding mislukt.");
}

$raw_id = $_POST['id'] ?? $_GET['id'] ?? null;
if (!isset($raw_id) || !ctype_digit((string)$raw_id)) {
    die("Ongeldige vacature ID.");
}
$vacature_id = (int)$raw_id;

$query = "
    SELECT 
        v.id,
        v.name AS title, 
        v.description, 
        v.city AS location, 
        v.post_date, 
        v.directory, 
        p.title AS position_name,
        GROUP_CONCAT(CONCAT(c.first_name, ' ', c.last_name) SEPARATOR ', ') AS assigned_consultants
    FROM vacancy v
    LEFT JOIN position p ON v.position = p.id
    LEFT JOIN consultant_vacancy cv ON v.id = cv.vacancy_id
    LEFT JOIN consultant c ON cv.consultant_id = c.id
    WHERE v.id = :id
    GROUP BY v.id, v.name, v.description, v.city, v.post_date, v.directory, p.title
";
$stmt = $pdo->prepare($query);
$stmt->execute(['id' => $vacature_id]);
$vacature = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vacature) {
    die("Vacature niet gevonden.");
}

// Haal consultants op uit de consultant tabel
$query_consultants = "
    SELECT 
        id,
        first_name,
        last_name,
        email,
        place,
        phone_number,
        '' AS functie,
        directory
    FROM consultant
    WHERE directory IS NOT NULL
      AND TRIM(directory) <> ''
      AND (status IN ('Applied', 'Screening') OR status = '' OR status IS NULL)
";
$stmt = $pdo->prepare($query_consultants);
$stmt->execute();
$all_consultants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Neem 400 willekeurige kandidaten zodat iedereen een kans heeft
shuffle($all_consultants);
$consultants = array_slice($all_consultants, 0, 150);

// ─── Helper functions ────────────────────────────────────────────────────────

function safeText($value): string
{
    return trim((string)($value ?? ''));
}

function normalizeWhitespace(string $text): string
{
    $text = preg_replace('/\R/u', "\n", $text);
    $text = preg_replace('/[ \t]+/u', ' ', $text);
    $text = preg_replace("/\n{3,}/u", "\n\n", $text);
    return trim($text);
}

function normalizeFilenameForCompare(string $name): string
{
    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    if ($converted === false) {
        $converted = $name;
    }
    $converted = strtolower($converted);
    $converted = preg_replace('/[^a-z0-9._-]/', '', $converted);
    return $converted;
}

function normalizePathFromDirectory(string $directory): ?string
{
    $directory = trim($directory);
    if ($directory === '') {
        return null;
    }

    $directory = str_replace('\\', '/', $directory);

    // uploads staat in admin/uploads/, dit bestand in admin/recruite/
    $uploadsBase = realpath(__DIR__ . '/../uploads');
    if (!$uploadsBase || !is_dir($uploadsBase)) {
        return null;
    }
    $uploadsBase = $uploadsBase . DIRECTORY_SEPARATOR;

    // Strip eventuele 'uploads/' prefix uit de DB-waarde
    $relative = preg_replace('#^(\.\./)*uploads/#i', '', $directory);
    $relative = ltrim($relative, '/\\');

    // Poging 1: direct pad
    $fullPath = $uploadsBase . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (is_file($fullPath)) {
        return $fullPath;
    }

    // Poging 2: encoding fix (latin1 opgeslagen als UTF-8 in DB, bv. Ã® → î)
    $fixedRelative = mb_convert_encoding($relative, 'UTF-8', 'ISO-8859-1');
    $fullPathFixed = $uploadsBase . str_replace('/', DIRECTORY_SEPARATOR, $fixedRelative);
    if (is_file($fullPathFixed)) {
        return $fullPathFixed;
    }

    // Poging 3: alleen bestandsnaam zoeken
    $basename = basename($directory);
    $files = scandir($uploadsBase);
    if ($files === false) {
        return null;
    }

    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        if ($file === $basename) {
            return $uploadsBase . $file;
        }
    }

    $normalizedTarget = normalizeFilenameForCompare($basename);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        if (normalizeFilenameForCompare($file) === $normalizedTarget) {
            return $uploadsBase . $file;
        }
    }

    return null;
}

function extractTextFromElement($element): string
{
    $text = '';
    if ($element instanceof Text) {
        $text .= $element->getText();
    } elseif ($element instanceof TextRun) {
        foreach ($element->getElements() as $child) {
            $text .= extractTextFromElement($child) . ' ';
        }
    } elseif ($element instanceof ListItem) {
        if (method_exists($element, 'getTextObject')) {
            $textObject = $element->getTextObject();
            if ($textObject) {
                $text .= extractTextFromElement($textObject);
            }
        }
    } elseif ($element instanceof Table) {
        foreach ($element->getRows() as $row) {
            foreach ($row->getCells() as $cell) {
                foreach ($cell->getElements() as $cellElement) {
                    $text .= extractTextFromElement($cellElement) . ' ';
                }
            }
            $text .= "\n";
        }
    } elseif ($element instanceof TextBreak) {
        $text .= "\n";
    } elseif (method_exists($element, 'getElements')) {
        foreach ($element->getElements() as $child) {
            $text .= extractTextFromElement($child) . ' ';
        }
    } elseif (method_exists($element, 'getText')) {
        $value = $element->getText();
        if (is_string($value)) {
            $text .= $value;
        }
    }
    return $text;
}

function extractTextFromCv(string $cv_path, array &$debug_logs): string
{
    if (!file_exists($cv_path) || !is_file($cv_path)) {
        $debug_logs[] = "Bestand bestaat niet: {$cv_path}";
        return '';
    }

    $cv_content = '';
    $file_extension = strtolower(pathinfo($cv_path, PATHINFO_EXTENSION));

    if ($file_extension === 'pdf') {
        try {
            $config = new PdfConfig();
            $config->setRetainImageContent(false);
            $parser = new Parser([], $config);
            $pdf = $parser->parseFile($cv_path);

            foreach (array_slice($pdf->getPages(), 0, 3) as $page) {
                $cv_content .= $page->getText() . "\n";
            }
        } catch (\Throwable $e) {
            $debug_logs[] = "PDF fout ({$cv_path}): " . $e->getMessage();
            return '';
        }
    } elseif (in_array($file_extension, ['doc', 'docx'], true)) {
        try {
            $zip = new ZipArchive();
            if ($zip->open($cv_path) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml !== false) {
                    $xml = strip_tags($xml);
                    $cv_content = html_entity_decode($xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }

            if (trim($cv_content) === '') {
                $phpWord = IOFactory::load($cv_path);
                foreach ($phpWord->getSections() as $section) {
                    foreach ($section->getElements() as $element) {
                        $cv_content .= extractTextFromElement($element) . "\n";
                    }
                }
            }
        } catch (\Throwable $e) {
            $debug_logs[] = "Word fout ({$cv_path}): " . $e->getMessage();
            return '';
        }
    } else {
        $debug_logs[] = "Niet ondersteund bestandstype voor: {$cv_path}";
        return '';
    }

    $cv_content = mb_convert_encoding($cv_content, 'UTF-8', 'UTF-8');
    $cv_content = normalizeWhitespace($cv_content);

    if ($cv_content === '') {
        $debug_logs[] = "Geen leesbare inhoud gevonden in: {$cv_path}";
        return '';
    }

    return mb_substr($cv_content, 0, 3000);
}

function getConsultantName(array $consultant): string
{
    return trim(($consultant['first_name'] ?? '') . ' ' . ($consultant['last_name'] ?? ''));
}

function getConsultantNameById(PDO $pdo, int $consultant_id): array
{
    $stmt = $pdo->prepare("SELECT first_name, last_name, email, place, phone_number, '' AS functie FROM consultant WHERE id = :id");
    $stmt->execute(['id' => $consultant_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['first_name' => '', 'last_name' => '', 'email' => '', 'place' => '', 'phone_number' => '', 'functie' => ''];
}

// ─── Kleurcode op basis van matchpercentage ──────────────────────────────────
function matchColor(int $pct): string
{
    if ($pct >= 75) return '16a34a';   // groen
    if ($pct >= 50) return 'ca8a04';   // oranje
    return 'dc2626';                    // rood
}

// ─── Word-rapport genereren ──────────────────────────────────────────────────
function generateWordReport(array $vacature, array $recommendations, array $unsuitable, PDO $pdo, array $details_by_consultant = []): string
{
    $phpWord = new PhpWord();
    $phpWord->setDefaultFontName('Arial');
    $phpWord->setDefaultFontSize(11);

    // Stijlen
    $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 20, 'color' => 'B91C1C'], ['spaceAfter' => 200]);
    $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 14, 'color' => 'B91C1C'], ['spaceBefore' => 240, 'spaceAfter' => 120]);
    $phpWord->addTitleStyle(3, ['bold' => true, 'size' => 12, 'color' => '1D4ED8'], ['spaceBefore' => 120, 'spaceAfter' => 80]);

    $section = $phpWord->addSection([
        'marginTop'    => Converter::cmToTwip(2),
        'marginBottom' => Converter::cmToTwip(2),
        'marginLeft'   => Converter::cmToTwip(2.5),
        'marginRight'  => Converter::cmToTwip(2.5),
    ]);

    // ── Titelpagina-info ──────────────────────────────────────────────────────
    $section->addTitle('AI Kandidatenrapport', 1);
    $section->addText('Vacature: ' . safeText($vacature['title']),           ['bold' => true, 'size' => 12]);
    $section->addText('Functie: '  . safeText($vacature['position_name']),   ['size' => 11]);
    $section->addText('Locatie: '  . safeText($vacature['location']),         ['size' => 11]);
    $section->addText('Datum: '    . (!empty($vacature['post_date']) ? date('j/n/Y', strtotime($vacature['post_date'])) : 'Onbekend'), ['size' => 11]);
    $section->addText('Rapport gegenereerd op: ' . date('j/n/Y H:i'),         ['size' => 11, 'italic' => true]);
    $section->addTextBreak(1);

    // Samenvatting
    $totalSuitable   = count($recommendations);
    $totalUnsuitable = count($unsuitable);
    $totalCandidates = $totalSuitable + $totalUnsuitable;

    $section->addTitle('Samenvatting', 2);

    $summaryTable = $section->addTable(['borderSize' => 6, 'borderColor' => 'CCCCCC', 'cellMargin' => 80]);
    $summaryTable->addRow();
    $summaryTable->addCell(4000, ['bgColor' => 'FEE2E2'])->addText('Totaal beoordeeld',  ['bold' => true]);
    $summaryTable->addCell(4000)->addText((string)$totalCandidates);
    $summaryTable->addRow();
    $summaryTable->addCell(4000, ['bgColor' => 'DCFCE7'])->addText('Geschikte kandidaten', ['bold' => true, 'color' => '166534']);
    $summaryTable->addCell(4000)->addText((string)$totalSuitable);
    $summaryTable->addRow();
    $summaryTable->addCell(4000, ['bgColor' => 'FEF9C3'])->addText('Ongeschikte kandidaten', ['bold' => true, 'color' => '854D0E']);
    $summaryTable->addCell(4000)->addText((string)$totalUnsuitable);

    $section->addTextBreak(1);

    // ── Geschikte kandidaten ─────────────────────────────────────────────────
    if (!empty($recommendations)) {
        $section->addTitle('Geschikte Kandidaten', 2);

        // Sorteren op matchpercentage (hoogste eerst)
        usort($recommendations, fn($a, $b) => ($b['match_pct'] ?? 0) <=> ($a['match_pct'] ?? 0));

        $rank = 1;
        foreach ($recommendations as $rec) {
            $consultantName = getConsultantNameById($pdo, (int)$rec['consultant_id']);
            $fullName = trim(($consultantName['first_name'] ?? '') . ' ' . ($consultantName['last_name'] ?? ''));
            $pct = (int)($rec['match_pct'] ?? 0);
            $color = matchColor($pct);

            $section->addTitle("#{$rank} - {$fullName}", 3);

            $pctRun = $section->addTextRun();
            $pctRun->addText('Match: ', ['bold' => true]);
            $pctRun->addText("{$pct}%", ['bold' => true, 'size' => 14, 'color' => $color]);

            $section->addText('Kandidaat ID: ' . $rec['consultant_id'], ['italic' => true, 'color' => '555555']);
            $section->addTextBreak();

            $detailTable = $section->addTable(['borderSize' => 4, 'borderColor' => 'E5E7EB', 'cellMargin' => 80]);

            // Email
            if (!empty($consultantName['email'])) {
                $detailTable->addRow();
                $detailTable->addCell(2200, ['bgColor' => 'F3F4F6'])->addText('E-mail', ['bold' => true]);
                $detailTable->addCell(6800)->addText(htmlspecialchars($consultantName['email']), ['size' => 10]);
            }

            // Functie
            if (!empty($consultantName['functie'])) {
                $detailTable->addRow();
                $detailTable->addCell(2200, ['bgColor' => 'F3F4F6'])->addText('Huidige functie', ['bold' => true]);
                $detailTable->addCell(6800)->addText(htmlspecialchars($consultantName['functie']), ['size' => 10]);
            }

            // Beoordeling
            $detailTable->addRow();
            $labelCell = $detailTable->addCell(2200, ['bgColor' => 'F3F4F6', 'vAlign' => 'top']);
            $labelCell->addText('Beoordeling', ['bold' => true]);
            $bCell = $detailTable->addCell(6800);
            $beoordelingText = safeText($rec['beoordeling']);
            // Splits op zinnen voor leesbaarheid
            $sentences = preg_split('/(?<=[.!?])\s+/', $beoordelingText);
            foreach ($sentences as $sentence) {
                $sentence = trim($sentence);
                if ($sentence !== '') {
                    $bCell->addText(htmlspecialchars($sentence), ['size' => 10], ['spaceAfter' => 40]);
                }
            }

            // Functiematch
            if (!empty($rec['functiematch'])) {
                $detailTable->addRow();
                $detailTable->addCell(2200, ['bgColor' => 'EFF6FF'])->addText('Functiematch', ['bold' => true, 'color' => '1D4ED8']);
                $detailTable->addCell(6800)->addText(htmlspecialchars($rec['functiematch']), ['size' => 10]);
            }

            // CV-overeenkomsten
            if (!empty($rec['cv_overeenkomsten'])) {
                $detailTable->addRow();
                $detailTable->addCell(2200, ['bgColor' => 'EFF6FF'])->addText('CV-overeenkomsten', ['bold' => true, 'color' => '1D4ED8']);
                $cvCell = $detailTable->addCell(6800);
                foreach (explode("\n", safeText($rec['cv_overeenkomsten'])) as $line) {
                    if (trim($line) !== '') {
                        $cvCell->addText(htmlspecialchars(trim($line)), ['size' => 10]);
                    }
                }
            }

            $section->addTextBreak(1);
            $rank++;
        }
    }

    // ── Ongeschikte kandidaten ───────────────────────────────────────────────
    if (!empty($unsuitable)) {
        $section->addTitle('Ongeschikte Kandidaten', 2);

        $unsuitTable = $section->addTable(['borderSize' => 4, 'borderColor' => 'E5E7EB', 'cellMargin' => 80]);

        // Kolomheaders
        $unsuitTable->addRow();
        $unsuitTable->addCell(500,  ['bgColor' => 'D1D5DB'])->addText('#',         ['bold' => true, 'size' => 10]);
        $unsuitTable->addCell(2500, ['bgColor' => 'D1D5DB'])->addText('Naam',      ['bold' => true, 'size' => 10]);
        $unsuitTable->addCell(1500, ['bgColor' => 'D1D5DB'])->addText('Match %',   ['bold' => true, 'size' => 10]);
        $unsuitTable->addCell(4500, ['bgColor' => 'D1D5DB'])->addText('Reden',     ['bold' => true, 'size' => 10]);

        $idx = 1;
        foreach ($unsuitable as $uns) {
            $cn   = getConsultantNameById($pdo, (int)$uns['consultant_id']);
            $name = trim(($cn['first_name'] ?? '') . ' ' . ($cn['last_name'] ?? ''));
            $pct  = (int)($uns['match_pct'] ?? 0);
            $col  = matchColor($pct);

            $unsuitTable->addRow();
            $unsuitTable->addCell(500)->addText((string)$idx, ['size' => 10]);
            $unsuitTable->addCell(2500)->addText(htmlspecialchars($name), ['size' => 10]);
            $unsuitTable->addCell(1500)->addText("{$pct}%", ['bold' => true, 'color' => $col, 'size' => 10]);
            $unsuitTable->addCell(4500)->addText(htmlspecialchars(mb_substr(safeText($uns['reden']), 0, 200)), ['size' => 10]);

            $idx++;
        }
    }

    // ── Sla op en stuur terug ─────────────────────────────────────────────────
    $filename = 'rapport_vacature_' . date('Ymd_His') . '.docx';
    $outputPath = __DIR__ . '/exports/' . $filename;

    if (!is_dir(__DIR__ . '/exports/')) {
        mkdir(__DIR__ . '/exports/', 0755, true);
    }

    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($outputPath);

    return $outputPath;
}

// ─── AI analyse ──────────────────────────────────────────────────────────────
if (!isset($_GET['download_word']) && isset($_POST['start_ai_analyse'])) {
    ob_end_clean();

    try {
        $batch_size = 15;
        $total_consultants = count($consultants);
        $cv_cache = [];

        for ($i = 0; $i < $total_consultants; $i += $batch_size) {
            $batch = array_slice($consultants, $i, $batch_size);

            $vacatureContext  = "Titel: "          . safeText($vacature['title'])         . "\n";
            $vacatureContext .= "Functie: "         . safeText($vacature['position_name']) . "\n";
            $vacatureContext .= "Locatie: "         . safeText($vacature['location'])      . "\n";
            $vacatureContext .= "Beschrijving:\n"  . safeText($vacature['description'])   . "\n";

            $prompt  = "Je bent een kritische HR-expert. Beoordeel elke kandidaat SPECIFIEK t.o.v. de vacature.\n\n";
            $prompt .= "REGELS:\n";
            $prompt .= "- Kijk ALLEEN naar wat er effectief in het CV staat, verzin niets.\n";
            $prompt .= "- Match op SECTOR: heeft de kandidaat ervaring in dezelfde of gelijkaardige sector?\n";
            $prompt .= "- Match op CONCRETE SKILLS: staan de vereiste vaardigheden expliciet in het CV?\n";
            $prompt .= "- Match op FUNCTIETITEL: heeft de kandidaat een gelijkaardige functie uitgeoefend?\n";
            $prompt .= "- Geef LAGE scores (onder 40%) als de sector of ervaring totaal niet overeenkomt.\n";
            $prompt .= "- Geef HOGE scores (boven 70%) alleen als er duidelijke, concrete overeenkomsten zijn.\n";
            $prompt .= "- Zet 'geschikt' op true als match_pct >= 40. We willen MINIMAAL 30 geschikte kandidaten.\n";
            $prompt .= "- Als er te weinig kandidaten boven 50% zijn, verlaag dan de drempel zodat je toch 30 geschikte kandidaten geeft.\n\n";
            $prompt .= "VACATURE:\n" . $vacatureContext . "\n";
            $prompt .= "Schrijf voor 'beoordeling' een eerlijke analyse met:\n";
            $prompt .= "- Wat SPECIFIEK overeenkomt tussen CV en vacature (concrete skills, sector, ervaring)\n";
            $prompt .= "- Waarom geen 100%: wat ontbreekt de kandidaat of waarvoor is hij/zij beter geschikt\n";
            $prompt .= "- Bv: 'Heeft ervaring met klantenservice en planning maar mist logistieke achtergrond' of 'Sterke IT-achtergrond maar weinig planningservaring'\n\n";
            $prompt .= "Retourneer ALLEEN een geldig JSON-array, geen uitleg, geen markdown.\n";
            $prompt .= '[
  {
    "id": 123,
    "naam": "Voornaam Achternaam",
    "match_pct": 72,
    "geschikt": true,
    "beoordeling": "Deze kandidaat heeft 3 jaar ervaring als dispatcher wat direct aansluit bij de planningsfunctie. De klantenservice ervaring en MS Office kennis komen overeen met de vereisten. Echter mist de kandidaat logistieke sectorervaring en heeft geen ervaring met het plannen van vrachtwagens specifiek. Frans wordt niet vermeld in het CV wat een vereiste is."
  }
]' . "\n\n";
            $prompt .= "KANDIDATEN:\n\n";

            $validCandidatesInBatch = 0;

            foreach ($batch as $consultant) {
                $cv_path = normalizePathFromDirectory((string)$consultant['directory']);

                if ($cv_path === null) {
                    $uploadsBase = realpath(__DIR__ . '/../uploads') ?: 'niet gevonden';
                    $debug_logs[] = "Pad niet gevonden ID {$consultant['id']}: '{$consultant['directory']}' | uploads: '{$uploadsBase}'";
                    continue;
                }

                $cv_content = $cv_cache[$cv_path] ?? null;
                if ($cv_content === null) {
                    $cv_content = extractTextFromCv($cv_path, $debug_logs);
                    $cv_cache[$cv_path] = $cv_content;
                }

                if ($cv_content === '') {
                    $debug_logs[] = "Geen CV-inhoud voor ID {$consultant['id']}.";
                    continue;
                }

                $validCandidatesInBatch++;
                $prompt .= "ID: "   . $consultant['id']              . "\n";
                $prompt .= "Naam: " . getConsultantName($consultant)  . "\n";
                $prompt .= "CV:\n" . mb_substr($cv_content, 0, 3000) . "\n";
                $prompt .= "---\n\n";
            }

            if ($validCandidatesInBatch === 0) {
                continue;
            }

            $__secrets = @require __DIR__ . '/../config/secrets.php';
            $apiKey    = $__secrets['anthropic_api_key'] ?? (getenv('ANTHROPIC_API_KEY') ?: '');
            $aiModel   = $__secrets['anthropic_model'] ?? 'claude-opus-5';
            if (empty($apiKey)) {
                $debug_logs[] = "AI niet geconfigureerd (ANTHROPIC_API_KEY).";
                continue;
            }

            $ch = curl_init('https://api.anthropic.com/v1/messages');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 90,
                CURLOPT_HTTPHEADER     => [
                    'content-type: application/json',
                    'x-api-key: ' . $apiKey,
                    'anthropic-version: 2023-06-01',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'model'      => $aiModel,
                    'max_tokens' => 3000,
                    'system'     => 'Je bent een HR-expert. Antwoord UITSLUITEND met een geldig JSON-array. Geen uitleg, geen markdown. Begin met [ en eindig met ].',
                    'messages'   => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]),
            ]);

            $raw       = curl_exec($ch);
            $curl_err  = curl_error($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curl_err) {
                $debug_logs[] = "cURL fout: {$curl_err}";
                continue;
            }

            $apiData = json_decode($raw, true);
            if (isset($apiData['error'])) {
                $debug_logs[] = "API fout (HTTP {$http_code}): " . $apiData['error']['message'];
                continue;
            }

            $response = '';
            if (isset($apiData['content']) && is_array($apiData['content'])) {
                foreach ($apiData['content'] as $__b) { if (($__b['type'] ?? '') === 'text') { $response .= $__b['text']; } }
            }
            if (trim($response) === '') {
                $debug_logs[] = "Lege AI response in batch.";
                continue;
            }

            $json_str = $response;
            if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $response, $m)) {
                $json_str = $m[1];
            } elseif (preg_match('/(\[[\s\S]*\])/s', $response, $m)) {
                $json_str = $m[1];
            }

            $parsed = json_decode(trim($json_str), true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($parsed)) {
                $debug_logs[] = "JSON parse fout: " . json_last_error_msg();
                continue;
            }

            foreach ($parsed as $item) {
                if (!isset($item['id'], $item['match_pct'])) continue;
                $entry = [
                    'naam'          => trim($item['naam'] ?? ''),
                    'consultant_id' => (int)$item['id'],
                    'match_pct'     => min(100, max(0, (int)$item['match_pct'])),
                    'beoordeling'   => trim($item['beoordeling'] ?? ''),
                ];
                if (!empty($item['geschikt'])) {
                    $ai_recommendations[] = $entry;
                }
            }
        }

        // Deduplicatie
        $seen = [];
        $ai_recommendations = array_values(array_filter($ai_recommendations, function ($item) use (&$seen) {
            if (isset($seen[$item['consultant_id']])) return false;
            $seen[$item['consultant_id']] = true;
            return true;
        }));

        // Sorteren best naar slechtste
        usort($ai_recommendations, fn($a, $b) => ($b['match_pct'] ?? 0) <=> ($a['match_pct'] ?? 0));

        // Word rapport: top 30 gesorteerd op match, ongeacht geschikt/ongeschikt
        if (!empty($ai_recommendations)) {
            $allSorted = $ai_recommendations;
            // Voeg ongeschikte toe als er minder dan 30 geschikte zijn
            if (count($allSorted) < 30 && !empty($ai_unsuitable)) {
                $allSorted = array_merge($allSorted, $ai_unsuitable);
                usort($allSorted, fn($a, $b) => ($b['match_pct'] ?? 0) <=> ($a['match_pct'] ?? 0));
            }
            $top30     = array_slice($allSorted, 0, 30);
            $word_file = generateWordReport($vacature, $top30, [], $pdo);
            $_SESSION['word_export_file'] = $word_file;
        }

        $_SESSION['ai_recommendations'] = $ai_recommendations;
        $_SESSION['ai_debug_logs']       = $debug_logs;

    } catch (\Throwable $e) {
        $_SESSION['ai_debug_logs'][] = "Algemene fout: " . $e->getMessage();
    }

    header('Location: ?id=' . $vacature_id);
    exit();
}


// ─── Download / Preview Word-bestand ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['download_word'])) {
    $filePath = $_SESSION['word_export_file'] ?? null;

    // Token-gebaseerde toegang voor Google Docs Viewer (geen sessie nodig)
    if (isset($_GET['raw']) && isset($_GET['token']) && $filePath) {
        $expectedToken = sha1(basename($filePath) . 'talentflow_rapport_2025');
        if ($_GET['token'] !== $expectedToken) {
            http_response_code(403); exit('Unauthorized.');
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: public, max-age=600');
        readfile($filePath);
        exit();
    }

    // Normaal downloaden (sessie vereist)
    if ($filePath && file_exists($filePath)) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit();
    }
}

// Laad resultaten uit sessie
$ai_recommendations = $_SESSION['ai_recommendations'] ?? [];
$ai_debug_logs      = $_SESSION['ai_debug_logs']      ?? [];
unset($_SESSION['ai_recommendations'], $_SESSION['ai_debug_logs']);

?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <?php include "header.php"; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($vacature['title'] ?? 'Vacature Details'); ?></title>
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

</head>
<body class="bg-gray-50 text-gray-900">
<div class="container mx-auto px-6" style="padding-top: 100px; padding-bottom: 30px;">

    <h1 class="text-5xl font-bold text-center mb-8 text-red-700">
        <?= htmlspecialchars($vacature['title'] ?? 'Vacature'); ?>
    </h1>

    <div class="bg-white shadow-lg rounded-lg p-8">
        <p class="mb-2"><strong>Locatie:</strong> <?= htmlspecialchars($vacature['location'] ?? 'Onbekend'); ?></p>
        <p class="mb-2"><strong>Geplaatst op:</strong> <?= !empty($vacature['post_date']) && $vacature['post_date'] !== '0000-00-00' ? date('j/n/Y', strtotime($vacature['post_date'])) : date('j/n/Y'); ?></p>
        <p class="mb-2"><strong>Functie:</strong> <?= htmlspecialchars($vacature['position_name'] ?? 'Niet opgegeven'); ?></p>

        <!-- Beschrijving + vertaalknop -->
        <div class="mb-4">
            <div class="flex items-center justify-between mb-2">
                <strong>Beschrijving</strong>
                <button type="button" id="translate-btn"
                        onclick="translateVacature()"
                        class="text-sm bg-gray-100 border border-gray-300 text-gray-700 px-4 py-1 rounded hover:bg-gray-200 transition">
                    Vertaal naar Engels
                </button>
            </div>
            <div id="description-nl" class="text-sm text-gray-800 leading-relaxed whitespace-pre-line border border-gray-100 rounded p-4 bg-gray-50">
                <?php
                // Verwijder "Geplaatst op:" regel als die door de AI in de beschrijving is gezet
                // (wordt al apart getoond als veld hierboven)
                $desc = $vacature['description'] ?? 'Geen beschrijving';
                $desc = preg_replace('/^Geplaatst op:.*(\r?\n|$)/im', '', $desc);
                // Verwijder Engelse vertalingen tussen haakjes: "Bedrijfsnaam (Company Name)" → "Bedrijfsnaam"
                $desc = preg_replace('/\s*\([A-Za-z &]+\)/u', '', $desc);
                // Verwijder "Let op:" regels
                $desc = preg_replace('/^Let op:.*(\r?\n|$)/im', '', $desc);
                // Verwijder regels met alleen "Niet gespecificeerd/opgegeven/verstrekt"
                $desc = preg_replace('/^[^\n]*niet\s+(gespecificeerd|opgegeven|verstrekt|vermeld|beschikbaar)[^\n]*(\r?\n|$)/im', '', $desc);
                // Verwijder lege titels na cleanup
                $desc = preg_replace('/^Opmerkingen\s*:\s*(\r?\n|$)/im', '', $desc);
                // Verwijder nummers voor titels: "1. Functietitel" → "Functietitel"
                $desc = preg_replace('/^\d+\.\s+/im', '', $desc);
                $desc = trim($desc);
                echo htmlspecialchars($desc);
                ?>
            </div>
            <div id="description-en" class="hidden text-sm text-gray-800 leading-relaxed whitespace-pre-line border border-gray-100 rounded p-4 bg-gray-50"></div>
        </div>

        <p class="mb-2">
            <strong>Bestand:</strong>
            <?php if (!empty($vacature['directory'])): ?>
                <a href="../<?= htmlspecialchars($vacature['directory']); ?>" target="_blank" class="text-red-600 hover:underline">Bekijk bestand</a>
            <?php else: ?>
                Geen bestand beschikbaar
            <?php endif; ?>
        </p>

        <p class="mb-4">
            <strong>Consultants:</strong>
            <?= htmlspecialchars($vacature['assigned_consultants'] ?: 'Geen consultants toegewezen'); ?>
        </p>

        <!-- Analyse knop -->
        <div class="mt-4">
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?= $vacature_id ?>">
                <input type="hidden" name="start_ai_analyse" value="1">
                <button type="submit"
                        class="bg-red-600 text-white px-6 py-2 rounded hover:bg-red-700 transition text-sm font-medium">
                    Start AI-analyse kandidaten
                </button>
            </form>
        </div>

        <!-- Download + Preview knop -->
        <?php if (!empty($_SESSION['word_export_file']) && file_exists($_SESSION['word_export_file'])): ?>
            <?php
            $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host      = $_SERVER['HTTP_HOST'] ?? '';
            $wordFile  = basename($_SESSION['word_export_file']);
            $token     = sha1($wordFile . 'talentflow_rapport_2025');
            $rawUrl    = $protocol . '://' . $host . '/admin/recruite/vacature_details.php?id=' . $vacature_id . '&download_word=1&raw=1&token=' . urlencode($token);
            $gdocsUrl  = 'https://docs.google.com/viewer?url=' . urlencode($rawUrl) . '&embedded=true';
            $_SESSION['word_export_token'] = $token;
            ?>
            <div class="mt-3 flex gap-3">
                <a href="?id=<?= $vacature_id; ?>&download_word=1"
                   class="inline-block bg-gray-700 text-white px-6 py-2 rounded hover:bg-gray-800 transition text-sm font-medium">
                    Download Word rapport (top 30)
                </a>
                <button onclick="document.getElementById('rapport-modal').classList.remove('hidden')"
                        class="inline-block bg-forest-600 text-white px-6 py-2 rounded hover:bg-forest-700 transition text-sm font-medium">
                    Bekijk rapport
                </button>
            </div>

            <!-- Modal -->
            <div id="rapport-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60">
                <div class="bg-white rounded-lg shadow-xl mx-4" style="width: 800px; height: 600px; display: flex; flex-direction: column;">
                    <div class="flex items-center justify-between px-6 py-3 border-b border-gray-200">
                        <span class="font-semibold text-gray-800">AI Kandidatenrapport</span>
                        <button onclick="document.getElementById('rapport-modal').classList.add('hidden')"
                                class="text-gray-500 hover:text-gray-800 text-2xl font-bold leading-none">&times;</button>
                    </div>
                    <div class="flex-1 relative">
                        <p class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm" id="rapport-loading">Preview laden...</p>
                        <iframe src="<?= htmlspecialchars($gdocsUrl) ?>"
                                style="width:100%; height:100%; border:none;"
                                onload="document.getElementById('rapport-loading').style.display='none'">
                        </iframe>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Top 5 resultaten -->
        <?php if (!empty($ai_recommendations)): ?>
            <h2 class="text-xl font-bold mt-8 mb-4 text-gray-800">Top 5 beste matches</h2>
            <table class="w-full text-sm border border-gray-200 rounded">
                <thead class="bg-gray-100 text-left">
                    <tr>
                        <th class="px-4 py-2">#</th>
                        <th class="px-4 py-2">Naam</th>
                        <th class="px-4 py-2">E-mail</th>
                        <th class="px-4 py-2">Telefoon</th>
                        <th class="px-4 py-2">Woonplaats</th>
                        <th class="px-4 py-2 text-right">Match</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($ai_recommendations, 0, 5) as $idx => $rec): ?>
                    <?php
                    $cn  = getConsultantNameById($pdo, (int)$rec['consultant_id']);
                    $pct = (int)($rec['match_pct'] ?? 0);
                    ?>
                    <tr class="border-t border-gray-100 <?= $idx % 2 === 0 ? '' : 'bg-gray-50'; ?>">
                        <td class="px-4 py-2 text-gray-400"><?= $idx + 1; ?></td>
                        <td class="px-4 py-2 font-medium"><?= htmlspecialchars(trim(($cn['first_name'] ?? '') . ' ' . ($cn['last_name'] ?? ''))); ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($cn['email'] ?? ''); ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($cn['phone_number'] ?? ''); ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($cn['place'] ?? ''); ?></td>
                        <td class="px-4 py-2 text-right font-bold <?= $pct >= 75 ? 'text-green-600' : ($pct >= 50 ? 'text-copper-600' : 'text-red-500'); ?>">
                            <?= $pct; ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    </div>
</div>

<script>
let translated = false;
// Verwijder "Geplaatst op:" regel uit de tekst voor vertaling (wordt apart getoond)
const rawDesc = <?= json_encode($vacature['description'] ?? '') ?>;
const nlText = rawDesc.replace(/^Geplaatst op:.*(\r?\n|)/gim, '').trim();

function translateVacature() {
    const btn = document.getElementById('translate-btn');
    const nlDiv = document.getElementById('description-nl');
    const enDiv = document.getElementById('description-en');

    if (translated) {
        // Terug naar Nederlands
        nlDiv.classList.remove('hidden');
        enDiv.classList.add('hidden');
        btn.textContent = 'Vertaal naar Engels';
        translated = false;
        return;
    }

    // Al vertaald en gecached
    if (enDiv.textContent.trim() !== '') {
        nlDiv.classList.add('hidden');
        enDiv.classList.remove('hidden');
        btn.textContent = 'Terug naar Nederlands';
        translated = true;
        return;
    }

    btn.textContent = 'Bezig met vertalen...';
    btn.disabled = true;

    fetch(window.location.pathname + '?id=<?= $vacature_id ?>&translate=1', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'translate_text=' + encodeURIComponent(nlText)
    })
    .then(r => r.json())
    .then(data => {
        if (data.translated) {
            enDiv.textContent = data.translated;
            nlDiv.classList.add('hidden');
            enDiv.classList.remove('hidden');
            btn.textContent = 'Terug naar Nederlands';
            translated = true;
        } else {
            btn.textContent = 'Vertaal naar Engels';
            alert('Vertaling mislukt.');
        }
        btn.disabled = false;
    })
    .catch(() => {
        btn.textContent = 'Vertaal naar Engels';
        btn.disabled = false;
        alert('Verbindingsfout.');
    });
}
</script>

</body>
</html>
<?php ob_end_flush(); ?>