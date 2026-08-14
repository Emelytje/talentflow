<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// ── AJAX handlers: ALTIJD eerst, vóór elke output of include ────────────────
// header.php stuurt al HTML — die mag nog niet geladen zijn als we JSON willen teruggeven.
include '../config/database/connect.php';

$allowed_delete_emails = ['el.houssine.ouamari@telenet.be', 'hayat.e@hrit.be'];
$can_delete = isset($_SESSION['email']) && in_array($_SESSION['email'], $allowed_delete_emails);

if (isset($_POST['ajax_add_position'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    $new_pos = trim($_POST['ajax_add_position']);
    if ($new_pos !== '') {
        try {
            $ins = $pdo->prepare("INSERT INTO position (title) VALUES (?)");
            $ins->execute([$new_pos]);
            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'title' => $new_pos]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                // Positie bestaat al — geef het bestaande id terug
                $existing = $pdo->prepare("SELECT id FROM position WHERE title = ?");
                $existing->execute([$new_pos]);
                $existing_id = $existing->fetchColumn();
                echo json_encode(['success' => true, 'id' => $existing_id, 'title' => $new_pos]);
            } else {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Lege naam']);
    }
    exit;
}

if (isset($_POST['ajax_delete_position'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    if (!$can_delete) { echo json_encode(['success' => false]); exit; }
    $pdo->prepare("DELETE FROM position WHERE id = ?")->execute([$_POST['ajax_delete_position']]);
    echo json_encode(['success' => true]);
    exit;
}

// ── Normale paginaflow ───────────────────────────────────────────────────────
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include 'header.php';

require 'vendor/autoload.php';
require '../config/ai/openai.php';

use Smalot\PdfParser\Parser;

// ── Posities & klanten ophalen ───────────────────────────────────────────────
$positions = $pdo->query("SELECT id, title FROM position ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);

$customers = [];
if ($_SESSION['type_id'] == 2) {
    $customers = $pdo->query("SELECT id, name FROM customer ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
}

error_log("Test log entry.", 3, '../logs/error_vacancy.log');

// ── Formulier verwerken ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !isset($_POST['ajax_add_position'])
    && !isset($_POST['ajax_delete_position'])
) {
    $vacancy_name = trim($_POST['vacancy_name'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $position_id  = $_POST['position_id'] ?? '';
    $customer_id  = $_POST['customer_id'] ?? '';
    $input_method = $_POST['input_method'] ?? 'file';

    $file_content = '';
    $file_path    = '';

    if ($input_method === 'text') {
        $file_content = trim($_POST['paste_text'] ?? '');
        if ($file_content === '') { echo 'Geen tekst ingevoerd.'; exit; }
        $upload_dir = 'beschrijving/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_path = $upload_dir . uniqid() . '_paste.txt';
        file_put_contents($file_path, $file_content);
    } else {
        $description_file = $_FILES['description_file'] ?? null;
        if (!$description_file || $description_file['error'] !== UPLOAD_ERR_OK) {
            echo 'Geen bestand geüpload.'; exit;
        }
        $upload_dir = 'beschrijving/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_path = $upload_dir . uniqid() . '_' . basename($description_file['name']);
        if (!move_uploaded_file($description_file['tmp_name'], $file_path)) {
            error_log("Upload mislukt: " . $description_file['name'], 3, '../logs/error_vacancy.log');
            echo 'Uploaden mislukt.'; exit;
        }
        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $parser = new Parser();
            $file_content = $parser->parseFile($file_path)->getText();
        } elseif (in_array($ext, ['doc', 'docx'])) {
            try {
                $phpWord = \PhpOffice\PhpWord\IOFactory::load($file_path);
                foreach ($phpWord->getSections() as $section) {
                    foreach ($section->getElements() as $element) {
                        if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
                            $file_content .= $element->getText() . "\n";
                        } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
                            foreach ($element->getElements() as $child) {
                                if ($child instanceof \PhpOffice\PhpWord\Element\Text) {
                                    $file_content .= $child->getText() . "\n";
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                error_log("Word error: " . $e->getMessage());
                echo 'Word-bestand verwerken mislukt.'; exit;
            }
        } else {
            echo 'Bestandstype niet ondersteund. Gebruik PDF, Word of plak de tekst.'; exit;
        }
    }

    try {
        $openai     = new OpenAI();
        $ai_summary = $openai->summarize($file_content);
        $post_date  = date('Y-m-d');
        $stmt = $pdo->prepare("INSERT INTO vacancy (name, description, city, position, customer_id, post_date, directory) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt->execute([$vacancy_name, $ai_summary, $city, $position_id, $customer_id, $post_date, $file_path])) {
            error_log("DB insert: " . implode(", ", $stmt->errorInfo()), 3, '../logs/error_vacancy.log');
            echo 'Databasefout.'; exit;
        }
        $new_vac_id = (int)$pdo->lastInsertId();
        include_once __DIR__ . '/activity_logger.php';
        log_activity($pdo, 'vacature_toegevoegd', 'vacancy', $new_vac_id, $vacancy_name);
        header("Location: bekijk_vacaturen"); exit;
    } catch (Exception $e) {
        error_log("Fout: " . $e->getMessage(), 3, '../logs/error_vacancy.log');
        echo 'Er is een fout opgetreden.'; exit;
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuwe Vacature Toevoegen</title>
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
        .list-item{cursor:pointer;transition:background .12s}
        .list-item:hover{background:#f1f5f9}
        .list-item.selected{background:#dbeafe;border-left:3px solid #2563eb}
        .del-btn{opacity:.35;transition:opacity .12s}
        .list-item:hover .del-btn{opacity:1}
        .tab-btn{transition:all .15s}
        .tab-btn.active{background:#2563eb;color:#fff;border-color:#2563eb}
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
<div class="container mx-auto py-8 pt-24 max-w-2xl">

    <div class="flex justify-end mb-4">
        <button type="button" onclick="toggleLang()" id="lang-btn"
            class="text-sm bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg shadow-sm hover:bg-gray-100 transition font-medium">
            Translate to English
        </button>
    </div>

    <h1 class="text-4xl font-bold text-center mb-6 text-gray-900"
        data-nl="Nieuwe Vacature Toevoegen" data-en="Add New Vacancy">
        Nieuwe Vacature Toevoegen
    </h1>

    <form method="POST" enctype="multipart/form-data" class="bg-white shadow-lg rounded-lg p-8">

        <!-- Vacature naam -->
        <div class="mb-5">
            <label class="block text-gray-700 font-bold mb-1" data-nl="Vacature Naam" data-en="Vacancy Name">Vacature Naam</label>
            <input type="text" name="vacancy_name" required
                class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-forest-400">
        </div>

        <!-- Stad -->
        <div class="mb-5">
            <label class="block text-gray-700 font-bold mb-1" data-nl="Stad" data-en="City">Stad</label>
            <input type="text" name="city" required
                class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-forest-400">
        </div>

        <!-- Positie -->
        <div class="mb-5">
            <label class="block text-gray-700 font-bold mb-2" data-nl="Positie" data-en="Position">Positie</label>
            <div class="flex gap-2 mb-2">
                <input type="text" id="new_pos_input" placeholder="Nieuwe positie..."
                    data-nl-ph="Nieuwe positie..." data-en-ph="New position..."
                    class="border border-gray-300 rounded-lg p-2 flex-1 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                <button type="button" onclick="addPosition()"
                    class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 text-sm font-medium whitespace-nowrap"
                    data-nl="＋ Toevoegen" data-en="＋ Add">＋ Toevoegen</button>
            </div>
            <input type="text" id="pos_search" placeholder="Zoek positie..."
                data-nl-ph="Zoek positie..." data-en-ph="Search position..."
                oninput="filterList('pos_list',this.value)"
                class="border border-gray-300 rounded-lg p-2 w-full mb-2 text-sm focus:outline-none focus:ring-2 focus:ring-forest-400">
            <div id="pos_selected" class="hidden text-sm font-medium text-forest-700 mb-1">
                ✓ <span data-nl="Geselecteerd" data-en="Selected">Geselecteerd</span>: <span id="pos_sel_name"></span>
            </div>
            <p class="text-xs text-gray-400 mb-1" data-nl="Klik op een positie om te selecteren" data-en="Click a position to select it">Klik op een positie om te selecteren</p>
            <div id="pos_list" class="border border-gray-300 rounded-lg max-h-52 overflow-y-auto">
                <?php foreach ($positions as $p): ?>
                <div class="list-item flex justify-between items-center py-2 px-3"
                     data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['title']) ?>"
                     onclick="selectPos(this)">
                    <span class="text-sm"><?= htmlspecialchars($p['title']) ?></span>
                    <?php if ($can_delete): ?>
                    <button type="button" class="del-btn text-red-400 hover:text-red-600 ml-2"
                        onclick="delPos(event,<?= $p['id'] ?>)">🗑</button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="position_id" name="position_id" required>
        </div>

        <!-- Klant -->
        <?php if ($_SESSION['type_id'] == 2): ?>
        <div class="mb-5">
            <label class="block text-gray-700 font-bold mb-2" data-nl="Klant" data-en="Customer">Klant</label>
            <input type="text" id="cust_search" placeholder="Zoek klant..."
                data-nl-ph="Zoek klant..." data-en-ph="Search customer..."
                oninput="filterList('cust_list',this.value)"
                class="border border-gray-300 rounded-lg p-2 w-full mb-2 text-sm focus:outline-none focus:ring-2 focus:ring-forest-400">
            <div id="cust_selected" class="hidden text-sm font-medium text-forest-700 mb-1">
                ✓ <span data-nl="Geselecteerd" data-en="Selected">Geselecteerd</span>: <span id="cust_sel_name"></span>
            </div>
            <p class="text-xs text-gray-400 mb-1" data-nl="Klik op een klant om te selecteren" data-en="Click a customer to select it">Klik op een klant om te selecteren</p>
            <div id="cust_list" class="border border-gray-300 rounded-lg max-h-52 overflow-y-auto">
                <?php foreach ($customers as $c): ?>
                <div class="list-item flex items-center py-2 px-3"
                     data-id="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['name']) ?>"
                     onclick="selectCust(this)">
                    <span class="text-sm"><?= htmlspecialchars($c['name']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" id="customer_id" name="customer_id" required>
        </div>
        <?php else: ?>
        <input type="hidden" name="customer_id" value="">
        <?php endif; ?>

        <!-- Invoer: bestand of tekst -->
        <div class="mb-5">
            <label class="block text-gray-700 font-bold mb-2" data-nl="Beschrijving invoeren" data-en="Enter Description">Beschrijving invoeren</label>
            <div class="flex gap-2 mb-3">
                <button type="button" id="tab-file" onclick="switchTab('file')"
                    class="tab-btn active text-sm px-4 py-2 rounded-lg border border-gray-300 font-medium"
                    data-nl="Bestand uploaden" data-en="Upload File">Bestand uploaden</button>
                <button type="button" id="tab-text" onclick="switchTab('text')"
                    class="tab-btn text-sm px-4 py-2 rounded-lg border border-gray-300 font-medium bg-white"
                    data-nl="Tekst plakken" data-en="Paste Text">Tekst plakken</button>
            </div>
            <div id="panel-file">
                <p class="text-xs text-gray-400 mb-1" data-nl="Ondersteund: PDF, Word (.doc/.docx)" data-en="Supported: PDF, Word (.doc/.docx)">Ondersteund: PDF, Word (.doc/.docx)</p>
                <input type="file" name="description_file" id="file_input" accept=".pdf,.doc,.docx" required
                    class="w-full border border-gray-300 rounded-lg p-2 text-sm">
            </div>
            <div id="panel-text" class="hidden">
                <p class="text-xs text-gray-400 mb-1" data-nl="Plak de volledige vacaturetekst hieronder" data-en="Paste the full vacancy text below">Plak de volledige vacaturetekst hieronder</p>
                <textarea name="paste_text" id="paste_text" rows="10"
                    placeholder="Plak hier de vacaturetekst..."
                    data-nl-ph="Plak hier de vacaturetekst..."
                    data-en-ph="Paste the vacancy text here..."
                    class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-forest-400 resize-y"></textarea>
            </div>
            <input type="hidden" name="input_method" id="input_method" value="file">
        </div>

        <button type="submit"
            class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 font-medium w-full transition"
            data-nl="Opslaan" data-en="Save">Opslaan</button>
    </form>
</div>

<script>
let lang = 'nl';

function toggleLang() {
    lang = lang === 'nl' ? 'en' : 'nl';
    const isEn = lang === 'en';
    document.getElementById('lang-btn').textContent = isEn ? 'Vertaal naar Nederlands' : 'Translate to English';
    document.querySelectorAll('[data-nl]').forEach(el => {
        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') return;
        el.textContent = isEn ? el.dataset.en : el.dataset.nl;
    });
    document.querySelectorAll('[data-nl-ph]').forEach(el => {
        el.placeholder = isEn ? el.dataset.enPh : el.dataset.nlPh;
    });
}

function switchTab(mode) {
    const isFile = mode === 'file';
    document.getElementById('panel-file').classList.toggle('hidden', !isFile);
    document.getElementById('panel-text').classList.toggle('hidden', isFile);
    document.getElementById('input_method').value = mode;
    document.getElementById('file_input').required = isFile;
    document.getElementById('paste_text').required = !isFile;
    document.getElementById('tab-file').classList.toggle('active', isFile);
    document.getElementById('tab-text').classList.toggle('active', !isFile);
    document.getElementById('tab-file').classList.toggle('bg-white', !isFile);
    document.getElementById('tab-text').classList.toggle('bg-white', isFile);
}

function selectPos(el) {
    document.querySelectorAll('#pos_list .list-item').forEach(i => i.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('position_id').value = el.dataset.id;
    document.getElementById('pos_sel_name').textContent = el.dataset.name;
    document.getElementById('pos_selected').classList.remove('hidden');
}

// Gebruik de huidige URL van de browser (werkt ook zonder .php extensie)
const SELF_URL = window.location.pathname;

function addPosition() {
    const input = document.getElementById('new_pos_input');
    const val = input.value.trim();
    if (!val) { alert(lang === 'nl' ? 'Voer een positienaam in.' : 'Enter a position name.'); return; }
    const fd = new FormData();
    fd.append('ajax_add_position', val);
    fetch(SELF_URL, { method: 'POST', body: fd })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) { alert('Fout bij toevoegen: ' + (data.error || '')); return; }
            const list = document.getElementById('pos_list');
            const div = document.createElement('div');
            div.className = 'list-item flex justify-between items-center py-2 px-3';
            div.dataset.id = data.id;
            div.dataset.name = data.title;
            div.onclick = function() { selectPos(this); };
            div.innerHTML = '<span class="text-sm">' + esc(data.title) + '</span>';
            <?php if ($can_delete): ?>
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'del-btn text-red-400 hover:text-red-600 ml-2';
            btn.textContent = '🗑';
            btn.onclick = function(e) { delPos(e, data.id); };
            div.appendChild(btn);
            <?php endif; ?>
            list.appendChild(div);
            input.value = '';
            selectPos(div);
        })
        .catch(err => alert('Verbindingsfout: ' + err.message));
}

function delPos(event, id) {
    event.stopPropagation();
    if (!confirm(lang === 'nl' ? 'Positie verwijderen?' : 'Delete position?')) return;
    const fd = new FormData();
    fd.append('ajax_delete_position', id);
    fetch(SELF_URL, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const el = document.querySelector('#pos_list .list-item[data-id="' + id + '"]');
            if (el) {
                if (document.getElementById('position_id').value == id) {
                    document.getElementById('position_id').value = '';
                    document.getElementById('pos_selected').classList.add('hidden');
                }
                el.remove();
            }
        });
}

function selectCust(el) {
    document.querySelectorAll('#cust_list .list-item').forEach(i => i.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('customer_id').value = el.dataset.id;
    document.getElementById('cust_sel_name').textContent = el.dataset.name;
    document.getElementById('cust_selected').classList.remove('hidden');
}

function filterList(listId, q) {
    document.querySelectorAll('#' + listId + ' .list-item').forEach(el => {
        el.style.display = (el.dataset.name || '').toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
    });
}

function esc(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
</script>
</body>
</html>