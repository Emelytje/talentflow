<?php
include '../config/database/connect.php';
include 'header.php';
include 'activity_logger.php'; 
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $nm = $pdo->prepare("SELECT CONCAT(voornaam,' ',achternaam) FROM solicitanten WHERE id=?"); $nm->execute([$delete_id]); $sname = $nm->fetchColumn();
    $stmt = $pdo->prepare("DELETE FROM solicitanten WHERE id = ?");
    $stmt->execute([$delete_id]);
    log_activity($pdo, 'solicitant_verwijderd', 'solicitant', $delete_id, $sname ?: "ID $delete_id");
}

$consultant_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toevoegen_als_consultant'])) {
    $first_name = trim($_POST['sol_voornaam']);
    $last_name  = trim($_POST['sol_achternaam']);
    $email      = trim($_POST['sol_email']);

    // Normaliseer het pad: strip ../../ zodat het altijd 'uploads/bestand.pdf' wordt
    $raw_dir   = trim($_POST['sol_directory']);
    $directory = str_replace('\\', '/', $raw_dir);
    $directory = preg_replace('#^(\.\./)+#', '', $directory);

    $check = $pdo->prepare("SELECT id FROM consultant WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        $consultant_message = "warning|{$first_name} {$last_name} bestaat al als consultant (zelfde e-mailadres).";
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO consultant (first_name, last_name, email, birthdate, place, phone_number, directory)
             VALUES (:first_name, :last_name, :email, NULL, NULL, NULL, :directory)"
        );
        $insert->execute([
            'first_name' => $first_name,
            'last_name'  => $last_name,
            'email'      => $email,
            'directory'  => $directory,
        ]);
        $new_id = (int)$pdo->lastInsertId();
        log_activity($pdo, 'solicitant_toegevoegd_als_consultant', 'consultant', $new_id, "$first_name $last_name");
        $consultant_message = "success|{$first_name} {$last_name} is succesvol toegevoegd als consultant.";
    }
}

$filters = [];
$sql = "SELECT * FROM solicitanten WHERE 1=1";

if (!empty($_GET['voornaam'])) {
    $filters['voornaam'] = $_GET['voornaam'];
    $sql .= " AND voornaam LIKE :voornaam";
}
if (!empty($_GET['achternaam'])) {
    $filters['achternaam'] = $_GET['achternaam'];
    $sql .= " AND achternaam LIKE :achternaam";
}
if (!empty($_GET['functie'])) {
    $filters['functie'] = $_GET['functie'];
    $sql .= " AND functie LIKE :functie";
}

if (!empty($_GET['datum_van'])) {
    $sql .= " AND datum_sollicitatie >= :datum_van";
    $filters['datum_van'] = $_GET['datum_van'];
}
if (!empty($_GET['datum_tot'])) {
    $sql .= " AND datum_sollicitatie <= :datum_tot";
    $filters['datum_tot'] = $_GET['datum_tot'] . ' 23:59:59';
}

$sort = (isset($_GET['sort']) && $_GET['sort'] === 'asc') ? 'ASC' : 'DESC';
$sql .= " ORDER BY datum_sollicitatie $sort";

