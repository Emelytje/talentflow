<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include_once __DIR__ . '/activity_logger.php';
// Sta datums in het verleden toe
$pdo->exec("SET SESSION sql_mode = ''");

if (!isset($_GET['customer_id'])) {
    header("Location: view_customers?error=Please select a customer to view details.");
    exit();
}

$customer_id = intval($_GET['customer_id']);

// Allowed to delete positions
$allowed_delete_emails = ['el.houssine.ouamari@telenet.be', 'hayat.e@hrit.be'];
$can_delete_position = isset($_SESSION['email']) && in_array($_SESSION['email'], $allowed_delete_emails);

// Delete position (GET)
if (isset($_GET['delete_position'])) {
    if (!$can_delete_position) {
        header("Location: view_customer_details?customer_id=$customer_id&error=Unauthorized.");
        exit();
    }
    $pdo->prepare("DELETE FROM position WHERE id = ?")->execute([$_GET['delete_position']]);
    header("Location: view_customer_details?customer_id=$customer_id&success=Position deleted.");
    exit();
}

// Add position (POST)
if (isset($_POST['new_position'])) {
    $new_pos = trim($_POST['new_position']);
    if (isset($_POST['ajax'])) {
        // AJAX: stuur altijd JSON terug, ook bij fouten
        ob_clean();
        header('Content-Type: application/json');
        if (empty($new_pos)) {
            echo json_encode(['error' => 'Empty position name']);
            exit();
        }
        try {
            $pdo->prepare("INSERT INTO position (title) VALUES (?)")->execute([$new_pos]);
            $new_id = $pdo->lastInsertId();
            echo json_encode(['id' => $new_id, 'title' => $new_pos]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    if (!empty($new_pos)) {
        $pdo->prepare("INSERT INTO position (title) VALUES (?)")->execute([$new_pos]);
    }
    header("Location: view_customer_details?customer_id=$customer_id&success=Position added.");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM customer WHERE id = :id");
$stmt->execute(['id' => $customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header("Location: view_customers?error=Customer not found.");
    exit();
}

// Auto-create contract expiry notifications (1 week before end_date)
$next_week = date('Y-m-d', strtotime('+7 days'));
$contract_reminder_stmt = $pdo->prepare("
    SELECT cc.end_date,
           CONCAT(con.first_name, ' ', con.last_name) AS consultant_name,
           c.id AS cust_id, c.name AS cust_name
    FROM customer_consultant cc
    JOIN consultant con ON cc.consultant_id = con.id
    JOIN customer c ON cc.customer_id = c.id
    WHERE cc.end_date = :next_week
      AND NOT EXISTS (
          SELECT 1 FROM notifications
          WHERE customer_id = c.id
            AND message LIKE 'CONTRACT EXPIRY:%'
            AND DATE(created_at) = CURDATE()
      )
");
$contract_reminder_stmt->execute(['next_week' => $next_week]);
$contract_reminders = $contract_reminder_stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($contract_reminders as $cr) {
    $exp = date('d/m/Y', strtotime($cr['end_date']));
    $pdo->prepare("
        INSERT INTO notifications (message, customer_id, customer_task_id, type, created_at)
        VALUES (:msg, :cid, NULL, 'task', NOW())
    ")->execute([
        'msg' => "CONTRACT EXPIRY: Contract van {$cr['consultant_name']} bij {$cr['cust_name']} vervalt over 1 week ({$exp})!",
        'cid' => $cr['cust_id'],
    ]);
}

// Auto-create reminder notifications for tasks due tomorrow
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$reminder_stmt = $pdo->prepare("
    SELECT ct.id, ct.title, c.id AS cust_id, c.name AS cust_name
    FROM customer_tasks ct
    JOIN customer c ON ct.customer_id = c.id
    WHERE ct.due_date = :tomorrow
      AND ct.status != 'done'
      AND NOT EXISTS (
          SELECT 1 FROM notifications
          WHERE customer_task_id = ct.id
            AND message LIKE 'REMINDER:%'
            AND DATE(created_at) = CURDATE()
      )
");
$reminder_stmt->execute(['tomorrow' => $tomorrow]);
$reminders = $reminder_stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($reminders as $rem) {
    $pdo->prepare("
        INSERT INTO notifications (message, customer_id, customer_task_id, type, created_at)
        VALUES (:msg, :cid, :tid, 'task', NOW())
    ")->execute([
        'msg' => "REMINDER: Task \"{$rem['title']}\" for {$rem['cust_name']} is due tomorrow!",
        'cid' => $rem['cust_id'],
        'tid' => $rem['id'],
    ]);
}

// Fetch positions for dropdown
$positions_stmt = $pdo->query("SELECT id, title FROM position ORDER BY title");
$positions = $positions_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch consultants linked to this customer
$consultants_stmt = $pdo->prepare("
    SELECT 
        c.id, c.first_name, c.last_name, c.email, c.phone_number, c.place,
        cc.start_date, cc.end_date, cc.daily_rate_client, cc.employment_type, cc.daily_rate_freelancer, cc.position_id,
        p.title AS position_title,
        COALESCE(GROUP_CONCAT(DISTINCT v.name SEPARATOR ', '), 'Not Assigned') AS connected_vacancies
    FROM consultant c
    LEFT JOIN customer_consultant cc ON c.id = cc.consultant_id AND cc.customer_id = :customer_id
    LEFT JOIN position p ON cc.position_id = p.id
    LEFT JOIN consultant_vacancy cv ON c.id = cv.consultant_id
    LEFT JOIN vacancy v ON cv.vacancy_id = v.id
    LEFT JOIN customer cust ON v.customer_id = cust.id
    WHERE cc.customer_id = :customer_id OR cust.id = :customer_id
    GROUP BY c.id
");
$consultants_stmt->execute(['customer_id' => $customer_id]);
$consultants = $consultants_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch available consultants (not yet linked)
$all_consultants_stmt = $pdo->prepare("
    SELECT c.id, c.first_name, c.last_name, c.email
    FROM consultant c
    WHERE c.id NOT IN (
        SELECT consultant_id FROM customer_consultant WHERE customer_id = :customer_id
    )
    ORDER BY c.first_name, c.last_name
");
$all_consultants_stmt->execute(['customer_id' => $customer_id]);
$available_consultants = $all_consultants_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch tasks
$tasks_stmt = $pdo->prepare("
    SELECT ct.id, ct.title, ct.description, ct.task, ct.due_date, ct.created_at,
           ct.status, ct.priority, ct.created_by_name, ct.type
    FROM customer_tasks ct
    WHERE ct.customer_id = :customer_id
    ORDER BY
        CASE ct.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END,
        ct.created_at DESC
");
$tasks_stmt->execute(['customer_id' => $customer_id]);
$tasks = $tasks_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch additional phone numbers
$phone_numbers_stmt = $pdo->prepare("SELECT name, phone_number FROM customer_phone_numbers WHERE customer_id = :customer_id");
$phone_numbers_stmt->execute(['customer_id' => $customer_id]);
$additional_phone_numbers = $phone_numbers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customer contracts (multiple)
$cust_contracts_stmt = $pdo->prepare("SELECT id, file_name, file_path, uploaded_at FROM customer_contracts WHERE customer_id = :customer_id ORDER BY uploaded_at DESC");
$cust_contracts_stmt->execute(['customer_id' => $customer_id]);
$customer_contracts = $cust_contracts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch consultant contracts per consultant
function getConsultantContracts($pdo, $consultant_id, $customer_id) {
    $s = $pdo->prepare("SELECT id, file_name, file_path, uploaded_at FROM consultant_contracts WHERE consultant_id = :cid AND customer_id = :kid ORDER BY uploaded_at DESC");
    $s->execute(['cid' => $consultant_id, 'kid' => $customer_id]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Add consultant to customer
    if (isset($_POST['add_consultant_id'])) {
        $new_consultant_id = intval($_POST['add_consultant_id']);
        $end_date          = !empty($_POST['add_end_date']) ? $_POST['add_end_date'] : null;
        $emp_type          = in_array($_POST['add_emp_type'] ?? '', ['payroll','freelancer']) ? $_POST['add_emp_type'] : 'payroll';
        $rate_client       = !empty($_POST['add_rate_client']) ? floatval($_POST['add_rate_client']) : null;
        $rate_freelancer   = ($emp_type === 'freelancer' && !empty($_POST['add_rate_freelancer'])) ? floatval($_POST['add_rate_freelancer']) : null;
        $position_id       = !empty($_POST['add_position_id']) ? intval($_POST['add_position_id']) : null;
        try {
            $check = $pdo->prepare("SELECT COUNT(*) FROM customer_consultant WHERE consultant_id = :cid AND customer_id = :kid");
            $check->execute(['cid' => $new_consultant_id, 'kid' => $customer_id]);
            if ($check->fetchColumn() == 0) {
                $pdo->prepare("INSERT INTO customer_consultant (customer_id, consultant_id, end_date, employment_type, daily_rate_client, daily_rate_freelancer, position_id) VALUES (:kid, :cid, :ed, :et, :rc, :rf, :pid)")
                    ->execute(['kid' => $customer_id, 'cid' => $new_consultant_id, 'ed' => $end_date, 'et' => $emp_type, 'rc' => $rate_client, 'rf' => $rate_freelancer, 'pid' => $position_id]);
                $cname = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) FROM consultant WHERE id=?");
                $cname->execute([$new_consultant_id]);
                log_activity($pdo, 'consultant_aan_klant', 'consultant', $new_consultant_id, $cname->fetchColumn(), "Klant: {$customer['name']}");
            }
            header("Location: view_customer_details?customer_id=$customer_id&success=Consultant added successfully.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to add consultant.");
        }
        exit();
    }

    // Update consultant profile (end_date, rates, type, position)
    if (isset($_POST['update_consultant_profile'])) {
        $cons_id        = intval($_POST['update_consultant_profile']);
        $start_date     = !empty($_POST['cons_start_date']) ? $_POST['cons_start_date'] : null;
        $end_date       = !empty($_POST['cons_end_date']) ? $_POST['cons_end_date'] : null;
        $rate_client    = !empty($_POST['cons_rate_client']) ? floatval($_POST['cons_rate_client']) : null;
        $emp_type       = in_array($_POST['cons_emp_type'] ?? '', ['payroll','freelancer']) ? $_POST['cons_emp_type'] : 'payroll';
        $rate_freelance = ($emp_type === 'freelancer' && !empty($_POST['cons_rate_freelancer'])) ? floatval($_POST['cons_rate_freelancer']) : null;
        $position_id    = !empty($_POST['cons_position_id']) ? intval($_POST['cons_position_id']) : null;
        try {
            $pdo->prepare("UPDATE customer_consultant SET start_date=:sd, end_date=:ed, daily_rate_client=:rc, employment_type=:et, daily_rate_freelancer=:rf, position_id=:pid WHERE consultant_id=:cid AND customer_id=:kid")
                ->execute(['sd'=>$start_date,'ed'=>$end_date,'rc'=>$rate_client,'et'=>$emp_type,'rf'=>$rate_freelance,'pid'=>$position_id,'cid'=>$cons_id,'kid'=>$customer_id]);
            header("Location: view_customer_details?customer_id=$customer_id&success=Consultant profile updated.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=" . urlencode($e->getMessage()));
        }
        exit();
    }

    // Add task
    if (isset($_POST['task_title'])) {
        $title       = trim($_POST['task_title']);
        $description = trim($_POST['task_description'] ?? '');
        $task_text   = trim($_POST['task'] ?? '');
        $due_date    = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $priority    = $_POST['priority'] ?? 'medium';
        $type        = in_array($_POST['type'] ?? '', ['task', 'meeting']) ? $_POST['type'] : 'task';
        $created_by  = $_SESSION['first_name'] ?? ($_SESSION['username'] ?? 'Unknown');

        if (!empty($title)) {
            try {
                $pdo->beginTransaction();
                $insert_task_stmt = $pdo->prepare("
                    INSERT INTO customer_tasks
                        (customer_id, title, description, task, due_date, priority, type, status, created_by_name, created_at)
                    VALUES
                        (:customer_id, :title, :description, :task, :due_date, :priority, :type, 'not_started', :created_by, NOW())
                ");
                $insert_task_stmt->execute([
                    'customer_id' => $customer_id,
                    'title'       => $title,
                    'description' => $description,
                    'task'        => $task_text,
                    'due_date'    => $due_date,
                    'priority'    => $priority,
                    'type'        => $type,
                    'created_by'  => $created_by,
                ]);
                $new_task_id = $pdo->lastInsertId();

                $customer_name_stmt = $pdo->prepare("SELECT name FROM customer WHERE id = :customer_id");
                $customer_name_stmt->execute(['customer_id' => $customer_id]);
                $customer_name = $customer_name_stmt->fetchColumn();

                $typeLabel = $type === 'meeting' ? 'meeting' : 'task';
                $pdo->prepare("
                    INSERT INTO notifications (message, customer_id, customer_task_id, type, created_at)
                    VALUES (:message, :cid, :tid, :type, NOW())
                ")->execute([
                    'message' => "New {$typeLabel} \"{$title}\" added for customer {$customer_name} by {$created_by}.",
                    'cid'     => $customer_id,
                    'tid'     => $new_task_id,
                    'type'    => $type,
                ]);

                $pdo->commit();
                $action = $type === 'meeting' ? 'meeting_aangemaakt' : 'taak_aangemaakt';
                log_activity($pdo, $action, $type, (int)$new_task_id, $title, "Klant: $customer_name");
                header("Location: view_customer_details?customer_id=$customer_id&success=Task added successfully.");
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
                header("Location: view_customer_details?customer_id=$customer_id&error=Failed to add task.");
            }
        } else {
            header("Location: view_customer_details?customer_id=$customer_id&error=Task title cannot be empty.");
        }
        exit();
    }

    // Update task status
    if (isset($_POST['update_task_status'])) {
        $task_id    = intval($_POST['update_task_status']);
        $new_status = $_POST['new_status'] ?? 'not_started';
        try {
            $pdo->prepare("UPDATE customer_tasks SET status = :status WHERE id = :id AND customer_id = :cid")
                ->execute(['status' => $new_status, 'id' => $task_id, 'cid' => $customer_id]);
            if ($new_status === 'done') {
                $tname = $pdo->prepare("SELECT title FROM customer_tasks WHERE id=?");
                $tname->execute([$task_id]);
                log_activity($pdo, 'taak_afgevinkt', 'task', $task_id, $tname->fetchColumn(), "Klant: {$customer['name']}");
            }
            header("Location: view_customer_details?customer_id=$customer_id&success=Status updated.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to update status.");
        }
        exit();
    }

    // Delete task
    if (isset($_POST['delete_task_id'])) {
        $task_id = intval($_POST['delete_task_id']);
        try {
            $tname = $pdo->prepare("SELECT title FROM customer_tasks WHERE id=?");
            $tname->execute([$task_id]);
            $task_title_log = $tname->fetchColumn();
            $pdo->prepare("DELETE FROM notifications WHERE customer_task_id = :id")
                ->execute(['id' => $task_id]);
            $pdo->prepare("DELETE FROM customer_tasks WHERE id = :id AND customer_id = :customer_id")
                ->execute(['id' => $task_id, 'customer_id' => $customer_id]);
            log_activity($pdo, 'taak_verwijderd', 'task', $task_id, $task_title_log, "Klant: {$customer['name']}");
            header("Location: view_customer_details?customer_id=$customer_id&success=Task deleted successfully.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to delete task.");
        }
        exit();
    }

    // Edit task
    if (isset($_POST['edit_task_id'])) {
        $task_id     = intval($_POST['edit_task_id']);
        $title       = trim($_POST['edit_title'] ?? '');
        $description = trim($_POST['edit_description'] ?? '');
        $task_text   = trim($_POST['edit_task'] ?? '');
        $due_date    = trim($_POST['edit_due_date'] ?? '');
        $priority    = in_array($_POST['edit_priority'] ?? '', ['low','medium','high']) ? $_POST['edit_priority'] : 'medium';
        $type        = in_array($_POST['edit_type'] ?? '', ['task','meeting']) ? $_POST['edit_type'] : 'task';
        if (!empty($title)) {
            try {
                $pdo->prepare("UPDATE customer_tasks SET title=:title, description=:description, task=:task, due_date=:due_date, priority=:priority, type=:type WHERE id=:id AND customer_id=:cid")
                    ->execute(['title'=>$title,'description'=>$description,'task'=>$task_text,'due_date'=>$due_date ?: null,'priority'=>$priority,'type'=>$type,'id'=>$task_id,'cid'=>$customer_id]);
                header("Location: view_customer_details?customer_id=$customer_id&success=Task updated successfully.");
            } catch (Exception $e) {
                header("Location: view_customer_details?customer_id=$customer_id&error=Failed to update task.");
            }
            exit();
        }
    }

    // Upload consultant contract (multiple) — auto-convert to PDF
    if (isset($_POST['upload_contract_consultant_id']) && isset($_FILES['contract'])) {
        $consultant_id = intval($_POST['upload_contract_consultant_id']);
        $contract_file = $_FILES['contract'];
        if ($contract_file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/contracts/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $original_name = basename($contract_file['name']);
            $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $safe_name = preg_replace("/[^a-zA-Z0-9.\-\_]/", "", $original_name);
            $file_name = uniqid() . '_' . $safe_name;
            $file_path = $upload_dir . $file_name;
            if (move_uploaded_file($contract_file['tmp_name'], $file_path)) {
                // Convert doc/docx to PDF using LibreOffice
                if (in_array($ext, ['doc', 'docx'])) {
                    $cmd = "libreoffice --headless --convert-to pdf --outdir " . escapeshellarg($upload_dir) . " " . escapeshellarg($file_path) . " 2>/dev/null";
                    shell_exec($cmd);
                    $pdf_name = pathinfo($file_name, PATHINFO_FILENAME) . '.pdf';
                    $pdf_path = $upload_dir . $pdf_name;
                    if (file_exists($pdf_path)) {
                        unlink($file_path); // remove original
                        $file_name = $pdf_name;
                        $file_path = $pdf_path;
                        $original_name = pathinfo($original_name, PATHINFO_FILENAME) . '.pdf';
                    }
                }
                $relative_path = 'uploads/contracts/' . $file_name;
                try {
                    $pdo->prepare("INSERT INTO consultant_contracts (consultant_id, customer_id, file_path, file_name, uploaded_at) VALUES (:cid, :kid, :fp, :fn, NOW())")
                        ->execute(['cid'=>$consultant_id,'kid'=>$customer_id,'fp'=>$relative_path,'fn'=>$original_name]);
                    header("Location: view_customer_details?customer_id=$customer_id&success=Contract uploaded successfully.");
                } catch (Exception $e) {
                    if (file_exists($file_path)) unlink($file_path);
                    header("Location: view_customer_details?customer_id=$customer_id&error=Failed to save contract to database.");
                }
            } else {
                header("Location: view_customer_details?customer_id=$customer_id&error=Failed to upload contract file.");
            }
        } else {
            header("Location: view_customer_details?customer_id=$customer_id&error=No file selected or upload error.");
        }
        exit();
    }

    // Remove consultant contract
    if (isset($_POST['remove_consultant_contract_id'])) {
        $contract_id = intval($_POST['remove_consultant_contract_id']);
        try {
            $fetch = $pdo->prepare("SELECT file_path FROM consultant_contracts WHERE id = :id");
            $fetch->execute(['id' => $contract_id]);
            $path = $fetch->fetchColumn();
            if ($path && file_exists(__DIR__ . '/../' . $path)) unlink(__DIR__ . '/../' . $path);
            $pdo->prepare("DELETE FROM consultant_contracts WHERE id = :id")->execute(['id' => $contract_id]);
            header("Location: view_customer_details?customer_id=$customer_id&success=Contract removed.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to remove contract.");
        }
        exit();
    }

    // Upload customer contract (multiple) — auto-convert to PDF
    if (isset($_POST['upload_customer_contract']) && isset($_FILES['customer_contract'])) {
        $file = $_FILES['customer_contract'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/customer_contracts/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $original_name = basename($file['name']);
            $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $safe_name = preg_replace("/[^a-zA-Z0-9.\-\_]/", "", $original_name);
            $file_name = uniqid() . '_' . $safe_name;
            $file_path = $upload_dir . $file_name;
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                // Convert doc/docx to PDF using LibreOffice
                if (in_array($ext, ['doc', 'docx'])) {
                    $cmd = "libreoffice --headless --convert-to pdf --outdir " . escapeshellarg($upload_dir) . " " . escapeshellarg($file_path) . " 2>/dev/null";
                    shell_exec($cmd);
                    $pdf_name = pathinfo($file_name, PATHINFO_FILENAME) . '.pdf';
                    $pdf_path = $upload_dir . $pdf_name;
                    if (file_exists($pdf_path)) {
                        unlink($file_path);
                        $file_name = $pdf_name;
                        $file_path = $pdf_path;
                        $original_name = pathinfo($original_name, PATHINFO_FILENAME) . '.pdf';
                    }
                }
                $relative = 'uploads/customer_contracts/' . $file_name;
                try {
                    $pdo->prepare("INSERT INTO customer_contracts (customer_id, file_path, file_name, uploaded_at) VALUES (:kid, :fp, :fn, NOW())")
                        ->execute(['kid'=>$customer_id,'fp'=>$relative,'fn'=>$original_name]);
                    header("Location: view_customer_details?customer_id=$customer_id&success=Contract uploaded.");
                } catch (Exception $e) {
                    header("Location: view_customer_details?customer_id=$customer_id&error=Failed to save contract.");
                }
            } else {
                header("Location: view_customer_details?customer_id=$customer_id&error=Upload failed.");
            }
        } else {
            header("Location: view_customer_details?customer_id=$customer_id&error=No file selected.");
        }
        exit();
    }

    // Remove customer contract
    if (isset($_POST['remove_customer_contract_id'])) {
        $contract_id = intval($_POST['remove_customer_contract_id']);
        try {
            $fetch = $pdo->prepare("SELECT file_path FROM customer_contracts WHERE id = :id AND customer_id = :kid");
            $fetch->execute(['id' => $contract_id, 'kid' => $customer_id]);
            $path = $fetch->fetchColumn();
            if ($path && file_exists(__DIR__ . '/../' . $path)) unlink(__DIR__ . '/../' . $path);
            $pdo->prepare("DELETE FROM customer_contracts WHERE id = :id")->execute(['id' => $contract_id]);
            header("Location: view_customer_details?customer_id=$customer_id&success=Contract removed.");
        } catch (Exception $e) {
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to remove contract.");
        }
        exit();
    }

    // Remove consultant
    if (isset($_POST['remove_consultant_id'])) {
        $consultant_id = intval($_POST['remove_consultant_id']);
        try {
            $pdo->beginTransaction();
            $cname_r = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) FROM consultant WHERE id=?");
            $cname_r->execute([$consultant_id]);
            $cname_r_val = $cname_r->fetchColumn();
            $pdo->prepare("DELETE FROM consultant_vacancy WHERE consultant_id = :consultant_id")->execute(['consultant_id' => $consultant_id]);
            $pdo->prepare("DELETE FROM customer_consultant WHERE consultant_id = :consultant_id AND customer_id = :customer_id")->execute(['consultant_id' => $consultant_id, 'customer_id' => $customer_id]);
            $pdo->commit();
            log_activity($pdo, 'consultant_van_klant_verwijderd', 'consultant', $consultant_id, $cname_r_val, "Klant: {$customer['name']}");
            header("Location: view_customer_details?customer_id=$customer_id&success=Consultant removed successfully.");
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: view_customer_details?customer_id=$customer_id&error=Failed to remove consultant: " . $e->getMessage());
        }
        exit();
    }

    exit();
}

// Helpers
function statusBadge(string $status): string {
    $map = [
        'not_started' => ['bg-gray-200 text-gray-700',    'Not Started'],
        'in_progress' => ['bg-copper-100 text-copper-800', 'In Progress'],
        'done'        => ['bg-green-100 text-green-800',   'Done'],
    ];
    [$cls, $label] = $map[$status] ?? ['bg-gray-200 text-gray-700', ucfirst($status)];
    return "<span class=\"px-2 py-0.5 rounded text-xs font-semibold $cls\">$label</span>";
}

function priorityBadge(string $priority): string {
    $map = [
        'low'    => ['bg-forest-100 text-forest-700',    'Low'],
        'medium' => ['bg-orange-100 text-orange-700','Medium'],
        'high'   => ['bg-red-100 text-red-700',      'High'],
    ];
    [$cls, $label] = $map[$priority] ?? ['bg-gray-100 text-gray-600', ucfirst($priority)];
    return "<span class=\"px-2 py-0.5 rounded text-xs font-semibold $cls\">$label</span>";
}

function typeBadge(string $type): string {
    $map = [
        'task'    => ['bg-forest-100 text-forest-700',   'Task'],
        'meeting' => ['bg-purple-100 text-purple-700','Meeting'],
    ];
    [$cls, $label] = $map[$type] ?? ['bg-gray-100 text-gray-600', ucfirst($type)];
    return "<span class=\"px-2 py-0.5 rounded text-xs font-semibold $cls\">$label</span>";
}

function formatMoney($val): string {
    if ($val === null || $val === '') return '<span class="text-gray-400">—</span>';
    return '€' . number_format(floatval($val), 2, ',', '.');
}

include 'header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details</title>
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

    <style>
        body { font-family: 'Arial', sans-serif; background-color: #f8f9fa; color: #343a40; }
        h1 { font-size: 2.5rem; font-weight: bold; color: #343a40; }
        .card { background-color: #ffffff; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); padding: 24px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        table th, table td { padding: 14px 16px; text-align: left; border-bottom: 1px solid #dee2e6; font-size: 0.875rem; }
        table th { background-color: #234a34; color: #ffffff; font-weight: bold; }
        table tr:hover td { background-color: #f1f3f5; }
        .popup { display: none; position: fixed; top: 8%; left: 50%; transform: translate(-50%, 0); background-color: white; box-shadow: 0 8px 30px rgba(0,0,0,0.18); border-radius: 8px; padding: 24px; z-index: 1000; min-width: 520px; max-width: 680px; width: 94%; max-height: 88vh; overflow-y: auto; }
        .popup-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 999; }
        .task-row { transition: background .15s; }
        .task-row:hover { background-color: #fafafa; }
        /* Customer info */
        .customer-hero { background: #ffffff; color: #1a1a1a; border-radius: 8px; padding: 24px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .customer-hero h2 { font-size: 1.9rem; font-weight: 800; color: #1a1a1a; margin-bottom: 12px; }
        .customer-hero p { font-size: 1.05rem; margin-bottom: 6px; }
        .customer-hero strong { color: #374151; }
        /* File pill */
        .file-pill { display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; padding: 4px 10px; font-size: 0.82rem; color: #334155; margin: 2px; }
        .file-pill a { color: #2563eb; text-decoration: none; font-weight: 500; }
        .file-pill a:hover { text-decoration: underline; }
        .file-pill .remove-btn { color: #dc2626; cursor: pointer; background: none; border: none; font-size: 0.9rem; line-height: 1; padding: 0 0 0 4px; }
        /* Two-col grid in popup */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        @media (max-width: 540px) { .form-grid { grid-template-columns: 1fr; } .popup { min-width: unset; } }
        /* Section divider inside popup */
        .popup-section { border-top: 1px solid #e5e7eb; margin-top: 16px; padding-top: 14px; }
        .popup-section-title { font-weight: 700; font-size: 0.9rem; color: #374151; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.04em; }
        /* Freelancer rate hidden by default */
        .freelancer-only { display: none; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
<div class="container mx-auto py-8 pt-24 px-4">

    <?php if (isset($_GET['success'])): ?>
        <p class="text-green-600 text-center mb-4 font-semibold"><?= htmlspecialchars($_GET['success']) ?></p>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <p class="text-red-600 text-center mb-4 font-semibold"><?= htmlspecialchars($_GET['error']) ?></p>
    <?php endif; ?>

    <h1 class="text-4xl font-bold text-center mb-6">Customer Details</h1>

    <!-- ===== CUSTOMER INFO ===== -->
    <div class="customer-hero">
        <h2><?= htmlspecialchars($customer['name']) ?></h2>
        <p><strong>Phone Number:</strong> <?= htmlspecialchars($customer['phone_number']) ?></p>
        <p><strong>Email:</strong>
            <a href="#" onclick="openMail('<?= htmlspecialchars($customer['email'], ENT_QUOTES) ?>'); return false;" class="text-forest-600 hover:underline"><?= htmlspecialchars($customer['email']) ?> &#9993;</a>
            <a href="#" onclick="openTeamsChat('<?= htmlspecialchars($customer['email'], ENT_QUOTES) ?>'); return false;" title="Open in Teams" class="ml-1">&#128172;</a>
        </p>
        <p><strong>Address:</strong> <?= htmlspecialchars($customer['address']) ?></p>
        <?php foreach ($additional_phone_numbers as $ph): ?>
            <p><strong><?= htmlspecialchars($ph['name']) ?>:</strong> <?= htmlspecialchars($ph['phone_number']) ?></p>
        <?php endforeach; ?>

        <div class="mt-4 border-t pt-4">
            <strong>Contract:</strong>
            <div class="mt-2 mb-2">
                <?php if (count($customer_contracts) > 0): ?>
                    <?php foreach ($customer_contracts as $cc): ?>
                        <div class="file-pill">
                            <a href="#" onclick="window.open('preview_contract.php?type=customer&id=<?= $cc['id'] ?>', '_blank', 'width=1000,height=700'); return false;"><?= htmlspecialchars($cc['file_name']) ?></a>
                            <form method="POST" class="inline" onsubmit="return confirm('Remove contract?')">
                                <input type="hidden" name="remove_customer_contract_id" value="<?= $cc['id'] ?>">
                                <button class="remove-btn" type="submit">x</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="text-gray-400 text-sm">No contract uploaded</span>
                <?php endif; ?>
            </div>
            <form method="POST" enctype="multipart/form-data" id="cust-contract-form">
                <input type="hidden" name="upload_customer_contract" value="1">
                <label class="cursor-pointer inline-block bg-forest-600 text-white text-sm px-3 py-1 rounded-lg hover:bg-forest-700">
                    + Add Contract
                    <input type="file" name="customer_contract" accept=".pdf,.doc,.docx" class="hidden" onchange="this.closest('form').submit()">
                </label>
            </form>
        </div>
    </div>

    <!-- ===== ADD TASK BUTTON ===== -->
    <div class="text-left mb-4">
        <button onclick="openTaskPopup()" class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700">+ Add Task</button>
    </div>

    <!-- ===== ADD TASK POPUP ===== -->
    <div id="task-popup-overlay" class="popup-overlay" onclick="closeTaskPopup()"></div>
    <div id="task-popup" class="popup">
        <h2 class="text-xl font-bold mb-4">Add New Task</h2>
        <form method="POST">
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Title <span class="text-red-500">*</span></label>
                <input type="text" name="task_title" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Task title" required>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Description</label>
                <textarea name="task_description" rows="3" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Optional description"></textarea>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Notes / Extra</label>
                <textarea name="task" rows="2" class="w-full border border-gray-300 rounded-lg p-2" placeholder="Any additional notes"></textarea>
            </div>
            <div class="form-grid mb-3">
                <div>
                    <label class="block text-gray-700 font-bold mb-1">Due Date</label>
                    <input type="date" name="due_date" class="w-full border border-gray-300 rounded-lg p-2">
                    <p class="text-xs text-gray-400 mt-1">A reminder is sent 1 day before.</p>
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1">Priority</label>
                    <select name="priority" class="w-full border border-gray-300 rounded-lg p-2">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Type</label>
                <select name="type" class="w-full border border-gray-300 rounded-lg p-2">
                    <option value="task" selected>Task</option>
                    <option value="meeting">Meeting</option>
                </select>
            </div>
            <div class="flex justify-between mt-4">
                <button type="submit" class="bg-forest-600 text-white px-6 py-2 rounded-lg hover:bg-forest-700">Save</button>
                <button type="button" onclick="closeTaskPopup()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Cancel</button>
            </div>
        </form>
    </div>

    <!-- ===== EDIT TASK POPUP ===== -->
    <div id="edit-task-overlay" class="popup-overlay" onclick="closeEditTaskPopup()"></div>
    <div id="edit-task-popup" class="popup">
        <h2 class="text-xl font-bold mb-4">Edit Task</h2>
        <form method="POST">
            <input type="hidden" name="edit_task_id" id="edit_task_id">
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Title <span class="text-red-500">*</span></label>
                <input type="text" name="edit_title" id="edit_title" class="w-full border border-gray-300 rounded-lg p-2" required>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Description</label>
                <textarea name="edit_description" id="edit_description" rows="3" class="w-full border border-gray-300 rounded-lg p-2"></textarea>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Notes / Extra</label>
                <textarea name="edit_task" id="edit_task_text" rows="2" class="w-full border border-gray-300 rounded-lg p-2"></textarea>
            </div>
            <div class="form-grid mb-3">
                <div>
                    <label class="block text-gray-700 font-bold mb-1">Due Date</label>
                    <input type="date" name="edit_due_date" id="edit_due_date" class="w-full border border-gray-300 rounded-lg p-2">
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1">Priority</label>
                    <select name="edit_priority" id="edit_priority" class="w-full border border-gray-300 rounded-lg p-2">
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="block text-gray-700 font-bold mb-1">Type</label>
                <select name="edit_type" id="edit_type" class="w-full border border-gray-300 rounded-lg p-2">
                    <option value="task">Task</option>
                    <option value="meeting">Meeting</option>
                </select>
            </div>
            <div class="flex justify-between mt-4">
                <button type="submit" class="bg-copper-500 text-white px-6 py-2 rounded-lg hover:bg-copper-600">Save Changes</button>
                <button type="button" onclick="closeEditTaskPopup()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Cancel</button>
            </div>
        </form>
    </div>

    <!-- ===== ADD CONSULTANT POPUP ===== -->
    <div id="consultant-popup-overlay" class="popup-overlay" onclick="closeConsultantPopup()"></div>
    <div id="consultant-popup" class="popup" style="max-width:580px; overflow-y:auto; max-height:90vh;">
        <h2 class="text-xl font-bold mb-4">Add Consultant to Customer</h2>
        <?php if (count($available_consultants) > 0): ?>
            <form method="POST" onsubmit="return validateConsultantForm()">
                <input type="hidden" name="add_consultant_id" id="selectedConsultantId">
                <input type="hidden" name="add_position_id" id="add_position_id_hidden">

                <!-- Search -->
                <div class="mb-3">
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Search by name / email</label>
                    <input type="text" id="consultantSearch" placeholder="Type name or email..."
                           class="w-full border border-gray-300 rounded-lg p-2 text-sm"
                           onkeyup="filterConsultants()" autocomplete="off">
                    <div id="consultantResults"
                         class="bg-white border w-full rounded-lg mt-1 max-h-40 overflow-y-auto hidden shadow-lg"
                         style="position:relative;z-index:50;"></div>
                    <p id="searchSelected" class="text-xs text-green-600 mt-1 hidden">Selected via search</p>
                </div>
                <div class="text-center text-gray-400 text-sm my-2">— or —</div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Select from list</label>
                    <select id="addConsultantSelect" class="w-full border rounded-lg p-2 text-sm" onchange="selectFromDropdown(this.value)">
                        <option value="">-- Choose consultant --</option>
                        <?php foreach ($available_consultants as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name'] . ' - ' . $c['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <hr class="my-3 border-gray-200">

                <!-- Position — same style as edit popup -->
                <div class="mb-3">
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Position</label>
                    <div class="flex gap-2 mb-2">
                        <input type="text" id="add_new_position_input" placeholder="New position..."
                               class="border border-gray-300 rounded-lg p-1.5 flex-1 text-sm">
                        <button type="button" onclick="addPositionAjax()"
                                class="bg-green-600 text-white px-3 py-1.5 rounded-lg hover:bg-green-700 text-sm font-bold">+ Add</button>
                    </div>
                    <input type="text" id="add_search_position" placeholder="Search position..."
                           oninput="filterAddPositions()"
                           class="border border-gray-300 rounded-lg p-1.5 w-full mb-1 text-sm">
                    <p class="text-xs text-gray-400 mb-1">Click a position to select it.</p>
                    <div class="border border-gray-300 rounded-lg p-2 max-h-32 overflow-y-auto text-sm" id="add_position_list">
                        <?php foreach ($positions as $pos): ?>
                            <div class="py-1 px-2 hover:bg-gray-100 rounded cursor-pointer add-position-item"
                                 data-id="<?= $pos['id'] ?>" data-title="<?= htmlspecialchars($pos['title']) ?>"
                                 onclick="selectAddPosition(<?= $pos['id'] ?>, <?= htmlspecialchars(json_encode($pos['title'])) ?>, this)">
                                <?= htmlspecialchars($pos['title']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Selected: <span id="add_position_label" class="font-semibold">—</span></p>
                </div>

                <!-- End Date + Employment Type -->
                <div class="form-grid mb-3">
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 text-sm">End Date</label>
                        <input type="date" name="add_end_date" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 text-sm">Employment Type</label>
                        <select name="add_emp_type" id="add_emp_type"
                                class="w-full border border-gray-300 rounded-lg p-2 text-sm"
                                onchange="toggleAddFreelancerRate(this.value)">
                            <option value="payroll">Payroll</option>
                            <option value="freelancer">Freelancer</option>
                        </select>
                    </div>
                </div>

                <!-- Rates -->
                <div class="form-grid mb-3">
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 text-sm">Daily Rate Client (€)</label>
                        <input type="number" step="0.01" name="add_rate_client"
                               class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="0.00">
                    </div>
                    <div id="add_freelancer_rate_row" style="display:none;">
                        <label class="block text-gray-700 font-bold mb-1 text-sm">Daily Rate Freelancer (€)</label>
                        <input type="number" step="0.01" name="add_rate_freelancer"
                               class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="0.00">
                    </div>
                </div>

                <div class="flex justify-between mt-4">
                    <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700">Add</button>
                    <button type="button" onclick="closeConsultantPopup()"
                            class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Cancel</button>
                </div>
            </form>
        <?php else: ?>
            <p class="text-gray-500">All consultants are already linked to this customer.</p>
            <div class="mt-4 text-right">
                <button onclick="closeConsultantPopup()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Close</button>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== CONSULTANT EDIT POPUP ===== -->
    <div id="edit-cons-overlay" class="popup-overlay" onclick="closeEditConsPopup()"></div>
    <div id="edit-cons-popup" class="popup">
        <h2 class="text-xl font-bold mb-1" id="edit-cons-title">Edit Consultant</h2>

        <!-- Profile form -->
        <form method="POST" id="edit-cons-form">
            <input type="hidden" name="update_consultant_profile" id="ecp_id">
            <div class="popup-section-title" style="margin-top:0;">Profile</div>
            <div class="form-grid">
                <div style="grid-column: 1 / -1;">
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Position</label>
                    <input type="hidden" name="cons_position_id" id="ecp_position">
                    <!-- Add new -->
                    <div class="flex gap-2 mb-2">
                        <input type="text" id="new_position_input" placeholder="New position..." class="border border-gray-300 rounded-lg p-1.5 flex-1 text-sm">
                        <button type="button" onclick="addPosition()" class="bg-green-600 text-white px-3 py-1.5 rounded-lg hover:bg-green-700 text-sm font-bold">+ Add</button>
                    </div>
                    <!-- Search -->
                    <input type="text" id="search_position" placeholder="Search position..." oninput="filterPositions()" class="border border-gray-300 rounded-lg p-1.5 w-full mb-1 text-sm">
                    <p class="text-xs text-gray-400 mb-2">Click a position to select it.</p>
                    <!-- List — click to select -->
                    <div class="border border-gray-300 rounded-lg p-2 max-h-36 overflow-y-auto text-sm" id="position_list">
                        <?php foreach ($positions as $position): ?>
                            <div class="flex justify-between items-center py-1 px-2 hover:bg-gray-100 rounded position-item cursor-pointer"
                                 data-id="<?= $position['id'] ?>"
                                 onclick="selectPosition(<?= $position['id'] ?>, this)">
                                <span><?= htmlspecialchars($position['title']) ?></span>
                                <?php if ($can_delete_position): ?>
                                    <a href="?customer_id=<?= $customer_id ?>&delete_position=<?= $position['id'] ?>"
                                       onclick="event.stopPropagation(); return confirm('Delete position?')"
                                       class="text-red-500 hover:text-red-700 text-xs ml-3 shrink-0">Delete</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Selected: <span id="ecp_position_label" class="font-semibold">—</span></p>
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Contract Start Date</label>
                    <input type="date" name="cons_start_date" id="ecp_start_date" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Contract End Date</label>
                    <input type="date" name="cons_end_date" id="ecp_end_date" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Type</label>
                    <select name="cons_emp_type" id="ecp_emp_type" class="w-full border border-gray-300 rounded-lg p-2 text-sm" onchange="toggleFreelancerRate(this.value)">
                        <option value="payroll">Payroll</option>
                        <option value="freelancer">Freelancer</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 font-bold mb-1 text-sm">Daily Rate Client (€)</label>
                    <input type="number" step="0.01" name="cons_rate_client" id="ecp_rate_client" class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="0.00">
                </div>
            </div>
            <div id="freelancer_rate_row" class="freelancer-only mt-3">
                <label class="block text-gray-700 font-bold mb-1 text-sm">Daily Rate Freelancer asks (€)</label>
                <input type="number" step="0.01" name="cons_rate_freelancer" id="ecp_rate_freelancer" class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="0.00">
            </div>
            <div class="flex gap-3 mt-4">
                <button type="submit" class="bg-forest-600 text-white px-6 py-2 rounded-lg hover:bg-forest-700">Save Profile</button>
                <a id="ecp_status_link" href="#" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 text-sm flex items-center">Edit Status</a>
            </div>
        </form>

        <!-- Remove consultant -->
        <div class="popup-section">
            <form method="POST">
                <input type="hidden" name="remove_consultant_id" id="ecp_remove_id">
                <button type="submit" onclick="return confirm('Are you sure you want to remove this consultant?')"
                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm">
                    Remove Consultant from Customer
                </button>
            </form>
        </div>

        <div class="mt-4 text-right">
            <button onclick="closeEditConsPopup()" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">Close</button>
        </div>
    </div>

    <!-- ===== CONSULTANTS TABLE ===== -->
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h2 class="text-xl font-bold">Consultants</h2>
            <button onclick="openConsultantPopup()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">+ Add Consultant</button>
        </div>

        <?php if (count($consultants) > 0): ?>
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Position</th>
                            <th>Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Daily Rate Client</th>
                            <th>Daily Rate FL</th>
                            <th>Contracts</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultants as $consultant):
                            $cons_contracts = getConsultantContracts($pdo, $consultant['id'], $customer_id);
                            // Build contracts JSON for JS
                            $contracts_json = json_encode(array_map(fn($c) => [
                                'id'   => $c['id'],
                                'name' => $c['file_name'],
                                'path' => $c['file_path'],
                            ], $cons_contracts));
                        ?>
                        <tr class="hover:bg-gray-50 cursor-pointer" title="Double-click to edit"
                            ondblclick="openEditConsPopup(
                                <?= $consultant['id'] ?>,
                                <?= htmlspecialchars(json_encode($consultant['first_name'] . ' ' . $consultant['last_name']), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['position_id'] ?? ''), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['start_date'] ?? ''), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['end_date'] ?? ''), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['employment_type'] ?? 'payroll'), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['daily_rate_client'] ?? ''), ENT_QUOTES) ?>,
                                <?= htmlspecialchars(json_encode($consultant['daily_rate_freelancer'] ?? ''), ENT_QUOTES) ?>
                            )">
                            <td class="font-semibold"><?= htmlspecialchars($consultant['first_name'] . ' ' . $consultant['last_name']) ?></td>
                            <td>
                                <a href="#" onclick="openMail('<?= htmlspecialchars($consultant['email'], ENT_QUOTES) ?>'); return false;" class="text-forest-600 hover:underline"><?= htmlspecialchars($consultant['email']) ?> &#9993;</a>
                                <a href="#" onclick="openTeamsChat('<?= htmlspecialchars($consultant['email'], ENT_QUOTES) ?>'); return false;" title="Teams" class="ml-1">&#128172;</a>
                            </td>
                            <td><?= htmlspecialchars($consultant['phone_number']) ?></td>
                            <td>
                                <?php if (!empty($consultant['position_title'])): ?>
                                    <span class="px-2 py-0.5 bg-forest-100 text-forest-700 rounded text-xs font-semibold"><?= htmlspecialchars($consultant['position_title']) ?></span>
                                <?php else: ?>
                                    <span class="text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (($consultant['employment_type'] ?? 'payroll') === 'freelancer'): ?>
                                    <span class="px-2 py-0.5 bg-copper-100 text-copper-700 rounded text-xs font-semibold">Freelancer</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 bg-forest-100 text-forest-700 rounded text-xs font-semibold">Payroll</span>
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($consultant['start_date']) ? htmlspecialchars($consultant['start_date']) : '<span class="text-gray-400">-</span>' ?></td>
                            <td class="<?= (!empty($consultant['end_date']) && $consultant['end_date'] < date('Y-m-d')) ? 'text-white font-bold' : '' ?>">
                                <?= !empty($consultant['end_date']) ? htmlspecialchars($consultant['end_date']) : '<span class="text-gray-400">—</span>' ?>
                            </td>
                            <td><?= formatMoney($consultant['daily_rate_client']) ?></td>
                            <td>
                                <?php if (($consultant['employment_type'] ?? '') === 'freelancer'): ?>
                                    <?= formatMoney($consultant['daily_rate_freelancer']) ?>
                                <?php else: ?>
                                    <span class="text-gray-300">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php foreach ($cons_contracts as $cc): ?>
                                    <div class="file-pill">
                                        <a href="#" onclick="window.open('preview_contract.php?type=consultant&id=<?= $cc['id'] ?>', '_blank', 'width=1000,height=700'); return false;"><?= htmlspecialchars($cc['file_name']) ?></a>
                                        <form method="POST" class="inline" onsubmit="return confirm('Remove contract?')">
                                            <input type="hidden" name="remove_consultant_contract_id" value="<?= $cc['id'] ?>">
                                            <button class="remove-btn" type="submit">x</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($cons_contracts) === 0): ?>
                                    <span class="text-gray-400 text-xs block mb-1">No contract</span>
                                <?php endif; ?>
                                <form method="POST" enctype="multipart/form-data" class="mt-1">
                                    <input type="hidden" name="upload_contract_consultant_id" value="<?= $consultant['id'] ?>">
                                    <label class="cursor-pointer inline-block bg-forest-600 text-white text-xs px-2 py-1 rounded hover:bg-forest-700">
                                        + Add Contract
                                        <input type="file" name="contract" accept=".pdf,.doc,.docx" class="hidden" onchange="this.closest('form').submit()">
                                    </label>
                                </form>
                            </td>
                            <td>
                                <button type="button"
                                    onclick="openEditConsPopup(
                                        <?= $consultant['id'] ?>,
                                        <?= htmlspecialchars(json_encode($consultant['first_name'] . ' ' . $consultant['last_name']), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['position_id'] ?? ''), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['start_date'] ?? ''), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['end_date'] ?? ''), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['employment_type'] ?? 'payroll'), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['daily_rate_client'] ?? ''), ENT_QUOTES) ?>,
                                        <?= htmlspecialchars(json_encode($consultant['daily_rate_freelancer'] ?? ''), ENT_QUOTES) ?>
                                    )"
                                    class="bg-forest-600 text-white px-3 py-1 rounded-lg hover:bg-forest-700 text-sm">
                                    Edit
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No consultants associated with this customer.</p>
        <?php endif; ?>
    </div>

    <!-- ===== TASKS ===== -->
    <div class="card">
        <h2 class="text-xl font-bold mb-4">Tasks</h2>
        <?php if (count($tasks) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($tasks as $task): ?>
                    <?php
                        $isOverdue = !empty($task['due_date']) && $task['due_date'] < date('Y-m-d') && ($task['status'] ?? '') !== 'done';
                        $rowBorder = $isOverdue ? 'border-l-4 border-red-500' : 'border-l-4 border-transparent';
                    ?>
                    <div class="task-row rounded-lg border border-gray-200 p-4 <?= $rowBorder ?> bg-white">
                        <div class="flex flex-wrap justify-between items-start gap-2">
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="font-bold text-gray-900"><?= htmlspecialchars($task['title'] ?? $task['task']) ?></span>
                                    <?= typeBadge($task['type'] ?? 'task') ?>
                                    <?= priorityBadge($task['priority'] ?? 'medium') ?>
                                    <?= statusBadge($task['status'] ?? 'not_started') ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-red-600 text-white">Overdue</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($task['description'])): ?>
                                    <p class="text-sm text-gray-600 mb-1"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($task['task']) && $task['task'] !== ($task['title'] ?? '')): ?>
                                    <p class="text-xs text-gray-400 italic mb-1"><?= htmlspecialchars($task['task']) ?></p>
                                <?php endif; ?>
                                <div class="flex flex-wrap gap-3 text-xs text-gray-500 mt-1">
                                    <span>Added: <?= htmlspecialchars($task['created_at']) ?></span>
                                    <?php if (!empty($task['due_date'])): ?>
                                        <span class="<?= $isOverdue ? 'text-red-600 font-bold' : '' ?>">Due: <?= htmlspecialchars($task['due_date']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($task['created_by_name'])): ?>
                                        <span>Created by: <strong><?= htmlspecialchars($task['created_by_name']) ?></strong></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2 shrink-0">
                                <form method="POST" class="flex items-center gap-1">
                                    <input type="hidden" name="update_task_status" value="<?= $task['id'] ?>">
                                    <select name="new_status" onchange="this.form.submit()" class="text-xs border border-gray-300 rounded-lg p-1 cursor-pointer">
                                        <option value="not_started" <?= ($task['status'] ?? '') === 'not_started' ? 'selected' : '' ?>>Not Started</option>
                                        <option value="in_progress" <?= ($task['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="done"        <?= ($task['status'] ?? '') === 'done'        ? 'selected' : '' ?>>Done</option>
                                    </select>
                                </form>
                                <button type="button"
                                    onclick="openEditTaskPopup(<?= $task['id'] ?>, <?= htmlspecialchars(json_encode($task['title'] ?? ''), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($task['description'] ?? ''), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($task['task'] ?? ''), ENT_QUOTES) ?>, '<?= htmlspecialchars($task['due_date'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($task['priority'] ?? 'medium', ENT_QUOTES) ?>', '<?= htmlspecialchars($task['type'] ?? 'task', ENT_QUOTES) ?>')"
                                    class="bg-copper-500 text-white px-3 py-1 text-xs rounded-lg hover:bg-copper-600">
                                    Edit
                                </button>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="delete_task_id" value="<?= $task['id'] ?>">
                                    <button type="submit" onclick="return confirm('Delete this task?')" class="bg-red-600 text-white px-3 py-1 text-xs rounded-lg hover:bg-red-700">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-gray-500">No tasks available for this customer.</p>
        <?php endif; ?>
    </div>

    <!-- ===== CONTACT PERSONS ===== -->
    <div class="card">
        <h2 class="text-xl font-bold mb-4">Contact Persons</h2>
        <a href="view_contact_persons?customer_id=<?= $customer_id ?>" class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700">View Contact Persons</a>
    </div>

    <div class="text-center mb-8">
        <a href="view_customers" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
    </div>
</div>

<script>
// ===== Consultant search (add popup) =====
const availableConsultants = [
<?php foreach ($available_consultants as $c): ?>
    { id: <?= $c['id'] ?>, name: "<?= addslashes($c['first_name'] . ' ' . $c['last_name'] . ' - ' . $c['email']) ?>" },
<?php endforeach; ?>
];

function filterConsultants() {
    const value = document.getElementById('consultantSearch').value.toLowerCase();
    const resultsBox = document.getElementById('consultantResults');
    resultsBox.innerHTML = '';
    if (value === '') { resultsBox.classList.add('hidden'); return; }
    const filtered = availableConsultants.filter(c => c.name.toLowerCase().includes(value));
    if (filtered.length === 0) {
        resultsBox.innerHTML = '<div class="p-2 text-gray-500">No results</div>';
    } else {
        filtered.forEach(c => {
            const div = document.createElement('div');
            div.className = 'p-2 hover:bg-gray-100 cursor-pointer text-sm';
            div.textContent = c.name;
            div.onclick = () => {
                document.getElementById('consultantSearch').value = c.name;
                document.getElementById('selectedConsultantId').value = c.id;
                resultsBox.classList.add('hidden');
                document.getElementById('searchSelected').classList.remove('hidden');
                document.getElementById('addConsultantSelect').value = '';
            };
            resultsBox.appendChild(div);
        });
    }
    resultsBox.classList.remove('hidden');
}

function selectFromDropdown(val) {
    if (val) {
        document.getElementById('selectedConsultantId').value = val;
        document.getElementById('consultantSearch').value = '';
        document.getElementById('searchSelected').classList.add('hidden');
        document.getElementById('consultantResults').classList.add('hidden');
    }
}

function validateConsultantForm() {
    if (!document.getElementById('selectedConsultantId').value) {
        alert('Please select a consultant via search or the dropdown.');
        return false;
    }
    return true;
}

function selectAddPosition(id, title, el) {
    document.getElementById('add_position_id_hidden').value = id;
    document.getElementById('add_position_label').textContent = title;
    document.querySelectorAll('.add-position-item').forEach(i => i.classList.remove('bg-forest-100', 'font-semibold'));
    el.classList.add('bg-forest-100', 'font-semibold');
}

function filterAddPositions() {
    const search = document.getElementById('add_search_position').value.toLowerCase();
    document.querySelectorAll('.add-position-item').forEach(item => {
        item.style.display = item.dataset.title.toLowerCase().includes(search) ? '' : 'none';
    });
}

function addPositionAjax() {
    const input = document.getElementById('add_new_position_input');
    const val = input.value.trim();
    if (!val) return alert('Enter a position name.');

    fetch(window.location.pathname + '?customer_id=<?= $customer_id ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'new_position=' + encodeURIComponent(val) + '&ajax=1'
    })
    .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(data => {
        if (data.id) {
            // Voeg toe aan beide lijsten
            const list = document.getElementById('add_position_list');
            const div = document.createElement('div');
            div.className = 'py-1 px-2 hover:bg-gray-100 rounded cursor-pointer add-position-item';
            div.dataset.id = data.id;
            div.dataset.title = data.title;
            div.textContent = data.title;
            div.onclick = function() { selectAddPosition(data.id, data.title, this); };
            list.appendChild(div);

            // Selecteer meteen
            selectAddPosition(data.id, data.title, div);
            input.value = '';

            // Voeg ook toe aan edit popup lijst
            const editList = document.getElementById('position_list');
            if (editList) {
                const editDiv = document.createElement('div');
                editDiv.className = 'flex justify-between items-center py-1 px-2 hover:bg-gray-100 rounded position-item cursor-pointer';
                editDiv.dataset.id = data.id;
                editDiv.innerHTML = '<span>' + data.title + '</span>';
                editDiv.onclick = function() { selectPosition(data.id, this); };
                editList.appendChild(editDiv);
            }
        }
    })
    .catch(() => alert('Failed to add position.'));
}

function toggleAddFreelancerRate(type) {
    document.getElementById('add_freelancer_rate_row').style.display = type === 'freelancer' ? 'block' : 'none';
}

// ===== Popup helpers =====
function openPopup(id, ovId) {
    document.getElementById(id).style.display = 'block';
    document.getElementById(ovId).style.display = 'block';
}
function closePopup(id, ovId) {
    document.getElementById(id).style.display = 'none';
    document.getElementById(ovId).style.display = 'none';
}
function openTaskPopup()         { openPopup('task-popup', 'task-popup-overlay'); }
function closeTaskPopup()        { closePopup('task-popup', 'task-popup-overlay'); }
function openConsultantPopup()   { openPopup('consultant-popup', 'consultant-popup-overlay'); }
function closeConsultantPopup()  { closePopup('consultant-popup', 'consultant-popup-overlay'); }
function openEditTaskPopup(id, title, description, task, due_date, priority, type) {
    document.getElementById('edit_task_id').value     = id;
    document.getElementById('edit_title').value       = title;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_task_text').value   = task;
    document.getElementById('edit_due_date').value    = due_date;
    document.getElementById('edit_priority').value    = priority;
    document.getElementById('edit_type').value        = type;
    openPopup('edit-task-popup', 'edit-task-overlay');
}
function closeEditTaskPopup()    { closePopup('edit-task-popup', 'edit-task-overlay'); }
function closeEditConsPopup()    { closePopup('edit-cons-popup', 'edit-cons-overlay'); }

// ===== Consultant all-in-one edit popup =====
function openEditConsPopup(id, name, positionId, startDate, endDate, empType, rateClient, rateFreelancer) {
    document.getElementById('ecp_id').value              = id;
    document.getElementById('ecp_position').value        = positionId || '';
    document.getElementById('ecp_start_date').value      = startDate || '';
    document.getElementById('ecp_end_date').value        = endDate || '';
    document.getElementById('ecp_emp_type').value        = empType || 'payroll';
    document.getElementById('ecp_rate_client').value     = rateClient || '';
    document.getElementById('ecp_rate_freelancer').value = rateFreelancer || '';
    document.getElementById('ecp_remove_id').value       = id;
    document.getElementById('edit-cons-title').textContent = 'Edit: ' + name;
    document.getElementById('ecp_status_link').href = 'edit_status?consultant_id=' + id + '&customer_id=<?= $customer_id ?>';
    toggleFreelancerRate(empType || 'payroll');

    // Highlight selected position in list
    document.querySelectorAll('.position-item').forEach(el => el.classList.remove('bg-forest-100', 'font-semibold'));
    if (positionId) {
        const found = document.querySelector('.position-item[data-id="' + positionId + '"]');
        if (found) {
            found.classList.add('bg-forest-100', 'font-semibold');
            document.getElementById('ecp_position_label').textContent = found.querySelector('span') ? found.querySelector('span').textContent : found.textContent.trim();
            found.scrollIntoView({ block: 'nearest' });
        }
    } else {
        document.getElementById('ecp_position_label').textContent = '—';
    }

    openPopup('edit-cons-popup', 'edit-cons-overlay');
}

function toggleFreelancerRate(type) {
    document.getElementById('freelancer_rate_row').style.display = type === 'freelancer' ? 'block' : 'none';
}

function selectPosition(id, el) {
    document.getElementById('ecp_position').value = id;
    document.querySelectorAll('.position-item').forEach(i => i.classList.remove('bg-forest-100', 'font-semibold'));
    el.classList.add('bg-forest-100', 'font-semibold');
    const label = el.querySelector('span') ? el.querySelector('span').textContent : el.textContent.trim();
    document.getElementById('ecp_position_label').textContent = label;
}

function addPosition() {
    const input = document.getElementById('new_position_input');
    const val = input.value.trim();
    if (!val) return alert('Enter a position name.');

    fetch(window.location.pathname + '?customer_id=<?= $customer_id ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'new_position=' + encodeURIComponent(val) + '&ajax=1'
    })
    .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(data => {
        if (!data.id) throw new Error('No ID returned');
        const list = document.getElementById('position_list');
        const div = document.createElement('div');
        div.className = 'flex justify-between items-center py-1 px-2 hover:bg-gray-100 rounded position-item cursor-pointer';
        div.dataset.id = data.id;
        div.innerHTML = '<span>' + data.title + '</span>';
        div.onclick = function() { selectPosition(data.id, this); };
        list.appendChild(div);
        selectPosition(data.id, div);
        input.value = '';

        const addList = document.getElementById('add_position_list');
        if (addList) {
            const addDiv = document.createElement('div');
            addDiv.className = 'py-1 px-2 hover:bg-gray-100 rounded cursor-pointer add-position-item';
            addDiv.dataset.id = data.id;
            addDiv.dataset.title = data.title;
            addDiv.textContent = data.title;
            addDiv.onclick = function() { selectAddPosition(data.id, data.title, this); };
            addList.appendChild(addDiv);
        }
    })
    .catch(err => {
        console.error('Add position error:', err);
        alert('Failed to add position: ' + err.message);
    });
}

function filterPositions() {
    const search = document.getElementById('search_position').value.toLowerCase();
    document.querySelectorAll('.position-item').forEach(item => {
        const text = item.querySelector('span').textContent.toLowerCase();
        item.style.display = text.includes(search) ? '' : 'none';
    });
}
</script>
</body>
</html>