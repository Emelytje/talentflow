<?php
include '../config/database/connect.php';
session_start();
include_once __DIR__ . '/activity_logger.php';
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['vacature_id']) || empty($_POST['vacature_id'])) {
        header("Location: bekijk_vacaturen?error=No vacancy selected for deletion.");
        exit();
    }

    $vacature_id = intval($_POST['vacature_id']);

    try {
        // Check if the vacancy exists
        $check_stmt = $pdo->prepare("SELECT name, directory FROM vacancy WHERE id = :id");
        $check_stmt->execute(['id' => $vacature_id]);
        $vacancy = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$vacancy) {
            header("Location: bekijk_vacaturen?error=Vacancy not found.");
            exit();
        }

        // Delete the associated file if it exists
        if (!empty($vacancy['directory']) && file_exists('../' . $vacancy['directory'])) {
            unlink('../' . $vacancy['directory']);
        }

        // Delete the vacancy from the database
        $delete_stmt = $pdo->prepare("DELETE FROM vacancy WHERE id = :id");
        $delete_stmt->execute(['id' => $vacature_id]);
        log_activity($pdo, 'vacature_verwijderd', 'vacancy', $vacature_id, $vacancy['name'] ?? "ID $vacature_id");

        header("Location: bekijk_vacaturen?success=Vacancy deleted successfully.");
    } catch (Exception $e) {
        header("Location: bekijk_vacaturen?error=Failed to delete vacancy: " . $e->getMessage());
    }
    exit();
} else {
    header("Location: bekijk_vacaturen?error=Invalid request method.");
    exit();
}