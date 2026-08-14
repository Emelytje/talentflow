<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include 'header.php';

// ID ophalen via email uit sessie
$session_email = $_SESSION['email'] ?? null;
if (!$session_email) {
    die("Sessie fout: niet ingelogd.");
}
$id_stmt = $pdo->prepare("SELECT id FROM admin WHERE email = ?");
$id_stmt->execute([$session_email]);
$admin_id = $id_stmt->fetchColumn();
if (!$admin_id) {
    die("Sessie fout: gebruiker niet gevonden.");
}

// Genereer nieuw token indien gevraagd
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_token'])) {
    $new_token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE admin SET calendar_token = ? WHERE id = ?")->execute([$new_token, $admin_id]);
    header("Location: calendar_settings");
    exit();
}

// Haal huidig token op
$stmt = $pdo->prepare("SELECT calendar_token, username FROM admin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);
$token = $admin['calendar_token'] ?? null;

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base_url  = $protocol . '://' . $_SERVER['HTTP_HOST'];
$feed_url  = $base_url . '/admin/recruiter/calendar.php?token=' . ($token ?? '');
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Kalender Koppeling</title>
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
<body class="bg-gray-50 pt-24 px-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-2xl font-bold text-red-600 mb-2">Outlook Kalender Koppeling</h1>
        <p class="text-gray-500 mb-6">Abonneer Outlook op jouw persoonlijke TalentFlow-kalender. Taken, meetings en contract-vervaldatums verschijnen automatisch.</p>

        <?php if ($token): ?>
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-1">Jouw kalender URL</label>
                <div class="flex gap-2">
                    <input type="text" id="feed_url" value="<?= htmlspecialchars($feed_url) ?>"
                           readonly class="flex-1 border border-gray-300 rounded-lg p-2 text-sm bg-gray-50 font-mono">
                    <button onclick="copyUrl()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm whitespace-nowrap">
                        Kopieer
                    </button>
                </div>
                <p id="copy_msg" class="text-green-600 text-xs mt-1 hidden">URL gekopieerd!</p>
            </div>

            <div class="bg-forest-50 border border-forest-200 rounded-lg p-5 mb-6">
                <h2 class="font-bold text-forest-800 mb-3">Hoe toe te voegen in Outlook</h2>
                <ol class="text-sm text-forest-900 space-y-2 list-decimal list-inside">
                    <li>Open <strong>Outlook</strong> (desktop of web)</li>
                    <li>Ga naar <strong>Kalender</strong></li>
                    <li>Klik op <strong>"Kalender toevoegen"</strong></li>
                    <li>Kies <strong>"Via internet abonneren"</strong></li>
                    <li>Plak de URL hierboven en klik <strong>Importeren</strong></li>
                    <li>Outlook synchroniseert automatisch elke paar uur </li>
                </ol>
            </div>

            <div class="bg-copper-50 border border-copper-200 rounded-lg p-4 mb-6 text-sm text-copper-800">
                <strong>Let op:</strong> deze URL geeft toegang tot jouw kalenderdata. Deel hem niet met anderen.
                Als je de URL wil herinstellen (bv. bij verlies), genereer dan een nieuw token de oude URL werkt dan niet meer.
            </div>

            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                <h2 class="font-bold text-gray-700 mb-2">Wat staat er in de kalender?</h2>
                <ul class="text-sm text-gray-600 space-y-1">
                    <li><strong>Taken</strong> als hele dag events op de vervaldatum</li>
                    <li><strong>Meetings</strong> als tijdsblok van 1 uur</li>
                    <li><strong>Contract vervaldatum</strong> op de einddatum van het contract</li>
                    <li><strong>Contract reminder</strong> 1 week voor de vervaldatum</li>
                </ul>
            </div>

        <?php else: ?>
            <div class="bg-copper-50 border border-copper-200 rounded-lg p-5 mb-6 text-sm text-copper-800">
                Je hebt nog geen kalender URL. Genereer er een om te beginnen.
            </div>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="generate_token"
                    onclick="return confirm('<?= $token ? 'Dit maakt een nieuwe URL aan. De oude URL werkt dan niet meer. Doorgaan?' : 'Kalender URL aanmaken?' ?>')"
                    class="bg-gray-700 text-white px-5 py-2 rounded-lg hover:bg-gray-800 text-sm">
                <?= $token ? 'Nieuw token genereren' : 'Kalender URL aanmaken' ?>
            </button>
        </form>
    </div>

    <script>
        function copyUrl() {
            const input = document.getElementById('feed_url');
            input.select();
            navigator.clipboard.writeText(input.value).then(() => {
                const msg = document.getElementById('copy_msg');
                msg.classList.remove('hidden');
                setTimeout(() => msg.classList.add('hidden'), 3000);
            });
        }
    </script>
</body>
</html>