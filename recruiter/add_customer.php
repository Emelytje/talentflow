<?php
session_start();
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header

if (!isset($pdo)) {
    die("Database connection not established.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $phone_number = trim($_POST['phone_number']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $additional_phone_number = trim($_POST['additional_phone_number']);

    try {
        $pdo->beginTransaction();

        // Insert customer
        $query = "INSERT INTO customer (name, phone_number, email, address) VALUES (:name, :phone_number, :email, :address)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'name' => $name,
            'phone_number' => $phone_number,
            'email' => $email,
            'address' => $address
        ]);
        $customer_id = $pdo->lastInsertId();

        // Insert additional phone number if provided
        if (!empty($additional_phone_number)) {
            $phone_query = "INSERT INTO customer_phone_numbers (customer_id, phone_number) VALUES (:customer_id, :phone_number)";
            $phone_stmt = $pdo->prepare($phone_query);
            $phone_stmt->execute([
                'customer_id' => $customer_id,
                'phone_number' => $additional_phone_number
            ]);
        }

        $pdo->commit();
        include_once __DIR__ . '/activity_logger.php';
        log_activity($pdo, 'klant_toegevoegd', 'customer', (int)$customer_id, $name);
        header("Location: view_customers?success=Customer added successfully.");
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        header("Location: view_customers?error=Failed to add customer.");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer</title>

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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Add Customer</h1>
        <form method="POST" class="bg-white shadow-lg rounded-lg p-8">
            <div class="mb-4">
                <label for="name" class="block text-gray-700 font-bold">Name</label>
                <input type="text" id="name" name="name" placeholder="Enter name" maxlength="100" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="phone_number" class="block text-gray-700 font-bold">Phone Number</label>
                <input type="text" id="phone_number" name="phone_number" placeholder="Enter phone number" maxlength="15" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-bold">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter email" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="address" class="block text-gray-700 font-bold">Address</label>
                <textarea id="address" name="address" placeholder="Enter address" class="w-full border border-black rounded-lg p-2" required></textarea>
            </div>

            <!-- Additional Phone Number -->
            <div class="mb-4">
                <label for="additional_phone_number" class="block text-gray-700 font-bold">Additional Phone Number</label>
                <input type="text" id="additional_phone_number" name="additional_phone_number" placeholder="Enter additional phone number" maxlength="15" class="w-full border border-black rounded-lg p-2">
            </div>

            <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Add Customer</button>
        </form>
        <div class="mt-4 text-center">
            <a href="view_customers" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
</body>
</html>