<?php
include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header

// Ensure $pdo is defined and connected
if (!isset($pdo)) {
    die("Database connection failed.");
}

// Handle filters securely
$filters = [
    'name' => $_GET['name'] ?? '',
    'phone_number' => $_GET['phone_number'] ?? '',
    'email' => $_GET['email'] ?? '',
    'address' => $_GET['address'] ?? '',
];

$query = "
    SELECT 
        c.id, c.name, c.phone_number, c.email, c.address
    FROM customer c
    WHERE 1=1
";

$params = [];
foreach ($filters as $field => $value) {
    if (!empty(trim($value))) {
        $query .= " AND c.$field LIKE :$field";
        $params[$field] = "%$value%";
    }
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Customers</title>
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
        table th, table td {
            padding: 12px 16px; /* Increase padding for larger fields */
            font-size: 1rem; /* Increase font size for better readability */
        }
        table th {
            text-align: left;
            font-weight: bold;
        }
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
            margin: 0;
            padding: 0;
            padding-top: 70px;
        }
        .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            font-size: 2rem;
            font-weight: bold;
            color: #343a40;
            margin-bottom: 20px;
        }
        .action-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn-blue { background-color: #2563eb; color: white; }
        .btn-blue:hover { background-color: #1d4ed8; }
        .btn-red { background-color: rgb(220, 4, 4); color: white; }
        .btn-red:hover { background-color: #b71c1c; }
        .btn-yellow { background-color: #eab308; color: white; }
        .btn-yellow:hover { background-color: #ca8a04; }
        .layout {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }
        .filter-panel {
            width: 260px;
            flex-shrink: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            padding: 16px;
        }
        .filter-panel h2 {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 12px;
        }
        .filter-panel label {
            display: block;
            font-size: 0.85rem;
            font-weight: bold;
            margin-bottom: 4px;
            color: #343a40;
        }
        .filter-panel input {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 0.9rem;
            margin-bottom: 10px;
            box-sizing: border-box;
        }
        .filter-panel input:focus { border-color: rgb(220,4,4); outline: none; }
        .filter-panel button {
            width: 100%;
            padding: 8px;
            background-color: rgb(220, 4, 4);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: bold;
        }
        .filter-panel button:hover { background-color: #b71c1c; }
        .table-wrapper { flex: 1; min-width: 0; overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        table th {
            background-color: rgb(220, 4, 4);
            color: #ffffff;
            font-weight: bold;
            padding: 12px 16px;
            text-align: left;
        }
        table td {
            padding: 12px 16px;
            border-bottom: 1px solid #dee2e6;
            font-size: 0.95rem;
        }
        table tr:hover { background-color: #fce4ec; }
        .open-btn {
            background-color: rgb(220, 4, 4);
            color: white;
            padding: 6px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .open-btn:hover { background-color: #b71c1c; }
        .alert-success {
            background-color: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .alert-error {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container mx-auto py-8 pt-24">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-4xl font-bold text-gray-900">Customers</h1>
            <div class="flex space-x-4">
                <a href="add_customer.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Add Customer</a>
                <button type="button" onclick="submitDeleteForm()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Delete Selected</button>
                <button type="button" onclick="submitEditForm()" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600">Edit Selected</button>
            </div>
        </div>

        <div id="message" class="hidden text-center mb-4"></div>

        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['success']) ?>
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <div class="flex">
            <!-- Filters -->
            <div class="w-1/4 bg-white shadow-lg rounded-lg p-4">
                <h2 class="text-xl font-bold mb-4">Filters</h2>
                <form method="GET" class="space-y-4">
                    <?php foreach ($filters as $key => $value): ?>
                        <div>
                            <label for="<?= $key ?>" class="block text-gray-700 font-bold"><?= ucfirst(str_replace('_', ' ', $key)) ?></label>
                            <input type="text" id="<?= $key ?>" name="<?= $key ?>" value="<?= htmlspecialchars($value) ?>" class="w-full border border-black rounded-lg p-2">
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 w-full mt-4 mb-4">Apply Filters</button>
                </form>
            </div>

            <!-- Table -->
            <div class="w-3/4 ml-6">
                <form method="POST" action="delete_customers.php" id="deleteForm">
                    <table class="table-auto w-full bg-white shadow-lg rounded-lg">
                        <thead class="bg-gray-200">
                            <tr>
                                <th><input type="checkbox" id="select_all" onclick="toggleCheckboxes(this)"></th>
                                <th>Name</th>
                                <th>Phone Number</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $row): ?>
                            <tr class="border-t hover:bg-gray-100 cursor-pointer" ondblclick="window.location.href='view_customer_details.php?customer_id=<?= $row['id'] ?>'">                                <td><input type="checkbox" name="customer_ids[]" value="<?= $row['id'] ?>"></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['phone_number']) ?></td>
                                <td onclick="event.stopPropagation()"><a href="#" onclick="openMail('<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>'); return false;"><?= htmlspecialchars($row['email']) ?> &#9993;</a> <a href="#" onclick="openTeamsChat('<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>'); return false;" title="Open in Teams">💬</a></td>
                                <td><?= htmlspecialchars($row['address']) ?></td>
                                <td>
                                    <a href="view_customer_details.php?customer_id=<?= $row['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Open</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
            </div>
        </div>
    </div>
    <script>
        function toggleCheckboxes(source) {
            document.querySelectorAll('input[name="customer_ids[]"]').forEach(checkbox => checkbox.checked = source.checked);
        }
        function submitDeleteForm() {
            if (!document.querySelector('input[name="customer_ids[]"]:checked')) return alert('Select at least one customer.');
            document.getElementById('deleteForm').submit();
        }
        function submitEditForm() {
            const checked = document.querySelectorAll('input[name="customer_ids[]"]:checked');
            if (checked.length !== 1) return alert('Select exactly one customer.');
            window.location.href = `edit_customer.php?customer_id=${checked[0].value}`;
        }
    </script>
</body>
</html>

