<?php
session_start();
include 'config/database/connect.php';

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $type_id  = (int)($_POST['type_id'] ?? 2);

    if ($username === '' || $email === '' || $password === '') {
        $error = 'Vul alle velden in.';
    } elseif ($password !== $confirm) {
        $error = 'Wachtwoorden komen niet overeen.';
    } elseif (strlen($password) < 6) {
        $error = 'Wachtwoord moet minstens 6 tekens bevatten.';
    } else {
        $check = $pdo->prepare("SELECT id FROM admin WHERE username = :u LIMIT 1");
        $check->execute(['u' => $username]);
        if ($check->fetch()) {
            $error = 'Deze gebruikersnaam bestaat al.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO admin (username, email, password, type_id) VALUES (:u, :e, :p, :t)");
            $ok = $stmt->execute([
                'u' => $username,
                'e' => $email,
                'p' => password_hash($password, PASSWORD_DEFAULT),
                't' => $type_id,
            ]);
            if ($ok) {
                $success = 'Account aangemaakt! Je kan nu inloggen.';
            } else {
                $error = 'Er ging iets mis. Probeer opnieuw.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registreren — TalentFlow</title>
    <link rel="shortcut icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 32 32%22><rect width=%2232%22 height=%2232%22 rx=%227%22 fill=%22%23234a34%22/><text x=%2216%22 y=%2222%22 font-size=%2218%22 text-anchor=%22middle%22>🍃</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config={theme:{extend:{colors:{
    forest:{50:'#eef3ef',100:'#d6e2da',200:'#adc5b5',300:'#7fa389',400:'#568063',500:'#3a6647',600:'#2c5238',700:'#234a34',800:'#1c3a29',900:'#16301f',950:'#0f2116'},
    copper:{50:'#f8f1ea',100:'#ead8c4',200:'#d7b592',300:'#c49463',400:'#b3793f',500:'#8b5e3c',600:'#754d31',700:'#5f3e28',800:'#4a3020',900:'#3a261a'},
    cream:{50:'#faf7f0',100:'#f5f1e8',200:'#ece5d5',300:'#ddd2ba'}}}}};
    </script>
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background:linear-gradient(135deg,#1c3a29,#234a34 60%,#3a261a);">
    <div class="w-full max-w-md">
        <div class="mb-6 flex items-center justify-center gap-3 text-white">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-copper-500 text-2xl">🍃</span>
            <div class="text-3xl font-extrabold">Talent<span class="text-copper-300">Flow</span></div>
        </div>
        <div class="rounded-2xl bg-white shadow-xl p-8">
            <h1 class="text-xl font-bold text-forest-800 mb-4">Nieuw account</h1>
            <?php if ($error): ?><div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="mb-4 rounded-xl bg-forest-50 border border-forest-200 px-4 py-3 text-sm text-forest-700"><?= htmlspecialchars($success) ?> <a href="login" class="font-semibold underline">Inloggen</a></div><?php endif; ?>
            <form method="POST" class="space-y-4">
                <input name="username" required placeholder="Gebruikersnaam" class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20">
                <input name="email" type="email" required placeholder="E-mailadres" class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20">
                <select name="type_id" class="w-full rounded-xl border border-gray-200 px-4 py-3 bg-white">
                    <option value="1">Administrator</option>
                    <option value="2" selected>Recruiter</option>
                </select>
                <input name="password" type="password" required placeholder="Wachtwoord" class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20">
                <input name="confirm" type="password" required placeholder="Bevestig wachtwoord" class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20">
                <button class="w-full rounded-xl bg-forest-700 px-4 py-3 font-semibold text-white hover:bg-forest-800">Account aanmaken</button>
            </form>
            <p class="mt-6 text-center text-sm text-gray-500">Al een account? <a href="login" class="font-semibold text-copper-600 hover:underline">Inloggen</a></p>
        </div>
    </div>
</body>
</html>
