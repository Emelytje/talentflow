<?php
include '../config/database/connect.php';
include 'header.php';
include_once __DIR__ . '/activity_logger.php';
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
if (!isset($_GET['consultant_id'])) {
    header("Location: bekijk_consultants?error=Please select a consultant to add to a customer.");
    exit();
}

$consultant_id = intval($_GET['consultant_id']);

// Fetch all customers
$stmt = $pdo->query("SELECT id, name FROM customer");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id']);

    try {
        $query = "INSERT INTO customer_consultant (customer_id, consultant_id) VALUES (:customer_id, :consultant_id)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'customer_id' => $customer_id,
            'consultant_id' => $consultant_id
        ]);

        // Log
        $cname = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) FROM consultant WHERE id=?");
        $cname->execute([$consultant_id]);
        $cname_val = $cname->fetchColumn();
        $kname = $pdo->prepare("SELECT name FROM customer WHERE id=?");
        $kname->execute([$customer_id]);
        $kname_val = $kname->fetchColumn();
        log_activity($pdo, 'consultant_aan_klant', 'consultant', $consultant_id, $cname_val, "Klant: $kname_val");

        header("Location: bekijk_consultants?success=Consultant added to customer successfully.");
    } catch (Exception $e) {
        header("Location: bekijk_consultants?error=Failed to add consultant to customer.");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Consultant to Customer</title>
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
    <div class="container mx-auto py-8 pt-24">
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Add Consultant to Customer</h1>
        <form method="POST" class="bg-white shadow-lg rounded-lg p-8">
            <div class="mb-4">
                <label for="customer_id" class="block text-gray-700 font-bold">Select Customer</label>
                <select id="customer_id" name="customer_id" class="w-full border border-black rounded-lg p-2" required>
                    <option value="">-- Select a Customer --</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Add Consultant</button>
        </form>
        <div class="mt-4 text-center">
            <a href="bekijk_consultants" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
</body>
</html>