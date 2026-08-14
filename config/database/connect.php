<?php
/**
 * TalentFlow — databaseverbinding.
 * Inloggegevens komen uit config/secrets.php (buiten git).
 */

$secretsFile = __DIR__ . '/../secrets.php';
if (!file_exists($secretsFile)) {
    die('Configuratie ontbreekt: kopieer config/secrets.sample.php naar config/secrets.php.');
}
$secrets = require $secretsFile;

$host = $secrets['db_host'];
$database = $secrets['db_name'];
$username = $secrets['db_user'];
$password = $secrets['db_pass'];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
