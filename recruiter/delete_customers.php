<?php
session_start();
if (!isset($_SESSION['type_id']) || $_SESSION['type_id'] !== 2) { // Only owners can access
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}

include '../config/database/connect.php';
include_once __DIR__ . '/activity_logger.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['customer_ids'])) {
        try {
            $pdo->beginTransaction();

            // Sanitize IDs
            $ids = implode(',', array_map('intval', $_POST['customer_ids']));

            // Namen ophalen voor de log
            $knames_stmt = $pdo->query("SELECT id, name FROM customer WHERE id IN ($ids)");
            $knames_map = $knames_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // Delete related data
            $pdo->exec("DELETE FROM customer_phone_numbers WHERE customer_id IN ($ids)");
            $pdo->exec("DELETE FROM customer_tasks WHERE customer_id IN ($ids)");
            $pdo->exec("DELETE FROM customer_consultant WHERE customer_id IN ($ids)");
            $pdo->exec("DELETE FROM status WHERE customer_id IN ($ids)");

            // Delete customers
            $pdo->exec("DELETE FROM customer WHERE id IN ($ids)");

            $pdo->commit();
            foreach ($knames_map as $kid => $kname) {
                log_activity($pdo, 'klant_verwijderd', 'customer', (int)$kid, $kname);
            }
            header("Location: view_customers?success=Selected customers and related data deleted successfully.");
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: view_customers?error=Failed to delete customers: " . urlencode($e->getMessage()));
        }
    } else {
        header("Location: view_customers?error=No customers selected for deletion.");
    }
    exit();
}
?>