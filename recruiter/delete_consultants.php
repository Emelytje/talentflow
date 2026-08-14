<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include_once __DIR__ . '/activity_logger.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['consultant_ids'])) {
        try {
            $pdo->beginTransaction(); // Start transaction for data integrity

            // Sanitize IDs
            $ids = implode(',', array_map('intval', $_POST['consultant_ids']));

            // Naam van elke consultant ophalen voor de log
            $names_stmt = $pdo->query("SELECT id, CONCAT(first_name,' ',last_name) AS name FROM consultant WHERE id IN ($ids)");
            $names_map = $names_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // Delete from related tables
            $pdo->exec("DELETE FROM consultant_diploma WHERE consultant_id IN ($ids)");
            $pdo->exec("DELETE FROM consultant_experience WHERE consultant_id IN ($ids)");
            $pdo->exec("DELETE FROM consultant_language WHERE consultant_id IN ($ids)");
            $pdo->exec("DELETE FROM consultant_skill WHERE consultant_id IN ($ids)");

            // Delete from consultant table
            $pdo->exec("DELETE FROM consultant WHERE id IN ($ids)");

            $pdo->commit();

            // Log elke verwijderde consultant
            foreach ($names_map as $cid => $cname) {
                log_activity($pdo, 'consultant_verwijderd', 'consultant', (int)$cid, $cname);
            }

            header("Location: bekijk_consultants?success=Selected consultants and related data deleted successfully.");
        } catch (Exception $e) {
            $pdo->rollBack(); // Rollback changes on error
            header("Location: bekijk_consultants?error=Failed to delete consultants: " . urlencode($e->getMessage()));
        }
    } else {
        header("Location: bekijk_consultants?error=No consultants selected for deletion.");
    }
    exit();
}
?>