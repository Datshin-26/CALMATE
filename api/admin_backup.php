<?php
/**
 * CalMate - Admin: One-click database backup.
 * Generates a portable .sql dump using pure PHP (SELECT * loops), so it
 * works even when the `mysqldump` binary isn't available on the server / PATH.
 */
require_once __DIR__ . '/../middleware/admin_check.php';

$pdo = getDB();
$tables = ['users', 'password_resets', 'login_attempts', 'events', 'notifications', 'activity_log'];

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename=calmate_backup_' . date('Y-m-d_His') . '.sql');

echo "-- CalMate database backup\n-- Generated: " . date('c') . "\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    echo "-- --------------------------------------------------\n";
    echo "-- Table: $table\n";
    echo "-- --------------------------------------------------\n";
    echo "TRUNCATE TABLE `$table`;\n";

    $stmt = $pdo->query("SELECT * FROM `$table`");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $columns = array_keys($row);
        $values = array_map(function ($v) use ($pdo) {
            return $v === null ? 'NULL' : $pdo->quote((string)$v);
        }, array_values($row));

        echo "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
    }
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
log_activity(current_user_id(), 'Generated a full database backup');
exit;
