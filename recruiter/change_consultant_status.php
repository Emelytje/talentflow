<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include_once __DIR__ . '/activity_logger.php';

if (!isset($_GET['consultant_id']) || empty($_GET['consultant_id'])) {
    header("Location: bekijk_consultants.php?error=No consultant selected.");
    exit();
}

$consultantId = intval($_GET['consultant_id']);

// Fetch the consultant's current status
$stmt = $pdo->prepare("SELECT id, first_name, last_name, status FROM consultant WHERE id = :id");
$stmt->execute(['id' => $consultantId]);
$consultant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$consultant) {
    header("Location: bekijk_consultants?error=Consultant not found.");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'];

    // Validate the status value
    $valid_statuses = ['Presented', 'First Interview', 'Second Interview', 'Hrit', 'Rejected'];
    if (!in_array($status, $valid_statuses)) {
        header("Location: change_consultant_status?consultant_id=$consultantId&error=Invalid status value.");
        exit();
    }

    // Update the status in the database
    $stmt = $pdo->prepare("UPDATE consultant SET status = :status WHERE id = :id");
    $stmt->execute([
        'status' => $status,
        'id' => $consultantId
    ]);

    $full_name = trim(($consultant['first_name'] ?? '') . ' ' . ($consultant['last_name'] ?? ''));
    log_activity($pdo, 'status_gewijzigd', 'consultant', $consultantId, $full_name, "Nieuwe status: $status");

    header("Location: bekijk_consultants?success=Status updated successfully.");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Consultant Status</title>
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
    <div class="container mx-auto py-8">
        <h1 class="text-2xl font-bold mb-4">Change Status for <?= htmlspecialchars($consultant['first_name'] . ' ' . $consultant['last_name']) ?></h1>
        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <label for="status" class="block text-gray-700 font-bold mb-2">Select Status:</label>
            <select name="status" id="status" class="border border-gray-300 rounded-lg p-2 w-full">
                <option value="Presented" <?= $consultant['status'] === 'Presented' ? 'selected' : '' ?>>Presented</option>
                <option value="First Interview" <?= $consultant['status'] === 'First Interview' ? 'selected' : '' ?>>First Interview</option>
                <option value="Second Interview" <?= $consultant['status'] === 'Second Interview' ? 'selected' : '' ?>>Second Interview</option>
                <option value="Hrit" <?= $consultant['status'] === 'Hrit' ? 'selected' : '' ?>>Hrit</option>
                <option value="Rejected" <?= $consultant['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <button type="submit" class="mt-4 bg-forest-500 text-white px-4 py-2 rounded-lg hover:bg-forest-600">Save</button>
            <a href="bekijk_consultants" class="mt-4 inline-block bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">Cancel</a>
        </form>
    </div>
</body>
</html>