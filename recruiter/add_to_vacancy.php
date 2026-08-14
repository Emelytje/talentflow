<?php
include '../config/database/connect.php';
include 'header.php';
include_once __DIR__ . '/activity_logger.php';
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
if (!isset($_GET['consultant_id']) || empty($_GET['consultant_id'])) {
    header("Location: bekijk_consultants?error=Please select a consultant to add to a vacancy.");
    exit();
}

$consultant_id = intval($_GET['consultant_id']);
$customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : null;

// Fetch all customers
try {
    $customers_stmt = $pdo->query("SELECT id, name FROM customer");
    $customers = $customers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching customers: " . htmlspecialchars($e->getMessage()));
}

// Fetch vacancies for the selected customer
$vacancies = [];
if ($customer_id) {
    try {
        $vacancies_stmt = $pdo->prepare("SELECT id, name FROM vacancy WHERE customer_id = :customer_id");
        $vacancies_stmt->execute(['customer_id' => $customer_id]);
        $vacancies = $vacancies_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Error fetching vacancies: " . htmlspecialchars($e->getMessage()));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consultant_id = intval($_POST['consultant_id']);
    $vacancy_id = intval($_POST['vacancy_id']);

    try {
        // Check if the consultant is already assigned to a vacancy
        $check_query = "SELECT vacancy_id FROM consultant_vacancy WHERE consultant_id = :consultant_id";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute(['consultant_id' => $consultant_id]);
        $existing_vacancy = $check_stmt->fetchColumn();

        if ($existing_vacancy) {
            header("Location: bekijk_consultants?error=Consultant is already assigned to a vacancy.");
            exit();
        }

        // Assign the consultant to the new vacancy
        $query = "INSERT INTO consultant_vacancy (consultant_id, vacancy_id) VALUES (:consultant_id, :vacancy_id)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'consultant_id' => $consultant_id,
            'vacancy_id' => $vacancy_id
        ]);

        // Log
        $cname = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) FROM consultant WHERE id=?");
        $cname->execute([$consultant_id]);
        $cname_val = $cname->fetchColumn();
        $vname = $pdo->prepare("SELECT name FROM vacancy WHERE id=?");
        $vname->execute([$vacancy_id]);
        $vname_val = $vname->fetchColumn();
        log_activity($pdo, 'consultant_aan_vacature', 'consultant', $consultant_id, $cname_val, "Vacature: $vname_val");

        header("Location: bekijk_consultants?success=Consultant added to vacancy successfully.");
    } catch (PDOException $e) {
        header("Location: bekijk_consultants?error=Failed to add consultant to vacancy: " . $e->getMessage());
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Consultant to Vacancy</title>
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Add Consultant to Vacancy</h1>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <!-- Step 1: Select Customer -->
        <?php if (!$customer_id): ?>
            <form method="GET" class="bg-white shadow-lg rounded-lg p-8">
                <input type="hidden" name="consultant_id" value="<?= $consultant_id ?>">
                <div class="mb-4">
                    <label for="customer_id" class="block text-gray-700 font-bold">Select Customer</label>
                    <select id="customer_id" name="customer_id" class="w-full border border-black rounded-lg p-2" required>
                        <option value="">-- Select a Customer --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Next</button>
            </form>
        <?php endif; ?>

        <!-- Step 2: Select Vacancy -->
        <?php if ($customer_id && empty($vacancies)): ?>
            <div class="bg-white shadow-lg rounded-lg p-8">
                <p class="text-red-600">No vacancies available for the selected customer.</p>
                <div class="mt-4 text-center">
                    <a href="add_to_vacancy?consultant_id=<?= $consultant_id ?>" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
                </div>
            </div>
        <?php elseif ($customer_id): ?>
            <form method="POST" class="bg-white shadow-lg rounded-lg p-8">
                <input type="hidden" name="consultant_id" value="<?= $consultant_id ?>">
                <div class="mb-4">
                    <label for="vacancy_id" class="block text-gray-700 font-bold">Select Vacancy</label>
                    <select id="vacancy_id" name="vacancy_id" class="w-full border border-black rounded-lg p-2" required>
                        <option value="">-- Select a Vacancy --</option>
                        <?php foreach ($vacancies as $vacancy): ?>
                            <option value="<?= $vacancy['id'] ?>"><?= htmlspecialchars($vacancy['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Add Consultant</button>
            </form>
            <div class="mt-4 text-center">
                <a href="add_to_vacancy?consultant_id=<?= $consultant_id ?>" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>