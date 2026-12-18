<?php
require_once __DIR__ . '/conexion.php';

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'clientes'
      AND COLUMN_NAME = 'descuento_porcentaje'
");
$stmt->execute();

if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE clientes ADD COLUMN descuento_porcentaje decimal(5,2) NOT NULL DEFAULT 0 AFTER password_hash");
    echo "Columna clientes.descuento_porcentaje agregada.\n";
} else {
    echo "La columna clientes.descuento_porcentaje ya existe.\n";
}
