<?php
/**
 * ICS Calendar Feed — Outlook Desktop Compatible
 * URL: https://hrit.be/admin/recruiter/calendar.php?token=UW_TOKEN
 */

// Alle output buffering opruimen
while (ob_get_level()) ob_end_clean();

// Nu pas include (geen output mogelijk voor headers)
include '../config/database/connect.php';

if (!isset($pdo)) {
    http_response_code(500);
    exit("Database connection failed.");
}

$token = trim($_GET['token'] ?? '');
if (empty($token)) {
    http_response_code(403);
    exit("Geen toegang.");
}

$stmt = $pdo->prepare("SELECT id, username FROM admin WHERE calendar_token = ?");
$stmt->execute([$token]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    http_response_code(403);
    exit("Ongeldig token.");
}

$admin_id = $admin['id'];

// -------------------------------------------------------
// Hulpfuncties
// -------------------------------------------------------

function ics_escape(string $str): string {
    $str = str_replace('\\', '\\\\', $str);
    $str = str_replace(';',  '\\;',  $str);
    $str = str_replace(',',  '\\,',  $str);
    $str = str_replace(["\r\n", "\n", "\r"], '\\n', $str);
    return $str;
}

function ics_fold(string $line): string {
    $out = '';
    $len = 0;
    foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) as $char) {
        $bytes = strlen($char);
        if ($len + $bytes > 75) {
            $out .= "\r\n ";
            $len  = 1;
        }
        $out .= $char;
        $len += $bytes;
    }
    return $out;
}

function ics_line(string $prop, string $value): string {
    return ics_fold($prop . ':' . $value) . "\r\n";
}

function ics_dt_allday(string $date): string {
    return date('Ymd', strtotime($date));
}

function ics_dt(string $datetime): string {
    return date('Ymd\THis', strtotime($datetime));
}

function ics_uid(string $prefix, int $id): string {
    return $prefix . '-' . $id . '@hrit.be';
}

$out = '';

// VCALENDAR header
$out .= "BEGIN:VCALENDAR\r\n";
$out .= "VERSION:2.0\r\n";
$out .= "PRODID:-//TalentFlow Portal//BE\r\n";
$out .= "CALSCALE:GREGORIAN\r\n";
$out .= "METHOD:PUBLISH\r\n";
$out .= ics_fold("X-WR-CALNAME:TalentFlow Kalender") . "\r\n";
$out .= "X-WR-TIMEZONE:Europe/Brussels\r\n";
$out .= "REFRESH-INTERVAL;VALUE=DURATION:PT1H\r\n";
$out .= "X-PUBLISHED-TTL:PT1H\r\n";

