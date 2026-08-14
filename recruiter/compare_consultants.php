<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include 'header.php';

// Haal alle consultants op voor de dropdowns
$all = $pdo->query("SELECT id, first_name, last_name FROM consultant ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_ASSOC);

$id1 = intval($_GET['c1'] ?? 0);
$id2 = intval($_GET['c2'] ?? 0);

function getConsultant(PDO $pdo, int $id): ?array {
    if ($id <= 0) return null;

    $stmt = $pdo->prepare("SELECT * FROM consultant WHERE id = ?");
    $stmt->execute([$id]);
    $c = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$c) return null;

    $c['diplomas'] = $pdo->prepare("SELECT diploma FROM consultant_diploma WHERE consultant_id = ?")->execute([$id])
        ? $pdo->prepare("SELECT diploma FROM consultant_diploma WHERE consultant_id = ?")->execute([$id]) && ($s = $pdo->prepare("SELECT diploma FROM consultant_diploma WHERE consultant_id = ?")) && $s->execute([$id]) ? $s->fetchAll(PDO::FETCH_COLUMN) : []
        : [];

    $s = $pdo->prepare("SELECT diploma FROM consultant_diploma WHERE consultant_id = ?"); $s->execute([$id]);
    $c['diplomas'] = $s->fetchAll(PDO::FETCH_COLUMN);

    $s = $pdo->prepare("SELECT CONCAT(language, ' (', level, ')') FROM consultant_language WHERE consultant_id = ?"); $s->execute([$id]);
    $c['languages'] = $s->fetchAll(PDO::FETCH_COLUMN);

    $s = $pdo->prepare("SELECT skill FROM consultant_skill WHERE consultant_id = ?"); $s->execute([$id]);
    $c['skills'] = $s->fetchAll(PDO::FETCH_COLUMN);

    $s = $pdo->prepare("SELECT experience FROM consultant_experience WHERE consultant_id = ?"); $s->execute([$id]);
    $c['experiences'] = $s->fetchAll(PDO::FETCH_COLUMN);

    $s = $pdo->prepare("SELECT job_position FROM consultant_job_positions WHERE consultant_id = ?"); $s->execute([$id]);
    $c['job_positions'] = $s->fetchAll(PDO::FETCH_COLUMN);

    $s = $pdo->prepare("SELECT v.name FROM consultant_vacancy cv JOIN vacancy v ON cv.vacancy_id = v.id WHERE cv.consultant_id = ?"); $s->execute([$id]);
    $c['vacancies'] = $s->fetchAll(PDO::FETCH_COLUMN);

    return $c;
}

$c1 = getConsultant($pdo, $id1);
$c2 = getConsultant($pdo, $id2);

function renderList(array $items, string $empty = '—'): string {
    if (empty($items)) return '<span class="text-gray-400 italic">' . $empty . '</span>';
    return implode('', array_map(fn($i) => '<span class="inline-block bg-gray-100 text-gray-700 text-xs rounded-full px-2 py-0.5 mr-1 mb-1">' . htmlspecialchars($i) . '</span>', $items));
}

