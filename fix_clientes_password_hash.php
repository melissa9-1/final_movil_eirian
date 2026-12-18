<?php
require_once __DIR__ . '/conexion.php';

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'clientes'
      AND COLUMN_NAME = 'password_hash'
");
$stmt->execute();

if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN password_hash varchar(255) NULL AFTER direccion");
    echo "Columna clientes.password_hash agregada.\n";
} else {
    echo "La columna clientes.password_hash ya existe.\n";
}
