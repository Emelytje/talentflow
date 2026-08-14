<?php
session_start();
include __DIR__ . "/../config/database/connect.php";
include __DIR__ . "/header.php";
require __DIR__ . "/../vendor/autoload.php";
use PHPMailer\PHPMailer\PHPMailer;

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login?error=Please login first.");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT * FROM admin WHERE id = :id");
$stmt->execute(['id' => $admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update username
    if (isset($_POST['update_username'])) {
        $new_username = trim($_POST['username']);
        if (empty($new_username)) {
            $error = 'Username cannot be empty.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admin WHERE username = :u AND id != :id");
            $check->execute(['u' => $new_username, 'id' => $admin_id]);
            if ($check->fetchColumn()) {
                $error = 'Username already taken.';
            } else {
                $pdo->prepare("UPDATE admin SET username = :u WHERE id = :id")
                    ->execute(['u' => $new_username, 'id' => $admin_id]);
                $_SESSION['username'] = $new_username;
                $success = 'Username updated successfully.';
                $admin['username'] = $new_username;
            }
        }
    }

    // Update email
    if (isset($_POST['update_email'])) {
        $new_email = trim($_POST['email']);
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admin WHERE email = :e AND id != :id");
            $check->execute(['e' => $new_email, 'id' => $admin_id]);
            if ($check->fetchColumn()) {
                $error = 'Email already in use.';
            } else {
                $pdo->prepare("UPDATE admin SET email = :e WHERE id = :id")
                    ->execute(['e' => $new_email, 'id' => $admin_id]);
                $_SESSION['email'] = $new_email;
                $success = 'Email updated successfully.';
                $admin['email'] = $new_email;
            }
        }
    }

    // Update password
    if (isset($_POST['update_password'])) {
        $current  = $_POST['current_password'];
        $new_pw   = $_POST['new_password'];
        $confirm  = $_POST['confirm_password'];

        if (!password_verify($current, $admin['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new_pw !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_pw) < 8 || !preg_match('/[A-Z]/', $new_pw) || !preg_match('/[0-9]/', $new_pw)) {
            $error = 'Password must be at least 8 characters, contain an uppercase letter and a number.';
        } else {
            $hashed = password_hash($new_pw, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE admin SET password = :p WHERE id = :id")
                ->execute(['p' => $hashed, 'id' => $admin_id]);
            $success = 'Password updated successfully.';
        }
    }

    // Toggle 2FA
    if (isset($_POST['toggle_2fa'])) {
        $new_val = $admin['two_fa_enabled'] ? 0 : 1;
        $pdo->prepare("UPDATE admin SET two_fa_enabled = :v WHERE id = :id")
            ->execute(['v' => $new_val, 'id' => $admin_id]);
        $admin['two_fa_enabled'] = $new_val;
        $success = '2FA ' . ($new_val ? 'enabled' : 'disabled') . ' successfully.';
    }

    // Refresh admin data
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = :id");
    $stmt->execute(['id' => $admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account</title>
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
<div class="container mx-auto py-8 pt-24 max-w-2xl">
    <h1 class="text-4xl font-bold text-center mb-6 text-red-600">My Account</h1>

    <?php if ($success): ?>
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Username -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-4">
        <h2 class="text-xl font-bold mb-4">Username</h2>
        <form method="POST">
            <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>"
                   class="w-full border border-gray-300 rounded-lg p-2 mb-3" required>
            <button type="submit" name="update_username"
                    class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700">Save Username</button>
        </form>
    </div>

    <!-- Email -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-4">
        <h2 class="text-xl font-bold mb-4">Email Address</h2>
        <form method="POST">
            <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>"
                   class="w-full border border-gray-300 rounded-lg p-2 mb-3" required>
            <button type="submit" name="update_email"
                    class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700">Save Email</button>
        </form>
    </div>

    <!-- Password -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-4">
        <h2 class="text-xl font-bold mb-4">Change Password</h2>
        <form method="POST">
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Current Password</label>
                <input type="password" name="current_password" class="w-full border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">New Password</label>
                <input type="password" name="new_password" class="w-full border border-gray-300 rounded-lg p-2" required>
                <p class="text-xs text-gray-400 mt-1">Min. 8 characters, 1 uppercase, 1 number.</p>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Confirm New Password</label>
                <input type="password" name="confirm_password" class="w-full border border-gray-300 rounded-lg p-2" required>
            </div>
            <button type="submit" name="update_password"
                    class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700">Save Password</button>
        </form>
    </div>

    <!-- 2FA -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-4">
        <h2 class="text-xl font-bold mb-2">Two Factor Authentication (2FA)</h2>
        <p class="text-sm text-gray-500 mb-4">
            When enabled, you will receive a 6 digit code by email every time you log in.
        </p>
        <div class="flex items-center gap-4">
            <span class="text-sm font-semibold <?= $admin['two_fa_enabled'] ? 'text-green-600' : 'text-gray-400' ?>">
                <?= $admin['two_fa_enabled'] ? 'Enabled' : 'Disabled' ?>
            </span>
            <form method="POST">
                <button type="submit" name="toggle_2fa"
                        class="<?= $admin['two_fa_enabled'] ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' ?> text-white px-4 py-2 rounded-lg transition">
                    <?= $admin['two_fa_enabled'] ? 'Disable 2FA' : 'Enable 2FA' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="text-center">
        <a href="hrit_portal" class="text-gray-500 hover:text-red-600 text-sm">Back</a>
    </div>
</div>
</body>
</html>