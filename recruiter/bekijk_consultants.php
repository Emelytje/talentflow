<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include 'header.php';

if (!isset($pdo)) {
    die("Database connection failed.");
}

// Inline status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_inline'])) {
    $consultant_id = intval($_POST['consultant_id']);
    $new_status    = $_POST['new_status'] ?? '';
    $allowed = ['Presented','First Interview','Second Interview','Hrit','Rejected','Secondment','Try and Hire','Recruitment and Selection'];
    if ($consultant_id > 0 && in_array($new_status, $allowed)) {
        $pdo->prepare("UPDATE consultant SET status = :s WHERE id = :id")
            ->execute(['s' => $new_status, 'id' => $consultant_id]);
    }
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header("Location: bekijk_consultants" . ($qs ? "?$qs" : ''));
    exit();
}

$filters = [
    'first_name' => $_GET['first_name'] ?? '',
    'last_name' => $_GET['last_name'] ?? '',
    'place' => $_GET['place'] ?? '',
    'language' => $_GET['language'] ?? '',
    'level' => $_GET['level'] ?? '',
    'diplomas' => $_GET['diplomas'] ?? '',
    'status' => $_GET['status'] ?? '',
    'job_position' => $_GET['job_position'] ?? '',
];

$query = "
    SELECT 
        c.id, c.first_name, c.last_name, c.email, c.birthdate, c.place, c.phone_number, c.directory, c.status,
        COALESCE(GROUP_CONCAT(DISTINCT cd.diploma SEPARATOR ', '), '') AS diplomas,
        COALESCE(GROUP_CONCAT(DISTINCT CONCAT(cl.language, ' (Level: ', cl.level, ')') SEPARATOR ', '), '') AS languages,
        COALESCE(GROUP_CONCAT(DISTINCT cs.skill SEPARATOR ', '), '') AS skills,
        COALESCE(GROUP_CONCAT(DISTINCT ce.experience SEPARATOR '; '), '') AS experiences,
        COALESCE(GROUP_CONCAT(DISTINCT cjp.job_position SEPARATOR ', '), '') AS job_positions,
        COALESCE(GROUP_CONCAT(DISTINCT v.name SEPARATOR ', '), 'Not Assigned') AS connected_vacancies
    FROM consultant c
    LEFT JOIN consultant_diploma cd ON c.id = cd.consultant_id
    LEFT JOIN consultant_language cl ON c.id = cl.consultant_id
    LEFT JOIN consultant_skill cs ON c.id = cs.consultant_id
    LEFT JOIN consultant_experience ce ON c.id = ce.consultant_id
    LEFT JOIN consultant_job_positions cjp ON c.id = cjp.consultant_id
    LEFT JOIN consultant_vacancy cv ON c.id = cv.consultant_id
    LEFT JOIN vacancy v ON cv.vacancy_id = v.id
    WHERE 1=1
";

$params = [];
foreach ($filters as $field => $value) {
    if (!empty(trim($value))) {
        if ($field === 'language') {
            $query .= " AND cl.language LIKE :language";
            $params['language'] = "%$value%";
        } elseif ($field === 'level') {
            $query .= " AND cl.level LIKE :level";
            $params['level'] = "%$value%";
        } elseif ($field === 'skills') {
            $query .= " AND cs.skill LIKE :skills";
            $params['skills'] = "%$value%";
        } elseif ($field === 'diplomas') {
            $query .= " AND cd.diploma LIKE :diplomas";
            $params['diplomas'] = "%$value%";
        } elseif ($field === 'status') {
            $query .= " AND c.status LIKE :status";
            $params['status'] = "%$value%";
        } elseif ($field === 'job_position') {
            $query .= " AND cjp.job_position LIKE :job_position";
            $params['job_position'] = "%$value%";
        } else {
            $query .= " AND c.$field LIKE :$field";
            $params[$field] = "%$value%";
        }
    }
}
$query .= " GROUP BY c.id";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_consultants = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$stmt) {
    die("Query preparation failed: " . implode(", ", $pdo->errorInfo()));
}

// Paginering
$per_page = 25;
$total = count($all_consultants);
$total_pages = max(1, ceil($total / $per_page));
$current_page = max(1, min((int)($_GET['page'] ?? 1), $total_pages));
$offset = ($current_page - 1) * $per_page;
$consultants = array_slice($all_consultants, $offset, $per_page);



