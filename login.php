<?php
session_start();
if (isset($_SESSION['type_id'])) {
    header('Location: hrit_portal');
    exit();
}
$error = isset($_GET['error']) ? trim($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inloggen — TalentFlow</title>
    <link rel="shortcut icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 32 32%22><rect width=%2232%22 height=%2232%22 rx=%227%22 fill=%22%23234a34%22/><text x=%2216%22 y=%2222%22 font-size=%2218%22 text-anchor=%22middle%22>🍃</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- TalentFlow forest remap -->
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
            <div class="leading-tight">
                <div class="text-3xl font-extrabold">Talent<span class="text-copper-300">Flow</span></div>
                <div class="text-[11px] tracking-[0.25em] uppercase text-cream-100/70">CRM Portaal</div>
            </div>
        </div>

        <div class="rounded-2xl bg-white shadow-xl p-8">
            <h1 class="text-xl font-bold text-forest-800 mb-1">Welkom terug 👋</h1>
            <p class="text-sm text-gray-500 mb-6">Log in om verder te gaan.</p>

            <?php if ($error !== ''): ?>
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="authenticate" method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-forest-600 mb-1">Gebruikersnaam</label>
                    <input name="username" type="text" required autofocus
                           class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20"
                           placeholder="jouw gebruikersnaam">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-forest-600 mb-1">Wachtwoord</label>
                    <input name="password" type="password" required
                           class="w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20"
                           placeholder="••••••••">
                </div>
                <button type="submit"
                        class="w-full rounded-xl bg-forest-700 px-4 py-3 font-semibold text-white transition hover:bg-forest-800">
                    Inloggen
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500">
                Nog geen account? <a href="register" class="font-semibold text-copper-600 hover:underline">Registreer hier</a>
            </p>
        </div>

        <p class="mt-6 text-center text-xs text-cream-100/60">
            Slim Recruitment. Sterke Connecties. — MyEm IT Dreams
        </p>
    </div>
</body>
</html>
