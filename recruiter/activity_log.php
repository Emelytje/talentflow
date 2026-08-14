<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include 'header.php';
include 'activity_logger.php';

// Filters
$filter_user   = $_GET['user']   ?? '';
$filter_type   = $_GET['type']   ?? '';
$filter_van    = $_GET['van']    ?? '';
$filter_tot    = $_GET['tot']    ?? '';
$filter_search = $_GET['search'] ?? '';

$params = [];
$where  = ['1=1'];

if (!empty($filter_user)) {
    $where[]              = 'admin_name = :admin_name';
    $params['admin_name'] = $filter_user;
}
if (!empty($filter_type)) {
    $where[]         = 'entity_type = :entity_type';
    $params['entity_type'] = $filter_type;
}
if (!empty($filter_van)) {
    $where[]       = 'DATE(created_at) >= :van';
    $params['van'] = $filter_van;
}
if (!empty($filter_tot)) {
    $where[]       = 'DATE(created_at) <= :tot';
    $params['tot'] = $filter_tot;
}
if (!empty($filter_search)) {
    $where[]            = '(entity_label LIKE :search OR details LIKE :search2 OR admin_name LIKE :search3)';
    $params['search']   = '%' . $filter_search . '%';
    $params['search2']  = '%' . $filter_search . '%';
    $params['search3']  = '%' . $filter_search . '%';
}

$where_sql = implode(' AND ', $where);

// Paginering
$per_page     = 30;
$total_stmt   = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE $where_sql");
$total_stmt->execute($params);
$total        = (int) $total_stmt->fetchColumn();
$total_pages  = max(1, ceil($total / $per_page));
$current_page = max(1, min((int)($_GET['page'] ?? 1), $total_pages));
$offset       = ($current_page - 1) * $per_page;

