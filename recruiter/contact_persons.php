<?php
include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header

// Fetch all contact persons
$contact_persons_stmt = $pdo->prepare("
    SELECT cp.id, cp.name, cp.email, cp.phone_number, c.name AS customer_name, cp.customer_id 
    FROM contact_persons cp
    INNER JOIN customer c ON cp.customer_id = c.id
    ORDER BY c.name, cp.name
");
$contact_persons_stmt->execute();
$contact_persons = $contact_persons_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['contact_id'], $_POST['contact_name'], $_POST['contact_email'], $_POST['contact_phone'])) {
        // Edit contact person
        $contact_id = intval($_POST['contact_id']);
        $contact_name = trim($_POST['contact_name']);
        $contact_email = trim($_POST['contact_email']);
        $contact_phone = trim($_POST['contact_phone']);

        if (!empty($contact_name) && !empty($contact_email) && !empty($contact_phone)) {
            try {
                $update_stmt = $pdo->prepare("
                    UPDATE contact_persons 
                    SET name = :name, email = :email, phone_number = :phone_number 
                    WHERE id = :id
                ");
                $update_stmt->execute([
                    'name' => $contact_name,
                    'email' => $contact_email,
                    'phone_number' => $contact_phone,
                    'id' => $contact_id
                ]);
                header("Location: contact_persons?success=Contact person updated successfully.");
            } catch (Exception $e) {
                header("Location: contact_persons?error=Failed to update contact person.");
            }
        } else {
            header("Location: contact_persons?error=All fields are required.");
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">All Contact Persons</h1>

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
                            <th class="border border-gray-300 px-4 py-2">Customer</th>
                            <th class="border border-gray-300 px-4 py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contact_persons as $contact): ?>
                        <tr>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['name']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['email']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['phone_number']) ?></td>
                            <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($contact['customer_name']) ?></td>
                            <td class="border border-gray-300 px-4 py-2">
                                <button onclick="editContact(<?= $contact['id'] ?>, '<?= htmlspecialchars($contact['name']) ?>', '<?= htmlspecialchars($contact['email']) ?>', '<?= htmlspecialchars($contact['phone_number']) ?>')" class="bg-copper-500 text-white px-4 py-2 rounded-lg hover:bg-copper-600">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No contact persons available.</p>
            <?php endif; ?>
        </div>

        <!-- Edit Contact Person Form -->
        <div class="card bg-white shadow-lg rounded-lg p-8 mb-6 hidden" id="edit-contact-form">
            <h2 class="text-xl font-bold mb-4">Edit Contact Person</h2>
            <form method="POST">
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
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700">Save Changes</button>
                <button type="button" onclick="closeEditForm()" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700">Cancel</button>
            </form>
        </div>

        <!-- Back Button -->
        <div class="text-center">
            <a href="view_customers" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>

    <script>
        function editContact(id, name, email, phone) {
            document.getElementById('edit-contact-form').classList.remove('hidden');
            document.getElementById('contact_id').value = id;
            document.getElementById('contact_name').value = name;
            document.getElementById('contact_email').value = email;
            document.getElementById('contact_phone').value = phone;
        }

        function closeEditForm() {
            document.getElementById('edit-contact-form').classList.add('hidden');
        }
    </script>
</body>
</html>