// -------------------------------------------------------
// 1. Taken & meetings — ALLE taken zichtbaar voor deze admin
// -------------------------------------------------------
$tasks_stmt = $pdo->prepare("
    SELECT ct.id, ct.title, ct.description, ct.task, ct.due_date, ct.send_datetime,
           ct.type, ct.priority, ct.status, ct.created_at, ct.created_by_name,
           c.name AS customer_name
    FROM customer_tasks ct
    LEFT JOIN customer c ON ct.customer_id = c.id
    WHERE ct.status != 'done'
      AND (ct.due_date IS NOT NULL OR ct.send_datetime IS NOT NULL)
    ORDER BY COALESCE(ct.send_datetime, ct.due_date) ASC
");
$tasks_stmt->execute();
$tasks = $tasks_stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($tasks as $t) {
    $is_meeting = ($t['type'] === 'meeting');
    $date_raw   = $t['send_datetime'] ?? $t['due_date'];
    if (empty($date_raw)) continue;

    $summary = ($is_meeting ? 'Meeting: ' : 'Taak: ') . $t['title'];
    if (!empty($t['customer_name'])) $summary .= ' - ' . $t['customer_name'];

    $desc_parts = [];
    if (!empty($t['task']))            $desc_parts[] = $t['task'];
    if (!empty($t['description']))     $desc_parts[] = $t['description'];
    if (!empty($t['created_by_name'])) $desc_parts[] = 'Door: ' . $t['created_by_name'];
    if (!empty($t['priority']))        $desc_parts[] = 'Prioriteit: ' . $t['priority'];
    $description = implode('\\n', array_map('ics_escape', $desc_parts));

    $dtstamp = gmdate('Ymd\THis\Z');
    $created = !empty($t['created_at']) ? ics_dt($t['created_at']) . 'Z' : $dtstamp;

    $out .= "BEGIN:VEVENT\r\n";
    $out .= ics_fold("UID:" . ics_uid('task', $t['id'])) . "\r\n";
    $out .= ics_fold("SUMMARY:" . ics_escape($summary)) . "\r\n";
    if (!empty($description)) {
        $out .= ics_fold("DESCRIPTION:" . $description) . "\r\n";
    }
    $out .= "DTSTAMP:$dtstamp\r\n";
    $out .= "CREATED:$created\r\n";

    if ($is_meeting) {
        $out .= "DTSTART;TZID=Europe/Brussels:" . ics_dt($date_raw) . "\r\n";
        $out .= "DTEND;TZID=Europe/Brussels:"   . date('Ymd\THis', strtotime($date_raw) + 3600) . "\r\n";
    } else {
        // Taak: hele dag event op due_date
        $out .= "DTSTART;VALUE=DATE:" . ics_dt_allday($date_raw) . "\r\n";
        $out .= "DTEND;VALUE=DATE:"   . date('Ymd', strtotime($date_raw . ' +1 day')) . "\r\n";
    }

    $out .= "BEGIN:VALARM\r\n";
    $out .= "TRIGGER:-P1D\r\n";
    $out .= "ACTION:DISPLAY\r\n";
    $out .= ics_fold("DESCRIPTION:Herinnering: " . ics_escape($summary)) . "\r\n";
    $out .= "END:VALARM\r\n";
    $out .= "END:VEVENT\r\n";
}

// -------------------------------------------------------
// 2. Contract vervaldatums
// -------------------------------------------------------
$contracts = $pdo->query("
    SELECT cc.id, cc.end_date, cc.start_date,
           CONCAT(con.first_name, ' ', con.last_name) AS consultant_name,
           c.name AS customer_name
    FROM customer_consultant cc
    JOIN consultant con ON cc.consultant_id = con.id
    JOIN customer c ON cc.customer_id = c.id
    WHERE cc.end_date IS NOT NULL
      AND cc.end_date >= CURDATE()
    ORDER BY cc.end_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

foreach ($contracts as $cc) {
    if (empty($cc['end_date'])) continue;

    $exp     = date('d/m/Y', strtotime($cc['end_date']));
    $summary = 'Contract vervalt: ' . $cc['consultant_name'] . ' @ ' . $cc['customer_name'];
    $desc    = ics_escape("Consultant: {$cc['consultant_name']}\nKlant: {$cc['customer_name']}\nEinde: $exp");
    $dtstamp = gmdate('Ymd\THis\Z');

    $out .= "BEGIN:VEVENT\r\n";
    $out .= ics_fold("UID:" . ics_uid('contract', $cc['id'])) . "\r\n";
    $out .= ics_fold("SUMMARY:" . ics_escape($summary)) . "\r\n";
    $out .= ics_fold("DESCRIPTION:$desc") . "\r\n";
    $out .= "DTSTAMP:$dtstamp\r\n";
    $out .= "DTSTART;VALUE=DATE:" . ics_dt_allday($cc['end_date']) . "\r\n";
    $out .= "DTEND;VALUE=DATE:"   . date('Ymd', strtotime($cc['end_date'] . ' +1 day')) . "\r\n";
    $out .= "BEGIN:VALARM\r\n";
    $out .= "TRIGGER:-P7D\r\n";
    $out .= "ACTION:DISPLAY\r\n";
    $out .= ics_fold("DESCRIPTION:Contract vervalt over 1 week: " . ics_escape($cc['consultant_name'])) . "\r\n";
    $out .= "END:VALARM\r\n";
    $out .= "END:VEVENT\r\n";

    // Apart event 1 week voor als extra herinnering
    $reminder = date('Y-m-d', strtotime($cc['end_date'] . ' -7 days'));
    $out .= "BEGIN:VEVENT\r\n";
    $out .= ics_fold("UID:" . ics_uid('contract-reminder', $cc['id'])) . "\r\n";
    $out .= ics_fold("SUMMARY:Herinnering - contract vervalt volgende week: " . ics_escape($cc['consultant_name'] . ' @ ' . $cc['customer_name'])) . "\r\n";
    $out .= ics_fold("DESCRIPTION:$desc") . "\r\n";
    $out .= "DTSTAMP:$dtstamp\r\n";
    $out .= "DTSTART;VALUE=DATE:" . ics_dt_allday($reminder) . "\r\n";
    $out .= "DTEND;VALUE=DATE:"   . date('Ymd', strtotime($reminder . ' +1 day')) . "\r\n";
    $out .= "END:VEVENT\r\n";
}

$out .= "END:VCALENDAR\r\n";

// -------------------------------------------------------
// Output — headers ALTIJD als allerlaatste
// -------------------------------------------------------
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="talentflow_kalender.ics"');
header('Cache-Control: no-store, no-cache');
header('Pragma: no-cache');
header('Content-Length: ' . strlen($out));

echo $out;
exit();