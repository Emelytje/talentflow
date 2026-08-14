<?php
include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
if (!isset($_GET['customer_id'])) {
    header("Location: view_customers?error=Please select a customer to view contact persons.");
    exit();
}

$customer_id = intval($_GET['customer_id']);

// Fetch customer details
$customer_stmt = $pdo->prepare("SELECT name FROM customer WHERE id = :id");
$customer_stmt->execute(['id' => $customer_id]);
$customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header("Location: view_customers?error=Customer not found.");
    exit();
}

// Fetch contact persons for the customer
$contact_persons_stmt = $pdo->prepare("SELECT * FROM contact_persons WHERE customer_id = :customer_id");
$contact_persons_stmt->execute(['customer_id' => $customer_id]);
$contact_persons = $contact_persons_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['contact_name'], $_POST['contact_email'], $_POST['contact_phone'], $_POST['contact_function'])) {
        // Add or update a contact person
        $contact_name = trim($_POST['contact_name']);
        $contact_email = trim($_POST['contact_email']);
        $contact_phone = trim($_POST['contact_phone']);
        $contact_function = trim($_POST['contact_function']);
        $contact_id = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : null;

        if (!empty($contact_name) && !empty($contact_email) && !empty($contact_phone) && !empty($contact_function)) {
            try {
                if ($contact_id) {
                    // Update existing contact person
                    $update_stmt = $pdo->prepare("
                        UPDATE contact_persons 
                        SET name = :name, email = :email, phone_number = :phone_number, function = :function 
                        WHERE id = :id AND customer_id = :customer_id
                    ");
                    $update_stmt->execute([
                        'name' => $contact_name,
                        'email' => $contact_email,
                        'phone_number' => $contact_phone,
                        'function' => $contact_function,
                        'id' => $contact_id,
                        'customer_id' => $customer_id
                    ]);
                    $message = "Contact person updated successfully.";
                } else {
                    // Add new contact person
                    $insert_stmt = $pdo->prepare("
                        INSERT INTO contact_persons (customer_id, name, email, phone_number, function) 
                        VALUES (:customer_id, :name, :email, :phone_number, :function)
                    ");
                    $insert_stmt->execute([
                        'customer_id' => $customer_id,
                        'name' => $contact_name,
                        'email' => $contact_email,
                        'phone_number' => $contact_phone,
                        'function' => $contact_function
                    ]);
                    $message = "Contact person added successfully.";
                }
                header("Location: view_contact_persons?customer_id=$customer_id&success=$message");
            } catch (Exception $e) {
                header("Location: view_contact_persons?customer_id=$customer_id&error=Failed to save contact person.");
            }
        } else {
            header("Location: view_contact_persons?customer_id=$customer_id&error=All fields are required.");
        }
        exit();
    } elseif (isset($_POST['delete_contact_id'])) {
        // Delete a contact person
        $contact_id = intval($_POST['delete_contact_id']);
        try {
            $delete_stmt = $pdo->prepare("DELETE FROM contact_persons WHERE id = :id AND customer_id = :customer_id");
            $delete_stmt->execute([
                'id' => $contact_id,
                'customer_id' => $customer_id
            ]);
            header("Location: view_contact_persons?customer_id=$customer_id&success=Contact person deleted successfully.");
        } catch (Exception $e) {
            header("Location: view_contact_persons?customer_id=$customer_id&error=Failed to delete contact person.");
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Persons</title>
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Contact Persons for <?= htmlspecialchars($customer['name']) ?></h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['success']) ?>
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <!-- Contact Persons Table -->
        <div class="card bg-white shadow-lg rounded-lg p-8 mb-6">
            <h2 class="text-xl font-bold mb-4">Contact Persons</h2>
            <?php if (count($contact_persons) > 0): ?>
                <table class="table-auto w-full border-collapse border border-gray-300">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="border border-gray-300 px-4 py-2">Name</th>
                            <th class="border border-gray-300 px-4 py-2">Email</th>
                            <th class="border border-gray-300 px-4 py-2">Phone Number</th>
                            <th class="border border-gray-300 px-4 py-2">Function</th>
                            <th class="border border-gray-300 px-4 py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contact_persons as $contact): ?>
                        <tr>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['name']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['email']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['phone_number']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['function']) ?></td>
                            <td class="border border-gray-300 px-4 py-2">
                                <form method="POST" class="inline">
                                    <input type="hidden" name="delete_contact_id" value="<?= $contact['id'] ?>">
                                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Delete</button>
                                </form>
                                <button onclick="editContact(<?= $contact['id'] ?>, '<?= htmlspecialchars($contact['name']) ?>', '<?= htmlspecialchars($contact['email']) ?>', '<?= htmlspecialchars($contact['phone_number']) ?>', '<?= htmlspecialchars($contact['function']) ?>')" class="bg-copper-500 text-white px-4 py-2 rounded-lg hover:bg-copper-600">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No contact persons available for this customer.</p>
            <?php endif; ?>
        </div>

        <!-- Add/Edit Contact Person Form -->
        <div class="card bg-white shadow-lg rounded-lg p-8 mb-6">
            <h2 class="text-xl font-bold mb-4" id="form-title">Add Contact Person</h2>
            <form method="POST" id="contact-form">
                <input type="hidden" name="contact_id" id="contact_id">
                <div class="mb-4">
                    <label for="contact_name" class="block text-gray-700 font-bold">Name</label>
                    <input type="text" id="contact_name" name="contact_name" class="w-full border border-black rounded-lg p-2" required>
                </div>
                <div class="mb-4">
                    <label for="contact_email" class="block text-gray-700 font-bold">Email</label>
                    <input type="email" id="contact_email" name="contact_email" class="w-full border border-black rounded-lg p-2" required>
                </div>
                <div class="mb-4">
                    <label for="contact_phone" class="block text-gray-700 font-bold">Phone Number</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="w-full border border-black rounded-lg p-2" required>
                </div>
                <div class="mb-4">
                    <label for="contact_function" class="block text-gray-700 font-bold">Function</label>
                    <input type="text" id="contact_function" name="contact_function" class="w-full border border-black rounded-lg p-2" required>
                </div>
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700">Save Contact Person</button>
            </form>
        </div>

        <!-- Back Button -->
        <div class="text-center">
            <a href="view_customer_details?customer_id=<?= $customer_id ?>" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>

    <script>
        function editContact(id, name, email, phone, func) {
            document.getElementById('form-title').textContent = 'Edit Contact Person';
            document.getElementById('contact_id').value = id;
            document.getElementById('contact_name').value = name;
            document.getElementById('contact_email').value = email;
            document.getElementById('contact_phone').value = phone;
            document.getElementById('contact_function').value = func;
        }
    </script>
</body>
</html>