<?php
/**
 * herverwerk_vacatures.php
 * Herverwerkt alle vacatures met de nieuwe AI-samenvatting.
 * Zet dit bestand in de /admin/recruite/ map naast voeg_vacaturen.php
 */

ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    die("Geen toegang.");
}

include '../config/database/connect.php';
require '../config/ai/openai.php';
require 'vendor/autoload.php';

use Smalot\PdfParser\Parser;

set_time_limit(0);
ini_set('memory_limit', '512M');

// ── Hulpfunctie: bestandsinhoud uitlezen ────────────────────────────────────
function extractFileContent(string $filePath): string
{
    if (!file_exists($filePath)) return '';
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

    if ($ext === 'pdf') {
        try {
            $parser = new Parser();
            return $parser->parseFile($filePath)->getText();
        } catch (Exception $e) {
            return '';
        }
    }

    if (in_array($ext, ['doc', 'docx'])) {
        try {
            $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
            $text = '';
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
                        $text .= $element->getText() . "\n";
                    } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
                        foreach ($element->getElements() as $child) {
                            if ($child instanceof \PhpOffice\PhpWord\Element\Text) {
                                $text .= $child->getText() . "\n";
                            }
                        }
                    }
                }
            }
            return $text;
        } catch (Exception $e) {
            return '';
        }
    }

    if ($ext === 'txt') {
        return file_get_contents($filePath) ?: '';
    }

    return '';
}

// ── Debug: toon paden ────────────────────────────────────────────────────────
$debug_info = [
    '__DIR__'         => __DIR__,
    'parent'          => realpath(__DIR__ . '/..'),
    'grandparent'     => realpath(__DIR__ . '/../..'),
    'first_directory' => $pdo->query("SELECT directory FROM vacancy WHERE directory IS NOT NULL AND directory <> '' LIMIT 1")->fetchColumn(),
];

// ── Verwerking starten via POST ──────────────────────────────────────────────
$results = [];
$processed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start'])) {
    $processed = true;
    $vacancies = $pdo->query("SELECT id, name, directory FROM vacancy ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $openai = new OpenAI();

    foreach ($vacancies as $v) {
        $id        = $v['id'];
        $name      = $v['name'];
        $directory = trim($v['directory'] ?? '');

        // Bouw het volledige pad op — probeer meerdere basislocaties
        $directory_clean = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $directory);
        $candidates = [
            realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . $directory_clean,
            realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR . $directory_clean,
            realpath(__DIR__ . '/../../..') . DIRECTORY_SEPARATOR . $directory_clean,
        ];
        $filePath = '';
        foreach ($candidates as $candidate) {
            if ($candidate && file_exists($candidate)) {
                $filePath = $candidate;
                break;
            }
        }

        if ($directory === '' || $filePath === '' || !file_exists($filePath)) {
            $results[] = ['id' => $id, 'name' => $name, 'status' => 'skip', 'msg' => 'Geen bestand gevonden'];
            continue;
        }

        $content = extractFileContent($filePath);
        if (trim($content) === '') {
            $results[] = ['id' => $id, 'name' => $name, 'status' => 'skip', 'msg' => 'Bestand leeg of onleesbaar'];
            continue;
        }

        try {
            $newSummary = $openai->summarize($content);
            $pdo->prepare("UPDATE vacancy SET description = ? WHERE id = ?")
                ->execute([$newSummary, $id]);
            $results[] = ['id' => $id, 'name' => $name, 'status' => 'ok', 'msg' => 'Bijgewerkt'];
        } catch (Exception $e) {
            $results[] = ['id' => $id, 'name' => $name, 'status' => 'error', 'msg' => $e->getMessage()];
        }

        // Kleine pauze zodat de API niet overbelast wordt
        usleep(300000); // 0.3 seconde
    }
}

// ── Statistieken ─────────────────────────────────────────────────────────────
$total     = $pdo->query("SELECT COUNT(*) FROM vacancy")->fetchColumn();
$withFile  = $pdo->query("SELECT COUNT(*) FROM vacancy WHERE directory IS NOT NULL AND directory <> ''")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Herverwerk Vacatures</title>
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
<body class="bg-gray-50 text-gray-900 p-10">
<div class="max-w-3xl mx-auto">
    <h1 class="text-3xl font-bold text-red-700 mb-6">Herverwerk Vacature Beschrijvingen</h1>

    <div class="bg-gray-100 rounded-lg p-4 mb-6 text-xs font-mono text-gray-600">
        <p class="font-bold text-gray-700 mb-2">🔍 Serverinfo (voor padcontrole)</p>
        <?php foreach ($debug_info as $k => $v): ?>
            <p><strong><?= $k ?>:</strong> <?= htmlspecialchars((string)$v) ?></p>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <p class="text-gray-600 mb-1">Totaal vacatures: <strong><?= $total ?></strong></p>
        <p class="text-gray-600 mb-4">Met bestand (herverwerkt): <strong><?= $withFile ?></strong></p>
        <p class="text-sm text-copper-700 bg-copper-50 border border-copper-200 rounded p-3 mb-4">
            ⚠️ Dit overschrijft de huidige beschrijving van <strong>alle</strong> vacatures met een nieuw AI-samenvatting op basis van het originele bestand. Vacatures zonder bestand worden overgeslagen.
        </p>
        <?php if (!$processed): ?>
        <form method="POST">
            <input type="hidden" name="start" value="1">
            <button type="submit"
                onclick="return confirm('Weet je zeker dat je alle <?= $withFile ?> vacatures wil herverwerken? Dit kan enkele minuten duren.')"
                class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 font-medium transition">
                Start herverwerking
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if ($processed && !empty($results)): ?>
    <?php
        $ok    = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
        $skip  = count(array_filter($results, fn($r) => $r['status'] === 'skip'));
        $error = count(array_filter($results, fn($r) => $r['status'] === 'error'));
    ?>
    <div class="bg-white rounded-lg shadow p-6 mb-4">
        <h2 class="text-lg font-bold mb-3">Resultaat</h2>
        <div class="flex gap-6 mb-4">
            <span class="text-green-700 font-semibold">✓ Bijgewerkt: <?= $ok ?></span>
            <span class="text-gray-500">⟳ Overgeslagen: <?= $skip ?></span>
            <span class="text-red-600">✗ Fout: <?= $error ?></span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-3 py-2 text-gray-500">ID</th>
                    <th class="text-left px-3 py-2 text-gray-500">Naam</th>
                    <th class="text-left px-3 py-2 text-gray-500">Status</th>
                    <th class="text-left px-3 py-2 text-gray-500">Melding</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $r): ?>
                <tr class="border-t">
                    <td class="px-3 py-2 text-gray-400"><?= $r['id'] ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['name']) ?></td>
                    <td class="px-3 py-2">
                        <?php if ($r['status'] === 'ok'): ?>
                            <span class="text-green-600 font-medium">✓ Bijgewerkt</span>
                        <?php elseif ($r['status'] === 'skip'): ?>
                            <span class="text-gray-400">Overgeslagen</span>
                        <?php else: ?>
                            <span class="text-red-600">✗ Fout</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 text-gray-500 text-xs"><?= htmlspecialchars($r['msg']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <a href="recruiter/bekijk_vacaturen" class="text-sm text-red-600 hover:underline">← Terug naar vacatures</a>
</div>
</body>
</html>