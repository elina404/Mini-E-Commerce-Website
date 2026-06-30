<?php
/**
 * db.php
 * ------------------------------------------------------------
 * Central PDO connection script. Every page that talks to the
 * database includes this file with: require_once __DIR__ . '/db.php';
 * (adjust the relative path from pages inside user/ etc.)
 * ------------------------------------------------------------
 */

// ----- Connection settings: change these to match your server -----
$DB_HOST = 'localhost';
$DB_NAME = 'shop';
$DB_USER = 'root';
$DB_PASS = '';
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";

$options = [
    // Show clear database errors instead of failing silently
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);

    // Keep older installations compatible with the current order schema.
    $requiredColumns = [
        'orders' => [
            ['name' => 'order_date', 'definition' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'],
            ['name' => 'shipped_date', 'definition' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'],
            ['name' => 'estimated_delivery', 'definition' => 'TIMESTAMP NULL DEFAULT NULL'],
            ['name' => 'shipping_method', 'definition' => "VARCHAR(50) NOT NULL DEFAULT 'Standard'"],
            ['name' => 'shipping_address', 'definition' => "VARCHAR(400) NOT NULL DEFAULT ''"],
            ['name' => 'tracking_number', 'definition' => "VARCHAR(50) NOT NULL DEFAULT ''"],
        ],
    ];

    foreach ($requiredColumns as $table => $columns) {
        $existingColumns = [];
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $existingColumns[$column['Field']] = true;
        }

        foreach ($columns as $column) {
            if (!isset($existingColumns[$column['name']])) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `{$column['name']}` {$column['definition']}");
            }
        }
    }
} catch (PDOException $e) {
    // In production you would log this instead of echoing it.
    die('Database connection failed: ' . $e->getMessage());
}
