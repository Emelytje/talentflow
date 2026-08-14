<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';

if (!isset($pdo)) {
    die("Database connection failed.");
}

$filters = [
    'first_name'   => $_GET['first_name']   ?? '',
    'last_name'    => $_GET['last_name']    ?? '',
    'place'        => $_GET['place']        ?? '',
    'language'     => $_GET['language']     ?? '',
    'level'        => $_GET['level']        ?? '',
    'diplomas'     => $_GET['diplomas']     ?? '',
    'status'       => $_GET['status']       ?? '',
    'job_position' => $_GET['job_position'] ?? '',
];

$query = "
    SELECT 
        c.id, c.first_name, c.last_name, c.email, c.birthdate, c.place, c.phone_number, c.status,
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

function buildMultiOrFilter($values, $field_prefix, $param_prefix, &$params, $like = true) {
    $items = array_filter(array_map('trim', explode(',', $values)));
    $placeholders = [];
    foreach ($items as $i => $item) {
        $key = $param_prefix . "_" . $i;
        $placeholders[] = "$field_prefix LIKE :$key";
        $params[$key] = $like ? "%$item%" : "$item%";
    }
    return "(" . implode(" OR ", $placeholders) . ")";
}

foreach ($filters as $field => $value) {
    if (!empty(trim($value))) {
        if ($field === 'first_name' || $field === 'last_name') {
            $query .= " AND " . buildMultiOrFilter($value, "c.$field", $field, $params, false);
        } elseif ($field === 'language') {
            $query .= " AND " . buildMultiOrFilter($value, "cl.language", "language", $params);
        } elseif ($field === 'level') {
            $query .= " AND " . buildMultiOrFilter($value, "cl.level", "level", $params);
        } elseif ($field === 'skills') {
            $query .= " AND " . buildMultiOrFilter($value, "cs.skill", "skills", $params);
        } elseif ($field === 'diplomas') {
            $query .= " AND " . buildMultiOrFilter($value, "cd.diploma", "diplomas", $params);
        } elseif ($field === 'status') {
            $items = array_filter(array_map('trim', explode(',', $value)));
            $placeholders = [];
            foreach ($items as $i => $item) {
                $key = "status_$i";
                $placeholders[] = "c.status LIKE :$key";
                $params[$key] = "%$item%";
            }
            $query .= " AND (" . implode(" OR ", $placeholders) . ")";
        } elseif ($field === 'job_position') {
            $items = array_filter(array_map('trim', explode(',', $value)));
            $parts = [];
            foreach ($items as $i => $item) {
                $key = "job_position_$i";
                $parts[] = "EXISTS (SELECT 1 FROM consultant_job_positions WHERE consultant_id = c.id AND job_position LIKE :$key)";
                $params[$key] = "%$item%";
            }
            $query .= " AND (" . implode(" OR ", $parts) . ")";
        } elseif ($field === 'place') {
            $query .= " AND " . buildMultiOrFilter($value, "c.place", "place", $params);
        } else {
            $query .= " AND " . buildMultiOrFilter($value, "c.$field", $field, $params);
        }
    }
}
$query .= " GROUP BY c.id";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$consultants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Stuur als Excel (CSV met BOM voor correcte encoding in Excel) ---
$filename = 'consultants_export_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM zodat Excel de accenten correct toont
fputs($output, "\xEF\xBB\xBF");

// Kolomkoppen
fputcsv($output, [
    'ID',
    'Voornaam',
    'Achternaam',
    'E-mail',
    'Geboortedatum',
    'Adres',
    'Telefoon',
    'Status',
    'Diploma\'s',
    'Talen',
    'Vaardigheden',
    'Ervaringen',
    'Functies',
    'Gekoppelde vacatures',
], ';');

// Data
foreach ($consultants as $row) {
    fputcsv($output, [
        $row['id'],
        $row['first_name'],
        $row['last_name'],
        $row['email'],
        $row['birthdate'] ?? '',
        $row['place'] ?? '',
        $row['phone_number'] ?? '',
        $row['status'] ?? '',
        $row['diplomas'],
        $row['languages'],
        $row['skills'],
        $row['experiences'],
        $row['job_positions'],
        $row['connected_vacancies'],
    ], ';');
}

fclose($output);
exit();