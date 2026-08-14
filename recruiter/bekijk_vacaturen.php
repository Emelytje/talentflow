<?php
include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
// Ensure $pdo is defined and connected
if (!isset($pdo)) {
    die("Database connection failed.");
}

// Default filter and sorting values
$search = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'post_date';
$order = $_GET['order'] ?? 'DESC';
$position_id = $_GET['position_id'] ?? '';
$city = $_GET['city'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$customer_id = $_GET['customer_id'] ?? '';
$id = $_GET['id'] ?? '';

// Allowed sorting columns (restrict to position_name and post_date)
$allowed_sort_columns = ['post_date', 'position_name'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'post_date';
}

// Validate the order parameter
$order = strtoupper($order); // Convert to uppercase for consistency
if (!in_array($order, ['ASC', 'DESC'])) {
    $order = 'DESC'; // Default to DESC if invalid
}

// Fetch positions for the dropdown
$positions_query = "SELECT id, title FROM position";
$positions_result = $pdo->query($positions_query);

// Fetch customers for the dropdown filter
$customers_query = "SELECT id, name FROM customer";
$customers_result = $pdo->query($customers_query);

// Build the query dynamically based on filters
$query = "
    SELECT 
        v.id, v.name AS title, v.description, v.city AS location, v.post_date, v.directory, 
        p.title AS position_name, 
        GROUP_CONCAT(CONCAT(c.first_name, ' ', c.last_name) SEPARATOR ', ') AS assigned_consultants,
        cust.name AS customer_name
    FROM vacancy v
    LEFT JOIN position p ON v.position = p.id
    LEFT JOIN consultant_vacancy cv ON v.id = cv.vacancy_id
    LEFT JOIN consultant c ON cv.consultant_id = c.id
    LEFT JOIN customer cust ON v.customer_id = cust.id
    WHERE (v.name LIKE :search OR p.title LIKE :search OR v.city LIKE :search)
";
$params = ['search' => '%' . $search . '%'];

if ($position_id) {
    $query .= " AND v.position = :position_id";
    $params['position_id'] = $position_id;
}

if ($city) {
    $query .= " AND v.city LIKE :city";
    $params['city'] = '%' . $city . '%';
}

if ($start_date) {
    $query .= " AND v.post_date >= :start_date";
    $params['start_date'] = $start_date;
}

if ($end_date) {
    $query .= " AND v.post_date <= :end_date";
    $params['end_date'] = $end_date;
}

if ($customer_id) {
    $query .= " AND v.customer_id = :customer_id";
    $params['customer_id'] = $customer_id;
}

if (!empty($id)) {
    $query .= " AND v.id = :id";
    $params['id'] = $id;
}

$query .= " GROUP BY v.id ORDER BY $sort_by $order";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debugging: Check if the query executed successfully
if (!$stmt) {
    die("Query preparation failed: " . implode(", ", $pdo->errorInfo()));
}

// Debugging: Check if vacancies data is fetched
if (empty($result)) {
    echo "<div class='text-center text-red-500 font-bold'>No vacancies found. Please adjust your filters.</div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bekijk Vacaturen</title>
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

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script> <!-- Add Font Awesome -->
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
            margin: 0;
            padding: 0;
            padding-top: 8%;
        }
        h1 {
            font-size: 2.5rem;
            font-weight: bold;
            color:rgb(255, 0, 0);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        table th, table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        table th {
            background-color:rgb(255, 0, 0);
            color: #ffffff;
            font-weight: bold;
        }
        table tr:hover {
            background-color: #f1f3f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            font-size: 1rem;
            font-weight: bold;
            text-align: center;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }
        .btn-blue {
            background-color:rgb(255, 0, 0);
            color: #ffffff;
        }
        .btn-blue:hover {
            background-color:rgb(179, 0, 0);
        }
        .btn-red {
            background-color: #dc3545;
            color: #ffffff;
        }
        .btn-red:hover {
            background-color: #a71d2a;
        }
        .btn-yellow {
            background-color: #ffc107;
            color: #343a40;
        }
        .btn-yellow:hover {
            background-color: #e0a800;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 1rem;
        }
        .form-control:focus {
            border-color:rgb(255, 0, 0);
            outline: none;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container mx-auto py-8 pt-24">
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Vacatures</h1>

        <!-- Action Buttons -->
        <div class="flex justify-start space-x-4 mb-6">
            <a href="voeg_vacaturen" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Vacature toevoegen</a>
        </div>

        <div class="flex gap-6">
            <!-- Filters Section -->
            <aside class="w-1/4 bg-white shadow-lg rounded-lg p-4 border border-gray-300">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Filter</h2>
                <form method="GET" class="space-y-3">
                    <input type="text" name="search" placeholder="Zoek op naam, positie of locatie" value="<?php echo htmlspecialchars($search); ?>" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                    <select name="position_id" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                        <option value="">Selecteer een positie</option>
                        <?php while ($position = $positions_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $position['id']; ?>" <?php echo $position_id == $position['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($position['title']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <select name="customer_id" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                        <option value="">Selecteer een klant</option>
                        <?php while ($customer = $customers_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $customer['id']; ?>" <?php echo $customer_id == $customer['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($customer['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="text" name="city" placeholder="Zoek op stad" value="<?php echo htmlspecialchars($city); ?>" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                    <input type="text" name="id" placeholder="Zoek op ID" value="<?php echo htmlspecialchars($_GET['id'] ?? ''); ?>" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                    <select name="sort_by" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                        <option value="post_date" <?php echo $sort_by === 'post_date' ? 'selected' : ''; ?>>Datum</option>
                        <option value="position_name" <?php echo $sort_by === 'position_name' ? 'selected' : ''; ?>>Positie</option>
                    </select>
                    <select name="order" class="border border-gray-300 rounded-md px-3 py-2 w-full text-sm">
                        <option value="ASC" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Oplopend</option>
                        <option value="DESC" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Aflopend</option>
                    </select>
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 w-full text-sm">Filter toepassen</button>
                </form>
            </aside>

            <!-- Vacancies Section -->
            <main class="w-3/4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6">
                    <?php if (!empty($result)): ?>
                        <?php foreach ($result as $row): ?>
                        <div class="bg-white shadow-lg rounded-lg p-6 hover:shadow-xl transition">
                            <div class="flex justify-end gap-2 mb-4">
                                <a href="vacature_details?id=<?php echo $row['id']; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Bekijk</a>
                                <form method="POST" action="delete_vacature">
                                    <input type="hidden" name="vacature_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Delete</button>
                                </form>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-800 mb-2">ID: <?php echo htmlspecialchars($row['id']); ?> - <?php echo htmlspecialchars($row['title']); ?></h2>
                            <p class="text-gray-500"><strong>Positie:</strong> <?php echo htmlspecialchars($row['position_name']); ?></p>
                            <p class="text-gray-500"><strong>Locatie:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                            <p class="text-gray-500"><strong>Geplaatst op:</strong> <?php echo date('j/n/Y', strtotime($row['post_date'])); ?></p>
                            <p class="text-gray-500"><strong>Klant:</strong> <?php echo htmlspecialchars($row['customer_name']); ?></p>
                            <p class="text-gray-500"><strong>Consultants:</strong> 
                                <?php echo htmlspecialchars($row['assigned_consultants'] ?: 'Geen consultants toegewezen'); ?>
                            </p>
                            <?php
                            $file_path = $row['directory'];
                            $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                            if ($file_extension === 'txt') {
                                // Geplakte tekst – geen downloadlink tonen, beschrijving staat al in de kaart
                                echo '<p class="text-gray-400 text-sm italic">Ingevoerd als tekst</p>';
                            } elseif (file_exists($file_path)) {
                                if (in_array($file_extension, ['pdf', 'doc', 'docx'])) {
                                    echo '<p class="text-gray-700 text-sm">Download: <a href="' . htmlspecialchars($file_path) . '" target="_blank" class="text-blue-600 hover:underline">Bekijk document</a></p>';
                                } else {
                                    echo '<p class="text-gray-400 text-sm italic">Geen bestand beschikbaar</p>';
                                }
                            } else {
                                echo '<p class="text-gray-400 text-sm italic">Geen bestand beschikbaar</p>';
                            }
                            ?>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-gray-500">Geen vacatures gevonden.</p>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>