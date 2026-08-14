<?php
session_start();
include 'config/database/connect.php';

if (!isset($_SESSION['2fa_user_id'])) {
    header('Location: login');
    exit();
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = :id AND two_fa_code = :code AND two_fa_expiry >= NOW() LIMIT 1");
    $stmt->execute(['id' => $_SESSION['2fa_user_id'], 'code' => $code]);
    $user = $stmt->fetch();
    if ($user) {
        $pdo->prepare("UPDATE admin SET two_fa_code = NULL WHERE id = ?")->execute([$user['id']]);
        $_SESSION['type_id']  = $user['type_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email']    = $user['email'];
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['first_name'] = $user['first_name'] ?? $user['username'];
        unset($_SESSION['2fa_user_id']);
        header('Location: hrit_portal');
        exit();
    }
    $error = 'Ongeldige of verlopen code.';
}
?>
<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verificatie — TalentFlow</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen flex items-center justify-center bg-forest-800 p-4" style="background:#234a34;">
<form method="POST" class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-xl space-y-4">
  <h1 class="text-lg font-bold text-forest-800">Verificatiecode</h1>
  <p class="text-sm text-gray-500">Voer de 6-cijferige code in die per e-mail is verstuurd.</p>
  <?php if ($error): ?><div class="rounded-xl bg-rose-50 px-4 py-2 text-sm text-rose-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <input name="code" inputmode="numeric" maxlength="6" required class="w-full text-center tracking-[0.5em] text-2xl rounded-xl border border-gray-200 px-4 py-3" placeholder="000000">
  <button class="w-full rounded-xl bg-forest-700 px-4 py-3 font-semibold text-white hover:bg-forest-800">Bevestigen</button>
</form></body></html>