function diffClass(string $a, string $b): string {
    return $a === $b ? '' : 'ring-2 ring-copper-400';
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Consultant Vergelijking</title>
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
        body { padding-top: 80px; background: #f8f9fa; }
        .col-header { background: linear-gradient(135deg, #dc2626, #991b1b); }
        .row-label { background: #f3f4f6; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; }
        .cell { vertical-align: top; padding: 14px 16px; border-bottom: 1px solid #e5e7eb; }
        html.dark .row-label { background: #374151; color: #9ca3af; }
        html.dark .cell { border-color: #374151; }
        html.dark body { background: #111827; }
    </style>
</head>
<body>
<div class="max-w-6xl mx-auto px-4 py-8">

    <h1 class="text-3xl font-bold text-red-600 mb-2">Consultant Vergelijking</h1>
    <p class="text-gray-500 text-sm mb-6">Selecteer twee consultants om ze naast elkaar te vergelijken.</p>

    <!-- Selectie form -->
    <form method="GET" class="bg-white rounded-xl shadow p-5 mb-8 flex flex-wrap gap-4 items-end">
        <div class="flex-1 min-w-48">
            <label class="block text-xs font-bold text-gray-600 mb-1">Consultant 1</label>
            <select name="c1" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                <option value="">— Selecteer —</option>
                <?php foreach ($all as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $id1 === (int)$a['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex-1 min-w-48">
            <label class="block text-xs font-bold text-gray-600 mb-1">Consultant 2</label>
            <select name="c2" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                <option value="">— Selecteer —</option>
                <?php foreach ($all as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $id2 === (int)$a['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 text-sm font-semibold">
            Vergelijk
        </button>
        <?php if ($c1 || $c2): ?>
            <a href="compare_consultants" class="text-gray-400 hover:text-gray-600 text-sm py-2">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($id1 && $id2 && (!$c1 || !$c2)): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-6">
            Een of beide consultants werden niet gevonden.
        </div>
    <?php endif; ?>

    <?php if ($c1 && $c2): ?>

    <!-- Vergelijkingstabel -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="row-label cell w-36"></th>
                    <th class="col-header text-white text-left cell">
                        <div class="text-lg font-bold"><?= htmlspecialchars($c1['first_name'] . ' ' . $c1['last_name']) ?></div>
                        <div class="text-red-200 text-xs mt-0.5"><?= htmlspecialchars($c1['status'] ?? '—') ?></div>
                        <a href="edit_consultant?consultant_id=<?= $c1['id'] ?>" class="inline-block mt-2 text-xs bg-white/20 hover:bg-white/30 text-white px-3 py-1 rounded-full"> Bewerken</a>
                    </th>
                    <th class="col-header text-white text-left cell">
                        <div class="text-lg font-bold"><?= htmlspecialchars($c2['first_name'] . ' ' . $c2['last_name']) ?></div>
                        <div class="text-red-200 text-xs mt-0.5"><?= htmlspecialchars($c2['status'] ?? '—') ?></div>
                        <a href="edit_consultant?consultant_id=<?= $c2['id'] ?>" class="inline-block mt-2 text-xs bg-white/20 hover:bg-white/30 text-white px-3 py-1 rounded-full">Bewerken</a>
                    </th>
                </tr>
            </thead>
            <tbody>

                <!-- Basis info -->
                <tr><td colspan="3" class="row-label cell text-center text-xs py-2">Basis informatie</td></tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">E-mail</td>
                    <td class="cell text-sm"><a href="#" onclick="openMail('<?= htmlspecialchars($c1['email'], ENT_QUOTES) ?>');return false;" class="text-red-600 hover:underline"><?= htmlspecialchars($c1['email']) ?></a></td>
                    <td class="cell text-sm"><a href="#" onclick="openMail('<?= htmlspecialchars($c2['email'], ENT_QUOTES) ?>');return false;" class="text-red-600 hover:underline"><?= htmlspecialchars($c2['email']) ?></a></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Telefoon</td>
                    <td class="cell text-sm"><?= htmlspecialchars($c1['phone_number'] ?? '—') ?></td>
                    <td class="cell text-sm"><?= htmlspecialchars($c2['phone_number'] ?? '—') ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Adres</td>
                    <td class="cell text-sm"><?= htmlspecialchars($c1['place'] ?? '—') ?></td>
                    <td class="cell text-sm"><?= htmlspecialchars($c2['place'] ?? '—') ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Geboortedatum</td>
                    <td class="cell text-sm"><?= $c1['birthdate'] ? date('d/m/Y', strtotime($c1['birthdate'])) : '—' ?></td>
                    <td class="cell text-sm"><?= $c2['birthdate'] ? date('d/m/Y', strtotime($c2['birthdate'])) : '—' ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Status</td>
                    <td class="cell text-sm">
                        <span class="inline-block bg-forest-100 text-forest-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                            <?= htmlspecialchars($c1['status'] ?? '—') ?>
                        </span>
                    </td>
                    <td class="cell text-sm">
                        <span class="inline-block bg-forest-100 text-forest-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                            <?= htmlspecialchars($c2['status'] ?? '—') ?>
                        </span>
                    </td>
                </tr>

                <!-- CV -->
                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">CV</td>
                    <td class="cell text-sm">
                        <?php if (!empty($c1['directory'])): ?>
                            <a href="../<?= htmlspecialchars($c1['directory']) ?>" target="_blank" class="text-red-600 hover:underline">Bekijk CV</a>
                        <?php else: ?>
                            <span class="text-gray-400 italic">Geen CV</span>
                        <?php endif; ?>
                    </td>
                    <td class="cell text-sm">
                        <?php if (!empty($c2['directory'])): ?>
                            <a href="../<?= htmlspecialchars($c2['directory']) ?>" target="_blank" class="text-red-600 hover:underline">Bekijk CV</a>
                        <?php else: ?>
                            <span class="text-gray-400 italic">Geen CV</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Kennis & vaardigheden -->
                <tr><td colspan="3" class="row-label cell text-center text-xs py-2">Kennis & Vaardigheden</td></tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Diploma's</td>
                    <td class="cell text-sm"><?= renderList($c1['diplomas']) ?></td>
                    <td class="cell text-sm"><?= renderList($c2['diplomas']) ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Talen</td>
                    <td class="cell text-sm"><?= renderList($c1['languages']) ?></td>
                    <td class="cell text-sm"><?= renderList($c2['languages']) ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Skills</td>
                    <td class="cell text-sm"><?= renderList($c1['skills']) ?></td>
                    <td class="cell text-sm"><?= renderList($c2['skills']) ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Ervaringen</td>
                    <td class="cell text-sm"><?= renderList($c1['experiences']) ?></td>
                    <td class="cell text-sm"><?= renderList($c2['experiences']) ?></td>
                </tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Functies</td>
                    <td class="cell text-sm"><?= renderList($c1['job_positions']) ?></td>
                    <td class="cell text-sm"><?= renderList($c2['job_positions']) ?></td>
                </tr>

                <!-- Vacatures -->
                <tr><td colspan="3" class="row-label cell text-center text-xs py-2">Vacatures</td></tr>

                <tr class="hover:bg-gray-50">
                    <td class="row-label cell">Vacatures</td>
                    <td class="cell text-sm"><?= renderList($c1['vacancies'], 'Niet toegewezen') ?></td>
                    <td class="cell text-sm"><?= renderList($c2['vacancies'], 'Niet toegewezen') ?></td>
                </tr>

                <!-- Gedeelde skills highlight -->
                <?php
                $shared_skills = array_intersect($c1['skills'], $c2['skills']);
                $shared_langs  = array_intersect($c1['languages'], $c2['languages']);
                if (!empty($shared_skills) || !empty($shared_langs)):
                ?>
                <tr><td colspan="3" class="row-label cell text-center text-xs py-2">Overeenkomsten</td></tr>
                <?php if (!empty($shared_skills)): ?>
                <tr class="bg-green-50">
                    <td class="row-label cell">Gemeensch. skills</td>
                    <td colspan="2" class="cell text-sm text-center"><?= renderList(array_values($shared_skills)) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($shared_langs)): ?>
                <tr class="bg-green-50">
                    <td class="row-label cell">Gemeensch. talen</td>
                    <td colspan="2" class="cell text-sm text-center"><?= renderList(array_values($shared_langs)) ?></td>
                </tr>
                <?php endif; ?>
                <?php endif; ?>

            </tbody>
        </table>
    </div>

    <?php elseif (!$id1 && !$id2): ?>
        <div class="text-center py-16 text-gray-400">
            <div class="text-5xl mb-4"></div>
            <p class="text-lg">Selecteer twee consultants hierboven om te starten.</p>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