$places_stmt = $pdo->query("SELECT DISTINCT place FROM consultant WHERE place != ''");
$places = $places_stmt->fetchAll(PDO::FETCH_COLUMN);

// Helper functie voor read more cellen
function readMoreCell($text, $limit = 40) {
    $safe = htmlspecialchars($text);
    if (mb_strlen($text) <= $limit) {
        return $safe;
    }
    $short = htmlspecialchars(mb_substr($text, 0, $limit));
    $jsonFull = json_encode($text);
    return "<span class='short-text'>{$short}... <a href='#' class='text-blue-600 text-xs hover:underline' onclick='event.stopPropagation(); toggleText(this, {$jsonFull}); return false;'>meer</a></span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Consultants</title>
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
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
            width: 100%;
            margin: 0;
            padding: 0;
            padding-top: 70px;
        }
        h1 { font-size: 2.5rem; font-weight: bold; color: rgb(255, 0, 0);}
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        table th, table td {
            padding: 15px 30px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        table th {
            background-color: rgb(224, 11, 11);
            color: #ffffff;
            font-weight: bold;
            position: sticky;
            top: 135px;
            z-index: 20;
        }

        .tabel-wrapper {
            position: relative;
            z-index: 1;
        }
        table tr:hover { background-color: #f1f3f5; }
        .container { max-width: 1200px; padding: 20px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 5px; font-size: 1rem; }
        .form-control:focus { border-color: rgb(255,0,0); outline: none; }

        .sticky-actions {
            position: sticky;
            top: 80px;
            z-index: 30;
            background-color: #ffffff;
            padding: 12px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
            width: 2700px;
        }

        .actions-inner {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }
        .checkbox-col { width: 50px; text-align: center; }
        .checkbox-col input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; }
        .pagination a {
            display: inline-block;
            padding: 5px 12px;
            margin: 2px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            color: #343a40;
            text-decoration: none;
            background: white;
        }
        .pagination a:hover { background-color: #f1f3f5; }
        .pagination a.active { background-color: rgb(255,0,0); color: white; border-color: rgb(255,0,0); }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container py-8 pt-24">
        <div class="flex justify-between items-center mb-4">
            <h1 class="text-4xl font-bold text-gray-900">Consultants</h1>
        </div>

        <div class="flex gap-6">
            <!-- Filters -->
            <div class="w-1/4 bg-white shadow-lg rounded-lg p-4">
                <h2 class="text-xl font-bold mb-4">Filters</h2>
                <form method="GET" class="space-y-4">
                   <div>
    <label for="first_name" class="block text-gray-700 font-bold">First name</label>
    <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($filters['first_name']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="last_name" class="block text-gray-700 font-bold">Last name</label>
    <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($filters['last_name']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="place" class="block text-gray-700 font-bold">Place</label>
    <input type="text" id="place" name="place" value="<?= htmlspecialchars($filters['place']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="language" class="block text-gray-700 font-bold">Language</label>
    <input type="text" id="language" name="language" value="<?= htmlspecialchars($filters['language']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="level" class="block text-gray-700 font-bold">Level</label>
    <input type="text" id="level" name="level" value="<?= htmlspecialchars($filters['level']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="diplomas" class="block text-gray-700 font-bold">Diplomas</label>
    <input type="text" id="diplomas" name="diplomas" value="<?= htmlspecialchars($filters['diplomas']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="job_position" class="block text-gray-700 font-bold">Job position</label>
    <input type="text" id="job_position" name="job_position" value="<?= htmlspecialchars($filters['job_position']) ?>" class="w-full border border-gray-300 rounded-lg p-2">
</div>

<div>
    <label for="status" class="block text-gray-700 font-bold">Status</label>
    <select id="status" name="status" class="w-full border border-gray-300 rounded-lg p-2">
        <option value="">All</option>
        <option value="Presented" <?= $filters['status'] === 'Presented' ? 'selected' : '' ?>>Presented</option>
        <option value="First Interview" <?= $filters['status'] === 'First Interview' ? 'selected' : '' ?>>First Interview</option>
        <option value="Second Interview" <?= $filters['status'] === 'Second Interview' ? 'selected' : '' ?>>Second Interview</option>
        <option value="Hrit" <?= $filters['status'] === 'Hrit' ? 'selected' : '' ?>>Hrit</option>
        <option value="Rejected" <?= $filters['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
        <option value="Secondment" <?= $filters['status'] === 'Secondment' ? 'selected' : '' ?>>Secondment</option>
        <option value="Try and Hire" <?= $filters['status'] === 'Try and Hire' ? 'selected' : '' ?>>Try and Hire</option>
        <option value="Recruitment and Selection" <?= $filters['status'] === 'Recruitment and Selection' ? 'selected' : '' ?>>Recruitment and Selection</option>
    </select>
</div>
                    <input type="hidden" name="page" value="1">
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 w-full">Apply Filters</button>
                </form>
            </div>

            <!-- Tabel -->
            <div class="w-3/4">
                <div class="sticky-actions mb-6">
                    <div class="actions-inner">
                        <a href="voeg_consultants" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 whitespace-nowrap">Add Consultant</a>
                        <button type="button" onclick="submitDeleteForm()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 whitespace-nowrap">Delete Selected</button>
                        <button type="button" onclick="submitEditForm()" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600 whitespace-nowrap">Edit Selected</button>
                        <button type="button" onclick="submitAddToVacancyForm()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 whitespace-nowrap">Add to Vacancy</button>
                        <button type="button" onclick="submitOpenMapForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 whitespace-nowrap">Open Map</button>
                        <button type="button" onclick="submitChangeStatusForm()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 whitespace-nowrap">Change Status</button>
                    </div>
                </div>
                <form method="POST" action="delete_consultants" id="deleteForm">

                    <table class="table-auto w-full bg-white shadow-lg rounded-lg">
                        <thead>
                            <tr>
                                <th class="checkbox-col"><input type="checkbox" id="select_all" onclick="toggleCheckboxes(this)"></th>
                                <th>Name</th>
                                <th>Place</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Birthdate</th>
                                <th>Diplomas</th>
                                <th>Skills</th>
                                <th>Languages</th>
                                <th>Experiences</th>
                                <th>Job Positions</th>
                                <th>Connected Vacancies</th>
                                <th>Resume</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($consultants)): ?>
    <tr>
        <td colspan="13" class="text-center text-red-500 font-bold py-6">
            Geen consultants gevonden die voldoen aan de filters.
        </td>
    </tr>
<?php endif; ?>
                            <?php foreach ($consultants as $row): ?>
                            <tr class="border-t hover:bg-gray-100" ondblclick="openMap(<?= $row['id'] ?>)" style="cursor:pointer;">
                                <td class="checkbox-col" onclick="event.stopPropagation()">
                                    <input type="checkbox" name="consultant_ids[]" value="<?= $row['id'] ?>">
                                </td>
                                <td><?= htmlspecialchars("{$row['first_name']} {$row['last_name']}") ?></td>
                                <td><?= htmlspecialchars($row['place'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['phone_number'] ?? '') ?></td>
                                <td><a href="#" onclick="openMail('<?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES) ?>'); return false;"><?= htmlspecialchars($row['email'] ?? '') ?> &#9993;</a></td>
                                <td><?= htmlspecialchars($row['birthdate'] ?? '') ?></td>
                                <td><?= readMoreCell($row['diplomas']) ?></td>
                                <td><?= readMoreCell($row['skills']) ?></td>
                                <td><?= readMoreCell($row['languages']) ?></td>
                                <td><?= readMoreCell($row['experiences']) ?></td>
                                <td><?= readMoreCell($row['job_positions']) ?></td>
                                <td><?= readMoreCell($row['connected_vacancies']) ?></td>
                                <td onclick="event.stopPropagation()">
                                    <?php if ($row['directory']):
                                        $token = sha1($row['id'] . 'talentflow_cv_direct_2025');
                                        $previewUrl = 'preview_cv_direct?id=' . $row['id'] . '&token=' . urlencode($token);
                                    ?>
                                        <a href="<?= htmlspecialchars($previewUrl) ?>" target="_blank" class="text-indigo-600 hover:underline">View Resume</a>
                                    <?php else: ?>
                                        No Directory
                                    <?php endif; ?>
                                </td>
                                <td onclick="event.stopPropagation()">
                                    <form method="POST" action="bekijk_consultants">
                                        <input type="hidden" name="update_status_inline" value="1">
                                        <input type="hidden" name="consultant_id" value="<?= $row['id'] ?>">
                                        <select name="new_status" onchange="this.form.submit()"
                                                class="border border-gray-300 rounded-lg p-1 text-sm cursor-pointer">
                                            <?php
                                            $statuses = ['Presented','First Interview','Second Interview','Hrit','Rejected','Secondment','Try and Hire','Recruitment and Selection'];
                                            foreach ($statuses as $s): ?>
                                                <option value="<?= $s ?>" <?= $row['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
<div class="text-gray-500 text-sm mt-3 text-center"><?= $total ?> resultaten — pagina <?= $current_page ?> / <?= $total_pages ?></div>

<!-- Paginering -->
                <!-- Paginering -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination mt-4 text-center">
                    <?php
                    $qp = $filters;
                    if ($current_page > 1) {
                        $qp['page'] = $current_page - 1;
                        echo '<a href="?' . http_build_query($qp) . '">←</a>';
                    }
                    for ($p = max(1, $current_page - 2); $p <= min($total_pages, $current_page + 2); $p++) {
                        $qp['page'] = $p;
                        $active = $p === $current_page ? ' active' : '';
                        echo '<a href="?' . http_build_query($qp) . '" class="' . $active . '">' . $p . '</a>';
                    }
                    if ($current_page < $total_pages) {
                        $qp['page'] = $current_page + 1;
                        echo '<a href="?' . http_build_query($qp) . '">→</a>';
                    }
                    ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleCheckboxes(source) {
            document.querySelectorAll('input[name="consultant_ids[]"]').forEach(checkbox => checkbox.checked = source.checked);
        }
        function submitDeleteForm() {
            if (!document.querySelector('input[name="consultant_ids[]"]:checked')) return alert('Select at least one consultant.');
            document.getElementById('deleteForm').submit();
        }
        function submitEditForm() {
            const checked = document.querySelectorAll('input[name="consultant_ids[]"]:checked');
            if (checked.length !== 1) return alert('Select exactly one consultant.');
            window.location.href = `edit_consultant?consultant_id=${checked[0].value}`;
        }
        function submitAddToCustomerForm() {
            const checked = document.querySelectorAll('input[name="consultant_ids[]"]:checked');
            if (checked.length !== 1) return alert('Select exactly one consultant.');
            window.location.href = `add_to_customer?consultant_id=${checked[0].value}`;
        }
        function submitAddToVacancyForm() {
            const checked = document.querySelectorAll('input[name="consultant_ids[]"]:checked');
            if (checked.length !== 1) return alert('Select exactly one consultant.');
            window.location.href = `add_to_vacancy?consultant_id=${checked[0].value}`;
        }
        function submitOpenMapForm() {
            const checked = document.querySelectorAll('input[name="consultant_ids[]"]:checked');
            if (checked.length !== 1) return alert('Select exactly one consultant.');
            window.location.href = `manage_consultant_files?consultant_id=${checked[0].value}`;
        }
        function submitChangeStatusForm() {
            const checked = document.querySelectorAll('input[name="consultant_ids[]"]:checked');
            if (checked.length !== 1) { alert('Select exactly one consultant to change the status.'); return; }
            window.location.href = `change_consultant_status?consultant_id=${checked[0].value}`;
        }
        function openMap(id) {
            window.location.href = 'manage_consultant_files?consultant_id=' + id;
        }
        function toggleText(link, fullText) {
            const span = link.parentElement;
            const isShort = link.textContent === 'meer';
            if (isShort) {
                span.innerHTML = fullText.replace(/</g, '&lt;') + ' <a href="#" class="text-blue-600 text-xs hover:underline" onclick="event.stopPropagation(); toggleText(this, ' + JSON.stringify(fullText) + '); return false;">minder</a>';
            } else {
                const short = fullText.substring(0, 40);
                span.innerHTML = short + '... <a href="#" class="text-blue-600 text-xs hover:underline" onclick="event.stopPropagation(); toggleText(this, ' + JSON.stringify(fullText) + '); return false;">meer</a>';
            }
        }
    </script>
</body>
</html>