$stmt = $pdo->prepare($sql);
foreach ($filters as $key => $value) {
    if (in_array($key, ['datum_van', 'datum_tot'])) {
        $stmt->bindValue(":$key", $value);
    } else {
        $stmt->bindValue(":$key", "%$value%");
    }
}
$stmt->execute();
$solicitanten = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitanten</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }
        h1 {
            text-align: center;
            color: #fff;
            background-color: rgb(230, 4, 4);
            padding: 4%;
            font-size: 24px;
            padding-top: 150px;
        }
        .filters {
            width: 90%;
            margin: 20px auto;
            padding: 15px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .filters form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .filters input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            flex: 1;
        }
        .filters button {
            background-color: rgb(230, 4, 4);
            color: #fff;
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 4px;
        }
        .filters button:hover { background-color: #b71c1c; }
        table {
            width: 90%;
            margin: 20px auto;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: rgb(230, 4, 4);
            color: #fff;
            font-weight: bold;
        }
        tr:nth-child(even) { background-color: #f5f5f5; }
        tr:hover { background-color: #fce4ec; }
        a { color: rgb(230, 4, 4); text-decoration: none; }
        a:hover { text-decoration: underline; }
        button {
            background-color: rgb(230, 4, 4);
            color: #fff;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            border-radius: 4px;
            font-size: 14px;
        }
        button:hover { background-color: #b71c1c; }
        .cv-actions { display: flex; gap: 8px; align-items: center; }
        @media (max-width: 768px) {
            table { width: 100%; }
            th, td { font-size: 13px; padding: 10px; }
            h1 { font-size: 20px; }
        }
    </style>
</head>
<body>
    <h1>Overview Applicants</h1>

    <?php if ($consultant_message): 
        [$msg_type, $msg_text] = explode('|', $consultant_message, 2);
        $bg = $msg_type === 'success' ? '#2e7d32' : '#e65100';
    ?>
    <div id="toast" style="position:fixed;top:20px;right:20px;z-index:9999;background:<?= $bg ?>;color:#fff;padding:14px 20px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.2);font-size:15px;max-width:360px;">
        <?= htmlspecialchars($msg_text) ?>
        <span onclick="this.parentElement.remove()" style="margin-left:16px;cursor:pointer;font-weight:bold;">&#x2715;</span>
    </div>
    <script>setTimeout(()=>{const t=document.getElementById('toast');if(t)t.remove();},5000);</script>
    <?php endif; ?>

    <div class="filters">
        <form method="GET" action="">
            <input type="text" name="voornaam" placeholder="Filter op voornaam" value="<?= htmlspecialchars($_GET['voornaam'] ?? '') ?>">
            <input type="text" name="achternaam" placeholder="Filter op achternaam" value="<?= htmlspecialchars($_GET['achternaam'] ?? '') ?>">
            <input type="text" name="functie" placeholder="Filter op functie" value="<?= htmlspecialchars($_GET['functie'] ?? '') ?>">
            <input type="date" name="datum_van" placeholder="Datum van" value="<?= htmlspecialchars($_GET['datum_van'] ?? '') ?>">
            <input type="date" name="datum_tot" placeholder="Datum tot" value="<?= htmlspecialchars($_GET['datum_tot'] ?? '') ?>">
            <button type="submit">Filter</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>First name</th>
                <th>Last name</th>
                <th>Email</th>
                <th>Position</th>
                <th>CV</th>
                <th>Vacancy ID</th>
                <th>
                    <?php
                    $next_sort = (isset($_GET['sort']) && $_GET['sort'] === 'desc') ? 'asc' : 'desc';
                    $arrow = (!isset($_GET['sort']) || $_GET['sort'] === 'desc') ? '&#9660;' : '&#9650;';
                    $params = array_merge($_GET, ['sort' => $next_sort]);
                    $sort_url = '?' . http_build_query($params);
                    ?>
                    <a href="<?= $sort_url ?>" style="color:#fff; text-decoration:none; white-space:nowrap;">
                        Application Date <?= $arrow ?>
                    </a>
                </th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($solicitanten as $solicitant): ?>
                <tr>
                    <td><?= htmlspecialchars($solicitant['id']) ?></td>
                    <td><?= htmlspecialchars($solicitant['voornaam']) ?></td>
                    <td><?= htmlspecialchars($solicitant['achternaam']) ?></td>
                    <td><a href="#" onclick="openMail('<?= htmlspecialchars($solicitant['email'], ENT_QUOTES) ?>'); return false;"><?= htmlspecialchars($solicitant['email']) ?> &#9993;</a> <a href="#" onclick="openTeamsChat('<?= htmlspecialchars($solicitant['email'], ENT_QUOTES) ?>'); return false;" title="Open in Teams">💬</a></td>
                    <td><?= htmlspecialchars($solicitant['functie']) ?></td>
                    <td>
                        <div class="cv-actions">
                            <?php
                            $filename = basename(str_replace('\\', '/', $solicitant['directory']));
                            $url = 'https://hrit.be/uploads/' . rawurlencode($filename);
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            ?>
                            <a href="<?= $url ?>" download="<?= htmlspecialchars($filename) ?>">Download</a>
                            <?php if ($ext === 'pdf'): ?>
                                <a href="<?= $url ?>" target="_blank">Preview</a>
                            <?php else: ?>
                                <a href="https://docs.google.com/gview?url=<?= $url ?>&embedded=true" target="_blank">Preview</a>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($solicitant['vacancy_id']) ?></td>
                    <td><?= htmlspecialchars($solicitant['datum_sollicitatie'] ?? '') ?></td>
                    <td>
                        <form action="" method="POST" style="display:inline;">
                            <input type="hidden" name="delete_id" value="<?= $solicitant['id'] ?>">
                            <button type="submit" onclick="return confirm('Weet u zeker dat u deze sollicitant wilt verwijderen?')">Delete</button>
                        </form>
                        <form action="" method="POST" style="display:inline; margin-left:6px;">
                            <input type="hidden" name="toevoegen_als_consultant" value="1">
                            <input type="hidden" name="sol_id"         value="<?= htmlspecialchars($solicitant['id']) ?>">
                            <input type="hidden" name="sol_voornaam"   value="<?= htmlspecialchars($solicitant['voornaam']) ?>">
                            <input type="hidden" name="sol_achternaam" value="<?= htmlspecialchars($solicitant['achternaam']) ?>">
                            <input type="hidden" name="sol_email"      value="<?= htmlspecialchars($solicitant['email']) ?>">
                            <input type="hidden" name="sol_directory"  value="<?= htmlspecialchars($solicitant['directory']) ?>">
                            <button type="submit"
                                    style="background-color:#1565c0;"
                                    onclick="return confirm('<?= htmlspecialchars($solicitant['voornaam'] . ' ' . $solicitant['achternaam'], ENT_QUOTES) ?> toevoegen als consultant?')">
                                +  Consultant
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>