<?php
session_start();

if (!isset($_SESSION['type_id'])) {
    header("Location: login?error=You must log in to access this page.");
    exit();
}

include 'config/database/connect.php';
include 'header.php';

// Bovenste statistieken
$allVacancies = $pdo->query("
    SELECT COUNT(*)
    FROM vacancy
")->fetchColumn();

// CV's geüpload deze week
$cvsThisWeek = $pdo->query("
    SELECT COUNT(*)
    FROM consultant
    WHERE directory IS NOT NULL
      AND directory <> ''
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
")->fetchColumn();

$allTasks = $pdo->query("
    SELECT COUNT(*)
    FROM customer_tasks
")->fetchColumn();

$openTasks = $pdo->query("
    SELECT COUNT(*)
    FROM customer_tasks
    WHERE status <> 'done'
")->fetchColumn();

$plannedMeetings = $pdo->query("
    SELECT COUNT(*)
    FROM customer_tasks
    WHERE type = 'meeting'
")->fetchColumn();

$totalCandidates = $pdo->query("
    SELECT COUNT(*)
    FROM consultant
")->fetchColumn();

// CV's deze week - detail lijst
$cvsThisWeekList = $pdo->query("
    SELECT id, CONCAT(first_name, ' ', last_name) AS name, directory, created_at
    FROM consultant
    WHERE directory IS NOT NULL
      AND directory <> ''
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$hires = $pdo->query("
    SELECT COUNT(DISTINCT id)
    FROM consultant
    WHERE status = 'Hrit'
       OR id IN (SELECT consultant_id FROM customer_consultant)
")->fetchColumn();

// Consultants per status (echte statussen)
$statusRows = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM consultant
    WHERE status IS NOT NULL AND status <> ''
    GROUP BY status
    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = array_column($statusRows, 'status');
$statusData   = array_map('intval', array_column($statusRows, 'total'));

// Grafiek 2: taken per status
$taskStats = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM customer_tasks
    WHERE type = 'task'
    GROUP BY status
    ORDER BY status ASC
")->fetchAll(PDO::FETCH_ASSOC);

$taskLabels = [];
$taskData = [];

foreach ($taskStats as $row) {
    $taskLabels[] = $row['status'];
    $taskData[] = (int)$row['total'];
}

// Grafiek 3: meetings per klant
$meetingStats = $pdo->query("
    SELECT c.name, COUNT(*) AS total
    FROM customer_tasks ct
    INNER JOIN customer c ON c.id = ct.customer_id
    WHERE ct.type = 'meeting'
    GROUP BY c.id, c.name
    ORDER BY total DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$meetingLabels = [];
$meetingData = [];

foreach ($meetingStats as $row) {
    $meetingLabels[] = $row['name'];
    $meetingData[] = (int)$row['total'];
}
?>
<?php
// Recente activiteiten voor dashboard
$recent_activity = [];
try {
    $act_stmt = $pdo->query("SELECT admin_name, action, entity_label, created_at FROM activity_log ORDER BY created_at DESC LIMIT 8");
    $recent_activity = $act_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { /* tabel bestaat nog niet */ }

$action_icons = [
    'consultant_toegevoegd' => '', 'consultant_verwijderd' => '', 'consultant_bewerkt' => '',
    'solicitant_toegevoegd_als_consultant' => '', 'bestand_geupload' => '',
    'taak_aangemaakt' => '', 'taak_afgevinkt' => '', 'taak_verwijderd' => '',
    'meeting_aangemaakt' => '', 'consultant_aan_klant' => '',
    'vacature_toegevoegd' => '', 'vacature_verwijderd' => '',
    'klant_toegevoegd' => '', 'klant_verwijderd' => '',
    'comment_toegevoegd' => '', 'status_gewijzigd' => '',
    'solicitant_verwijderd' => '', 'consultant_aan_vacature' => '',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalentFlow Portaal</title>
    <link rel="shortcut icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 32 32%22><rect width=%2232%22 height=%2232%22 rx=%227%22 fill=%22%23234a34%22/><text x=%2216%22 y=%2222%22 font-size=%2218%22 text-anchor=%22middle%22>🍃</text></svg>" type="image/x-icon">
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container mx-auto p-6 pt-24">
        <h1 class="text-4xl font-bold mb-8 text-center text-forest-700">TalentFlow Dashboard</h1>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">Vacancies</p>
                <p class="text-3xl font-bold text-forest-700"><?= (int)$allVacancies ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">Candidates</p>
                <p class="text-3xl font-bold text-forest-700"><?= (int)$totalCandidates ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">All Tasks</p>
                <p class="text-3xl font-bold text-forest-700"><?= (int)$allTasks ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">Meetings</p>
                <p class="text-3xl font-bold text-forest-700"><?= (int)$plannedMeetings ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-5 cursor-pointer hover:shadow-md transition-shadow select-none" ondblclick="openCvModal()">
                <p class="text-sm text-gray-500 mb-2">Resumes this week</p>
                <p class="text-3xl font-bold text-forest-700"><?= (int)$cvsThisWeek ?></p>
                <p class="text-xs text-gray-400 mt-1">Doucle click fot details</p>
            </div>
        </div>

        <!-- Modal: CV's deze week -->
        <div id="cvModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b">
                    <h2 class="text-lg font-bold text-forest-700">Resumes this week</h2>
                    <button onclick="closeCvModal()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
                </div>
                <div class="overflow-y-auto max-h-96">
                    <?php if (empty($cvsThisWeekList)): ?>
                        <p class="text-center text-gray-400 py-10">No resumes found this week.</p>
                    <?php else: ?>
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 sticky top-0">
                                <tr>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Name</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Date</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cvsThisWeekList as $cv):
                                    $ext = strtolower(pathinfo($cv['directory'], PATHINFO_EXTENSION));
                                    $isWord = in_array($ext, ['doc', 'docx']);
                                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                                    $absUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/' . ltrim($cv['directory'], '/');
                                    $googleUrl = 'https://docs.google.com/gview?url=' . urlencode($absUrl) . '&embedded=true';
                                ?>
                                <tr class="border-t hover:bg-gray-50">
                                    <td class="px-6 py-3 font-medium">
                                        <a href="recruiter/edit_consultant?consultant_id=<?= (int)$cv['id'] ?>"
                                           class="text-gray-800 hover:text-forest-700 hover:underline">
                                            <?= htmlspecialchars($cv['name']) ?>
                                        </a>
                                    </td>
                                    <td class="px-6 py-3 text-gray-500"><?= date('d/m/Y', strtotime($cv['created_at'])) ?></td>
                                    <td class="px-6 py-3">
                                        <div class="flex gap-2">
                                            <a href="recruiter/edit_consultant?consultant_id=<?= (int)$cv['id'] ?>"
                                               class="text-forest-600 hover:text-forest-800 text-xs px-2 py-1 border border-forest-200 rounded hover:bg-forest-50">
                                                Profile
                                          
                                           
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                <div class="px-6 py-3 border-t text-right text-xs text-gray-400">
                    <?= count($cvsThisWeekList) ?> result<?= count($cvsThisWeekList) !== 1 ? 'en' : '' ?>
                </div>
            </div>
        </div>

        <!-- Modal: PDF Preview -->
        <div id="cvPreviewModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center bg-black/70">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl mx-4 flex flex-col" style="height:90vh;">
                <div class="flex items-center justify-between px-6 py-3 border-b flex-shrink-0">
                    <h2 class="text-base font-bold text-forest-700" id="cvPreviewTitle">CV Preview</h2>
                    <button onclick="closeCvPreview()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
                </div>
                <div class="flex-1 relative bg-gray-100 overflow-hidden">
                    <div id="cvPreviewLoading" class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm">
                        Loading preview...
                    </div>
                    <iframe id="cvPreviewFrame" src="" class="w-full h-full border-0 hidden"
                            onload="document.getElementById('cvPreviewLoading').style.display='none'; this.classList.remove('hidden');"></iframe>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">Open Tasks</p>
                <p class="text-3xl font-bold"><?= (int)$openTasks ?></p>
            </div>

            <div class="bg-white rounded-lg shadow p-5">
                <p class="text-sm text-gray-500 mb-2">Hires</p>
                <p class="text-3xl font-bold"><?= (int)$hires ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mb-4">
            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="text-base font-semibold mb-3">Consultants by Status</h2>
                <div class="h-56">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="text-base font-semibold mb-3">Tasks by Status</h2>
                <div class="h-56">
                    <canvas id="tasksChart"></canvas>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="text-base font-semibold mb-3">Meetings by Customer</h2>
                <div class="h-56">
                    <canvas id="meetingsChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-4">
                <h2 class="text-base font-semibold mb-3">Overview</h2>
                <table class="w-full text-sm">
                    <tbody>
                        <tr class="border-b"><td class="py-2 text-gray-500">Vacancies</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$allVacancies ?></td></tr>
                        <tr class="border-b"><td class="py-2 text-gray-500">Candidates</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$totalCandidates ?></td></tr>
                        <tr class="border-b"><td class="py-2 text-gray-500">All Tasks</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$allTasks ?></td></tr>
                        <tr class="border-b"><td class="py-2 text-gray-500">Open Tasks</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$openTasks ?></td></tr>
                        <tr class="border-b"><td class="py-2 text-gray-500">Meetings</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$plannedMeetings ?></td></tr>
                        <tr class="border-b"><td class="py-2 text-gray-500">Hires</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$hires ?></td></tr>
                        <tr><td class="py-2 text-gray-500">Resumes this week</td><td class="py-2 font-bold text-right text-forest-700"><?= (int)$cvsThisWeek ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function openCvModal() {
            document.getElementById('cvModal').classList.remove('hidden');
        }
        function closeCvModal() {
            document.getElementById('cvModal').classList.add('hidden');
        }
        document.getElementById('cvModal').addEventListener('click', function(e) {
            if (e.target === this) closeCvModal();
        });

        function openCvPreview(url, name) {
            document.getElementById('cvPreviewTitle').textContent = name;
            document.getElementById('cvPreviewLoading').style.display = 'flex';
            const frame = document.getElementById('cvPreviewFrame');
            frame.classList.add('hidden');
            frame.src = url;
            document.getElementById('cvPreviewModal').classList.remove('hidden');
        }
        function closeCvPreview() {
            document.getElementById('cvPreviewModal').classList.add('hidden');
            document.getElementById('cvPreviewFrame').src = '';
        }
        document.getElementById('cvPreviewModal').addEventListener('click', function(e) {
            if (e.target === this) closeCvPreview();
        });

        const statusLabels = <?= json_encode($statusLabels) ?>;
        const statusData = <?= json_encode($statusData) ?>;

        const taskLabels = <?= json_encode($taskLabels) ?>;
        const taskData = <?= json_encode($taskData) ?>;

        const meetingLabels = <?= json_encode($meetingLabels) ?>;
        const meetingData = <?= json_encode($meetingData) ?>;

        new Chart(document.getElementById('statusChart'), {
            type: 'bar',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Consultants',
                    data: statusData,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        new Chart(document.getElementById('tasksChart'), {
            type: 'bar',
            data: {
                labels: taskLabels,
                datasets: [{
                    label: 'Tasks',
                    data: taskData,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        new Chart(document.getElementById('meetingsChart'), {
            type: 'bar',
            data: {
                labels: meetingLabels,
                datasets: [{
                    label: 'Meetings',
                    data: meetingData,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

    </script>

        <div style="max-width:1200px; margin: 0 auto 2rem auto; padding: 0 1.5rem;">
            <div class="bg-white rounded-lg shadow p-4">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                    <h2 style="font-size:1rem; font-weight:600;"> Recent activities</h2>
                    <a href="recruiter/activity_log" style="color:#dc2626; font-size:0.75rem;">View all →</a>
                </div>
                <?php if (empty($recent_activity)): ?>
                    <p style="color:#9ca3af; font-size:0.875rem; text-align:center; padding:1rem 0;">No activities logged yet.</p>
                <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($recent_activity as $a):
                        $icon = $action_icons[$a['action']] ?? '';
                        $dt = date('d/m H:i', strtotime($a['created_at']));
                    ?>
                    <li style="padding:0.5rem 0; border-bottom:1px solid #f3f4f6; display:flex; align-items:center; gap:0.5rem; font-size:0.875rem;">
                        <span style="font-size:1.1rem;"><?= $icon ?></span>
                        <div style="flex:1; min-width:0;">
                            <span style="font-weight:500; color:#374151;"><?= htmlspecialchars($a['admin_name']) ?></span>
                            <span style="color:#6b7280; margin-left:0.25rem;"><?= htmlspecialchars($a['entity_label'] ?? '') ?></span>
                        </div>
                        <span style="color:#9ca3af; font-size:0.75rem; white-space:nowrap;"><?= $dt ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

</body>
</html>