<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Run this database migration from the command line.');
}

require_once dirname(__DIR__) . '/config/database.php';

$pdo = db();
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active'"
);
$stmt->execute();
if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
    fwrite(STDOUT, "Added users.is_active; all existing accounts remain active.\n");
} else {
    fwrite(STDOUT, "users.is_active already exists; no migration needed.\n");
}
