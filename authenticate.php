<?php
session_start();

include __DIR__ . '/config/database/connect.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header("Location: login?error=Please fill in all fields.");
    exit();
}

if (!isset($pdo)) {
    die("Database connection not established.");
}

$stmt = $pdo->prepare("SELECT * FROM admin WHERE username = :username LIMIT 1");
$stmt->execute(['username' => $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    header("Location: login?error=Invalid username or password.");
    exit();
}

// 2FA enabled → stuur code en redirect naar verify pagina
if (!empty($user['two_fa_enabled'])) {
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $update = $pdo->prepare("
        UPDATE admin
        SET two_fa_code = :code,
            two_fa_expiry = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
        WHERE id = :id
    ");

    $updated = $update->execute([
        'code' => $code,
        'id'   => $user['id']
    ]);

    if (!$updated) {
        header("Location: login?error=Could not generate verification code.");
        exit();
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $secrets = require __DIR__ . '/config/secrets.php';
        $mail->Host       = $secrets['smtp_host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $secrets['smtp_user'] ?? '';
        $mail->Password   = $secrets['smtp_pass'] ?? '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $secrets['smtp_port'] ?? 587;

        $mail->setFrom($secrets['smtp_user'] ?? 'no-reply@talentflow.local', 'TalentFlow CRM');
        $mail->addAddress($user['email']);

        $mail->Subject = 'Your login verification code';
        $mail->Body    = "Your verification code is: {$code}\n\nThis code expires in 10 minutes.";

        $mail->send();
    } catch (Exception $e) {
        header("Location: login?error=Failed to send verification email.");
        exit();
    }

    $_SESSION['2fa_user_id'] = $user['id'];
    header("Location: verify_2fa");
    exit();
}

// Geen 2FA → direct inloggen
$_SESSION['type_id']    = $user['type_id'];
$_SESSION['username']   = $user['username'];
$_SESSION['email']      = $user['email'];
$_SESSION['admin_id']   = $user['id'];
$_SESSION['first_name'] = $user['first_name'] ?? $user['username'];

header("Location: hrit_portal");
exit();