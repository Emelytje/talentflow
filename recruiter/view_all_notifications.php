<?php
session_start();
if (!isset($_SESSION['type_id'])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include 'header.php'; // Include the recruiter header

// Fetch all notifications
$all_notifications_stmt = $pdo->prepare("SELECT message, created_at FROM notifications ORDER BY created_at DESC");
$all_notifications_stmt->execute();
$all_notifications = $all_notifications_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notifications</title>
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
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">All Notifications</h1>
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php if (count($all_notifications) > 0): ?>
                <ul class="divide-y divide-gray-200">
                    <?php foreach ($all_notifications as $notification): ?>
                        <li class="py-4">
                            <p class="text-gray-700"><?= htmlspecialchars($notification['message']) ?></p>
                            <span class="block text-gray-500 text-sm"><?= htmlspecialchars($notification['created_at']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-500">No notifications available.</p>
            <?php endif; ?>
        </div>
        <div class="mt-4 text-center">
            <a href="javascript:history.back()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
</body>
</html>
