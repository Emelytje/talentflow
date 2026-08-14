<?php
// Mark notification as done
if (isset($_GET['mark_done_notif']) && is_numeric($_GET['mark_done_notif'])) {
    $pdo->prepare("UPDATE notifications SET is_done = 1 WHERE id = ?")
        ->execute([$_GET['mark_done_notif']]);
    $redirect = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: " . $redirect);
    exit();
}

// Fetch only unfinished notifications (max 5)
$notifications_stmt = $pdo->prepare("
    SELECT id, message, created_at, customer_id, type
    FROM notifications
    WHERE is_done = 0 OR is_done IS NULL
    ORDER BY created_at DESC
    LIMIT 5
");
$notifications_stmt->execute();
$notifications = $notifications_stmt->fetchAll(PDO::FETCH_ASSOC);
$notif_count = count($notifications);

// For old notifications without customer_id: extract customer name from message
foreach ($notifications as &$n) {
    if (empty($n['customer_id'])) {
        if (preg_match('/for customer (.+?)(?:\s+by\s+\w|\s*:)/i', $n['message'], $matches)) {
            $lookup = $pdo->prepare("SELECT id FROM customer WHERE name = :name LIMIT 1");
            $lookup->execute(['name' => trim($matches[1])]);
            $found_id = $lookup->fetchColumn();
            if ($found_id) {
                $n['customer_id'] = $found_id;
            }
        }
    }
}
unset($n);

// Current user key for localStorage (per user)
$mail_user_key = 'mailProvider_' . addslashes($_SESSION['username'] ?? $_SESSION['first_name'] ?? 'user');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

    <script>
        // Dark mode: apply BEFORE render to avoid flash
        (function() {
            if (localStorage.getItem('talentflow_dark') === '1') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <style>
        html.dark body                          { background-color: #111827 !important; color: #f9fafb !important; }
        html.dark nav                           { background-color: #1f2937 !important; border-bottom: 1px solid #374151 !important; }
        html.dark nav a, html.dark nav button   { color: #d1d5db !important; }
        html.dark nav a:hover                   { color: #b3793f !important; }
        html.dark .bg-white                     { background-color: #1f2937 !important; }
        html.dark .bg-gray-50                   { background-color: #111827 !important; }
        html.dark .bg-gray-100                  { background-color: #1f2937 !important; }
        html.dark .bg-gray-200                  { background-color: #374151 !important; }
        html.dark .shadow, html.dark .shadow-lg, html.dark .shadow-md, html.dark .shadow-xl { box-shadow: 0 4px 12px rgba(0,0,0,0.5) !important; }
        html.dark .text-gray-900                { color: #f9fafb !important; }
        html.dark .text-gray-800                { color: #f3f4f6 !important; }
        html.dark .text-gray-700                { color: #d1d5db !important; }
        html.dark .text-gray-600                { color: #9ca3af !important; }
        html.dark .text-gray-500                { color: #6b7280 !important; }
        html.dark .border-gray-200              { border-color: #374151 !important; }
        html.dark .border-gray-300              { border-color: #4b5563 !important; }
        html.dark .divide-gray-100 > *          { border-color: #374151 !important; }
        html.dark table                         { background-color: #1f2937 !important; }
        html.dark th                            { background-color: #234a34 !important; }
        html.dark td                            { border-color: #374151 !important; color: #d1d5db !important; }
        html.dark tr:hover                      { background-color: #374151 !important; }
        html.dark tr:nth-child(even)            { background-color: #1a2332 !important; }
        html.dark input, html.dark select, html.dark textarea { background-color: #374151 !important; color: #f9fafb !important; border-color: #4b5563 !important; }
        html.dark input::placeholder            { color: #9ca3af !important; }
        html.dark .notif-dropdown               { background-color: #1f2937 !important; border-color: #374151 !important; }
        html.dark .notif-item:hover             { background-color: #374151 !important; }
        html.dark .absolute.bg-white            { background-color: #1f2937 !important; border-color: #374151 !important; }
    </style>
    <style>
        .notif-dropdown { display: none; }
        .notif-wrapper:hover .notif-dropdown,
        .notif-wrapper:focus-within .notif-dropdown { display: block; }
        .notif-dropdown { min-width: 360px; }
        .notif-item { cursor: default; }
        .notif-item.clickable { cursor: pointer; }
        .notif-item.clickable:hover { background-color: #f9fafb; }
        .notif-item.clickable:hover .notif-msg { color: #dc2626; }
    </style>
</head>
<body>


<nav class="bg-white shadow-md fixed w-full top-0" style="z-index: 99999;">
    <div style="width:100%; padding: 12px 24px; display:flex; justify-content:space-between; align-items:center; box-sizing:border-box;">

        <a href="/" class="font-bold leading-tight flex items-center gap-2"><span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-copper-500 text-white text-lg">🍃</span><span class="leading-tight"><span class="block text-2xl text-forest-700">Talent<span class="text-copper-500">Flow</span></span><span class="block text-[10px] tracking-[0.2em] uppercase text-forest-600/70">CRM Portaal</span></span></a>

        <ul class="hidden md:flex items-center" style="gap:28px; flex-wrap:nowrap;">
            <li><a href="recruiter/bekijk_vacaturen"   class="text-gray-700 hover:text-forest-600 transition">View Jobs</a></li>
            <li><a href="recruiter/bekijk_consultants" class="text-gray-700 hover:text-forest-600 transition">View Consultants</a></li>
            <li><a href="recruiter/solicitanten"       class="text-gray-700 hover:text-forest-600 transition">View Applicants</a></li>
            <?php if ($_SESSION['type_id'] == 2): ?>
                <li><a href="recruiter/view_customers" class="text-gray-700 hover:text-forest-600 transition">View Customers</a></li>
                <li><a href="register"    class="text-gray-700 hover:text-forest-600 transition">Register</a></li>
            <?php endif; ?>
            <li class="relative group">
                <button class="text-gray-700 hover:text-forest-600 transition bg-transparent border-none cursor-pointer flex items-center gap-1">
                    Links <span class="text-xs">&#9662;</span>
                </button>
                <div class="absolute left-0 top-full w-48 bg-white border border-gray-200 rounded-xl shadow-xl invisible group-hover:visible" style="z-index:99999;">
                    <ul class="py-1">
                        <li>
                            <button onclick="openOutlook()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-red-600 flex items-center gap-2">
                                Outlook / Mail
                            </button>
                        </li>
                        <li>
                            <button onclick="openTeams()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-forest-600 flex items-center gap-2">
                                Microsoft Teams
                            </button>
                        </li>
                        <li>
                            <a href="recruiter/calendar_settings" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-red-600 flex items-center gap-2">
                                 Calender link
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <li><a href="recruiter/my_account" class="text-gray-700 hover:text-forest-600 transition">My Account</a></li>
            <li><a href="logout" class="text-gray-700 hover:text-red-600 transition">Logout</a></li>
        </ul>

        <div class="flex items-center space-x-4">
            <div class="relative notif-wrapper">
                <button class="bg-forest-700 text-white px-4 py-2 rounded-lg hover:bg-forest-800 flex items-center gap-2">
                    Notifications
                    <?php if ($notif_count > 0): ?>
                        <span class="bg-white text-forest-700 text-xs font-bold rounded-full px-1.5 py-0.5 leading-none">
                            <?= $notif_count ?>
                        </span>
                    <?php endif; ?>
                </button>

                <div class="notif-dropdown absolute right-0 mt-2 bg-white border border-gray-200 rounded-xl shadow-xl" style="z-index: 9999;">
                    <ul class="divide-y divide-gray-100">
                        <?php if ($notif_count > 0): ?>
                            <?php foreach ($notifications as $n): ?>
                                <?php
                                    $type        = $n['type'] ?? 'task';
                                    $isReminder  = str_starts_with($n['message'], 'REMINDER:');
                                    $customerUrl = !empty($n['customer_id'])
                                        ? 'recruiter/view_customer_details.php?customer_id=' . intval($n['customer_id'])
                                        : null;
                                    $doneUrl = '?mark_done_notif=' . intval($n['id']);

                                    if ($isReminder) {
                                        $badgeCls = 'bg-copper-100 text-copper-700';
                                        $badgeTxt = 'Reminder';
                                    } elseif ($type === 'meeting') {
                                        $badgeCls = 'bg-purple-100 text-purple-700';
                                        $badgeTxt = 'Meeting';
                                    } else {
                                        $badgeCls = 'bg-forest-100 text-forest-700';
                                        $badgeTxt = 'Task';
                                    }
                                ?>
                                <li class="notif-item <?= $customerUrl ? 'clickable' : '' ?> flex items-start justify-between gap-3 px-4 py-3"
                                    <?php if ($customerUrl): ?>
                                        onclick="window.location.href='<?= htmlspecialchars($customerUrl, ENT_QUOTES) ?>'"
                                    <?php endif; ?>>
                                    <div class="flex-1 min-w-0">
                                        <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-full mb-1 <?= $badgeCls ?>">
                                            <?= $badgeTxt ?>
                                        </span>
                                        <span class="notif-msg block text-sm text-gray-800 leading-snug">
                                            <?= htmlspecialchars($n['message']) ?>
                                        </span>
                                        <span class="block text-xs text-gray-400 mt-0.5">
                                            <?= htmlspecialchars($n['created_at']) ?>
                                        </span>
                                    </div>
                                    <a href="<?= htmlspecialchars($doneUrl, ENT_QUOTES) ?>"
                                       title="Mark as done"
                                       onclick="event.stopPropagation(); return confirm('Mark as done and remove from notifications?')"
                                       class="shrink-0 mt-1 text-green-500 hover:text-green-700 text-xl font-bold leading-none">&#10003;</a>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="px-4 py-4 text-gray-400 text-sm text-center">No new notifications.</li>
                        <?php endif; ?>
                        <li class="px-4 py-2 text-center">
                            <a href="recruiter/view_all_notifications" class="text-forest-600 hover:underline text-sm">View All</a>
                        </li>
                    </ul>
                </div>
            </div>
            <button onclick="toggleDark()" id="darkToggleBtn"
                    title="Dark/Light mode"
                    style="background:transparent; border:none; cursor:pointer; font-size:1.3rem; margin-left:20px; margin-right:8px;">
                &#127769;
            </button>
        </div>

    </div>
</nav>

<script>
    // Header nav: opent de app
    function openOutlook() {
        var fallback = setTimeout(function() {
            window.open('https://outlook.office.com/mail', '_blank');
        }, 1500);
        window.location.href = 'ms-outlook://';
        window.addEventListener('blur', function() { clearTimeout(fallback); }, { once: true });
    }

    function openTeams() {
        var fallback = setTimeout(function() {
            window.open('https://teams.microsoft.com', '_blank');
        }, 1500);
        window.location.href = 'msteams://';
        window.addEventListener('blur', function() { clearTimeout(fallback); }, { once: true });
    }

    // Overal elders: opent popup met email ingevuld
    function openMail(email) {
        window.open(
            'https://outlook.office.com/mail/deeplink/compose?to=' + email,
            'outlookCompose',
            'width=900,height=700,left=200,top=100,resizable=yes,scrollbars=yes'
        );
    }

    function openTeamsChat(email) {
        window.open(
            'https://teams.microsoft.com/l/chat/0/0?users=' + encodeURIComponent(email),
            'teamsChat',
            'width=900,height=700,left=200,top=100,resizable=yes,scrollbars=yes'
        );
    }

    function toggleDark() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('talentflow_dark', isDark ? '1' : '0');
        document.getElementById('darkToggleBtn').textContent = isDark ? '\u2600\uFE0F' : '\uD83C\uDF19';
    }
    document.addEventListener('DOMContentLoaded', function() {
        const btn = document.getElementById('darkToggleBtn');
        if (btn) btn.textContent = localStorage.getItem('talentflow_dark') === '1' ? '\u2600\uFE0F' : '\uD83C\uDF19';
    });

</script>

</body>
</html>