$stmt = $pdo->prepare("
    SELECT * FROM activity_log
    WHERE $where_sql
    ORDER BY created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Unieke gebruikers voor filter dropdown
$users = $pdo->query("SELECT DISTINCT admin_name FROM activity_log ORDER BY admin_name")->fetchAll(PDO::FETCH_COLUMN);

// Statistieken vandaag
$today_count = $pdo->query("SELECT COUNT(*) FROM activity_log WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$week_count  = $pdo->query("SELECT COUNT(*) FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$top_user    = $pdo->query("SELECT admin_name, COUNT(*) as cnt FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY admin_name ORDER BY cnt DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$entity_types = [
    'consultant' => 'Consultants',
    'task'       => 'Taken',
    'meeting'    => 'Meetings',
    'vacancy'    => 'Vacatures',
    'customer'   => 'Klanten',
    'bestand'    => 'Bestanden',
    'comment'    => 'Notities',
    'solicitant' => 'Sollicitanten',
];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <title>Activitie log</title>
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
    </style>
</head>
<body>
<div class="max-w-7xl mx-auto px-4 py-8">

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-red-600">Activitie Log</h1>
            <p class="text-gray-500 text-sm mt-1">Overvieuw from all activities </p>
        </div>
        <a href="activity_log?<?= http_build_query(array_merge($_GET, ['export' => 1])) ?>"
           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 text-sm">
            ↓ Export CSV
        </a>
    </div>

    <!-- Statistieken -->
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow p-4 text-center">
            <div class="text-3xl font-bold text-red-600"><?= $today_count ?></div>
            <div class="text-gray-500 text-sm mt-1">Actions today</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4 text-center">
            <div class="text-3xl font-bold text-forest-600"><?= $week_count ?></div>
            <div class="text-gray-500 text-sm mt-1">Actions this week</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4 text-center">
            <div class="text-3xl font-bold text-green-600"><?= htmlspecialchars($top_user['admin_name'] ?? '—') ?></div>
            <div class="text-gray-500 text-sm mt-1">Most active this week</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Users</label>
                <select name="user" class="border border-gray-300 rounded-lg p-2 text-sm">
                    <option value="">All users</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= htmlspecialchars($u) ?>" <?= $filter_user === $u ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Type</label>
                <select name="type" class="border border-gray-300 rounded-lg p-2 text-sm">
                    <option value="">Alle types</option>
                    <?php foreach ($entity_types as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $filter_type === $val ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                <input type="date" name="van" value="<?= htmlspecialchars($filter_van) ?>"
                       class="border border-gray-300 rounded-lg p-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Until</label>
                <input type="date" name="tot" value="<?= htmlspecialchars($filter_tot) ?>"
                       class="border border-gray-300 rounded-lg p-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Search</label>
                <input type="text" name="search" value="<?= htmlspecialchars($filter_search) ?>"
                       placeholder="Name, action..."
                       class="border border-gray-300 rounded-lg p-2 text-sm w-48">
            </div>
            <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm">
                Filter
            </button>
            <a href="activity_log" class="text-gray-500 hover:text-gray-700 text-sm py-2">Reset</a>
        </form>
    </div>

    <!-- Log tabel -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-forest-700 text-white">
                    <th class="px-4 py-3 text-left w-40">Date & time</th>
                    <th class="px-4 py-3 text-left w-32">User</th>
                    <th class="px-4 py-3 text-left">Action</th>
                    <th class="px-4 py-3 text-left">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-gray-400 py-8">No activities found.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($logs as $log):
                    [$icon, $label, $color] = activity_label($log['action']);
                    $colors = [
                        'green'  => 'bg-green-100 text-green-700',
                        'red'    => 'bg-red-100 text-red-700',
                        'yellow' => 'bg-copper-100 text-copper-700',
                        'blue'   => 'bg-forest-100 text-forest-700',
                        'purple' => 'bg-purple-100 text-purple-700',
                        'indigo' => 'bg-forest-100 text-forest-700',
                        'gray'   => 'bg-gray-100 text-gray-700',
                    ];
                    $badge = $colors[$color] ?? $colors['gray'];
                    $dt    = date('d/m/Y H:i', strtotime($log['created_at']));
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-400 whitespace-nowrap"><?= $dt ?></td>
                    <td class="px-4 py-3 font-medium text-gray-700">
                        <?= htmlspecialchars($log['admin_name']) ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold <?= $badge ?>">
                            <?= $icon ?> <?= $label ?>
                        </span>
                        <?php if (!empty($log['entity_label'])): ?>
                            <span class="ml-2 text-gray-700 font-medium">
                                <?= htmlspecialchars($log['entity_label']) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs">
                        <?= htmlspecialchars($log['details'] ?? '') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginering -->
    <div class="text-center text-gray-400 text-sm mt-3"><?= $total ?> Activities — Page <?= $current_page ?> / <?= $total_pages ?></div>
    <?php if ($total_pages > 1): ?>
    <div class="flex justify-center gap-1 mt-3">
        <?php
        $qp = $_GET;
        if ($current_page > 1) {
            $qp['page'] = $current_page - 1;
            echo '<a href="?' . http_build_query($qp) . '" class="px-3 py-1 border rounded hover:bg-gray-100">←</a>';
        }
        for ($p = max(1, $current_page - 2); $p <= min($total_pages, $current_page + 2); $p++) {
            $qp['page'] = $p;
            $active = $p === $current_page ? 'bg-red-600 text-white' : 'bg-white hover:bg-gray-100';
            echo '<a href="?' . http_build_query($qp) . '" class="px-3 py-1 border rounded ' . $active . '">' . $p . '</a>';
        }
        if ($current_page < $total_pages) {
            $qp['page'] = $current_page + 1;
            echo '<a href="?' . http_build_query($qp) . '" class="px-3 py-1 border rounded hover:bg-gray-100">→</a>';
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<?php
// CSV Export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="activiteiten_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Datum', 'Gebruiker', 'Actie', 'Object', 'Details'], ';');
    $all = $pdo->prepare("SELECT * FROM activity_log WHERE $where_sql ORDER BY created_at DESC");
    $all->execute($params);
    foreach ($all->fetchAll(PDO::FETCH_ASSOC) as $row) {
        [, $label] = activity_label($row['action']);
        fputcsv($out, [
            date('d/m/Y H:i', strtotime($row['created_at'])),
            $row['admin_name'],
            $label,
            $row['entity_label'] ?? '',
            $row['details'] ?? '',
        ], ';');
    }
    fclose($out);
    exit();
}
?>
</body>
</html>
