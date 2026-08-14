<?php
include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
if (!isset($_GET['consultant_id'], $_GET['customer_id'])) {
    header("Location: view_customers?error=Invalid request.");
    exit();
}

$consultant_id = intval($_GET['consultant_id']);
$customer_id = intval($_GET['customer_id']);

// Fetch consultant and customer details
$consultant_stmt = $pdo->prepare("SELECT first_name, last_name FROM consultant WHERE id = :id");
$consultant_stmt->execute(['id' => $consultant_id]);
$consultant = $consultant_stmt->fetch(PDO::FETCH_ASSOC);

$customer_stmt = $pdo->prepare("SELECT name FROM customer WHERE id = :id");
$customer_stmt->execute(['id' => $customer_id]);
$customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

if (!$consultant || !$customer) {
    header("Location: view_customers?error=Consultant or customer not found.");
    exit();
}

// Fetch existing status
$status_stmt = $pdo->prepare("SELECT status FROM status WHERE consultant_id = :consultant_id AND customer_id = :customer_id");
$status_stmt->execute(['consultant_id' => $consultant_id, 'customer_id' => $customer_id]);
$status = $status_stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = trim($_POST['status']);

    try {
        if ($status) {
            // Update existing status
            $update_stmt = $pdo->prepare("UPDATE status SET status = :status WHERE consultant_id = :consultant_id AND customer_id = :customer_id");
            $update_stmt->execute([
                'status' => $new_status,
                'consultant_id' => $consultant_id,
                'customer_id' => $customer_id
            ]);
        } else {
            // Insert new status
            $insert_stmt = $pdo->prepare("INSERT INTO status (consultant_id, customer_id, status) VALUES (:consultant_id, :customer_id, :status)");
            $insert_stmt->execute([
                'consultant_id' => $consultant_id,
                'customer_id' => $customer_id,
                'status' => $new_status
            ]);
        }

        header("Location: view_customer_details?customer_id=$customer_id&success=Status updated successfully.");
    } catch (Exception $e) {
        header("Location: view_customer_details?customer_id=$customer_id&error=Failed to update status.");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Status</title>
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Edit Status</h1>
        <div class="bg-white shadow-lg rounded-lg p-8">
            <p class="mb-4"><strong>Consultant:</strong> <?= htmlspecialchars($consultant['first_name'] . ' ' . $consultant['last_name']) ?></p>
            <p class="mb-4"><strong>Customer:</strong> <?= htmlspecialchars($customer['name']) ?></p>
            <form method="POST">
                <div class="mb-4">
                    <label for="status" class="block text-gray-700 font-bold">Status</label>
                    <select id="status" name="status" class="w-full border border-black rounded-lg p-2" required>
                        <option value="Detachering" <?= $status === 'Detachering' ? 'selected' : '' ?>>Detachering</option>
                        <option value="Try and Hire" <?= $status === 'Try and Hire' ? 'selected' : '' ?>>Try and Hire</option>
                        <option value="Recruitment and Selection" <?= $status === 'Recruitment and Selection' ? 'selected' : '' ?>>Recruitment and Selection</option>
                    </select>
                </div>
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Save Status</button>
            </form>
        </div>
        <div class="mt-4 text-center">
            <a href="view_customer_details?customer_id=<?= $customer_id ?>" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
</body>
</html>