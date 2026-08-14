<?php
session_start();
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include 'header.php';
include_once __DIR__ . '/activity_logger.php';

if (!isset($_GET['customer_id'])) {
    header("Location: view_customers?error=Please select a customer to edit.");
    exit();
}

$customer_id = intval($_GET['customer_id']);

// Fetch customer details
$stmt = $pdo->prepare("SELECT * FROM customer WHERE id = :id");
$stmt->execute(['id' => $customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header("Location: view_customers?error=Customer not found.");
    exit();
}

// Fetch additional phone numbers
$phone_numbers_stmt = $pdo->prepare("SELECT id, name, phone_number FROM customer_phone_numbers WHERE customer_id = :customer_id");
$phone_numbers_stmt->execute(['customer_id' => $customer_id]);
$additional_phone_numbers = $phone_numbers_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $phone_number = trim($_POST['phone_number']);
    $additional_phone_numbers = $_POST['additional_phone_numbers'] ?? [];

    try {
        $pdo->beginTransaction();

        // Update customer details
        $query = "UPDATE customer SET name = :name, address = :address, phone_number = :phone_number WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'name' => $name,
            'address' => $address,
            'phone_number' => $phone_number,
            'id' => $customer_id
        ]);

        // Delete existing additional phone numbers
        $pdo->prepare("DELETE FROM customer_phone_numbers WHERE customer_id = :customer_id")->execute(['customer_id' => $customer_id]);

        // Insert updated additional phone numbers
        $phone_query = "INSERT INTO customer_phone_numbers (customer_id, name, phone_number) VALUES (:customer_id, :name, :phone_number)";
        $phone_stmt = $pdo->prepare($phone_query);
        foreach ($additional_phone_numbers as $phone) {
            $phone_name = trim($phone['name'] ?? '');
            $phone_number = trim($phone['phone_number'] ?? '');
            if (!empty($phone_name) && !empty($phone_number)) {
                $phone_stmt->execute([
                    'customer_id' => $customer_id,
                    'name' => $phone_name,
                    'phone_number' => $phone_number
                ]);
            }
        }

        $pdo->commit();
        log_activity($pdo, 'klant_bewerkt', 'customer', $customer_id, $name);
        header("Location: view_customers?success=Customer updated successfully.");
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log($e->getMessage()); // Log exceptions
        header("Location: view_customers?error=Failed to update customer.");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Edit Customer</h1>
        <form method="POST" class="bg-white shadow-lg rounded-lg p-8">
            <div class="mb-4">
                <label for="name" class="block text-gray-700 font-bold">Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($customer['name']) ?>" maxlength="100" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="address" class="block text-gray-700 font-bold">Address</label>
                <textarea id="address" name="address" class="w-full border border-black rounded-lg p-2" required><?= htmlspecialchars($customer['address']) ?></textarea>
            </div>
            <div class="mb-4">
                <label for="phone_number" class="block text-gray-700 font-bold">Phone Number</label>
                <input type="text" id="phone_number" name="phone_number" value="<?= htmlspecialchars($customer['phone_number']) ?>" maxlength="15" class="w-full border border-black rounded-lg p-2" required>
            </div>

            <!-- Additional Phone Numbers -->
            <div class="mb-4">
                <label for="additional_phone_numbers" class="block text-gray-700 font-bold">Additional Phone Numbers</label>
                <div id="additional-phone-numbers-container">
                    <?php foreach ($additional_phone_numbers as $phone): ?>
                        <div class="mb-2 flex space-x-2">
                            <input type="text" name="additional_phone_numbers[][name]" value="<?= htmlspecialchars($phone['name']) ?>" placeholder="Name" class="w-1/2 border border-black rounded-lg p-2">
                            <input type="text" name="additional_phone_numbers[][phone_number]" value="<?= htmlspecialchars($phone['phone_number']) ?>" placeholder="Phone Number" class="w-1/2 border border-black rounded-lg p-2">
                            <button type="button" onclick="removeField(this)" class="bg-red-600 text-white px-2 py-1 rounded-lg hover:bg-red-700">Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="addPhoneNumberField()" class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700 mt-2">Add Phone Number</button>
            </div>

            <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Save Changes</button>
        </form>
        <div class="mt-4 text-center">
            <a href="view_customers" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
    <script>
        function addPhoneNumberField() {
            const container = document.getElementById('additional-phone-numbers-container');
            const div = document.createElement('div');
            div.className = 'mb-2 flex space-x-2';
            div.innerHTML = `
                <input type="text" name="additional_phone_numbers[][name]" placeholder="Name" class="w-1/2 border border-black rounded-lg p-2">
                <input type="text" name="additional_phone_numbers[][phone_number]" placeholder="Phone Number" class="w-1/2 border border-black rounded-lg p-2">
                <button type="button" onclick="removeField(this)" class="bg-red-600 text-white px-2 py-1 rounded-lg hover:bg-red-700">Remove</button>
            `;
            container.appendChild(div);
        }

        function removeField(button) {
            button.parentElement.remove();
        }
    </script>
</body>
</html>