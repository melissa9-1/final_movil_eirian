<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$respuesta = null;
$clienteLogueado = isset($_SESSION['cliente_id']);
$clienteSesion = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $datos = json_decode(file_get_contents('php://input'), true);

    if (!$datos || empty($datos['cliente']) || empty($datos['carrito'])) {
        echo json_encode(['ok' => false, 'mensaje' => 'Datos incompletos para registrar el pedido.']);
        exit;
    }

    $cliente = $datos['cliente'];
    $carrito = $datos['carrito'];
    $camposObligatorios = ['dni', 'nombre', 'apellido', 'email', 'telefono', 'direccion'];

    foreach ($camposObligatorios as $campo) {
        if (empty(trim($cliente[$campo] ?? ''))) {
            echo json_encode(['ok' => false, 'mensaje' => 'Completa todos los datos del cliente.']);
            exit;
        }
    }

    if (!preg_match('/^\d{9}$/', trim($cliente['telefono'] ?? ''))) {
        echo json_encode(['ok' => false, 'mensaje' => 'El teléfono debe contener exactamente 9 dígitos.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if ($clienteLogueado) {
            $stmtCliente = $pdo->prepare("SELECT id, descuento_porcentaje FROM clientes WHERE id = :id AND activo = 1 LIMIT 1");
            $stmtCliente->execute([':id' => (int) $_SESSION['cliente_id']]);
            $clienteExistente = $stmtCliente->fetch();
        } else {
            $stmtCliente = $pdo->prepare("SELECT id, descuento_porcentaje FROM clientes WHERE email = :email LIMIT 1");
            $stmtCliente->execute([':email' => $cliente['email']]);
            $clienteExistente = $stmtCliente->fetch();
        }

        if (!$clienteExistente && $clienteLogueado) {
            throw new Exception('Tu sesion de cliente ya no es valida. Inicia sesion nuevamente.');
        }

        if (!$clienteExistente) {
            $stmtCliente = $pdo->prepare("SELECT id, descuento_porcentaje FROM clientes WHERE dni = :dni LIMIT 1");
            $stmtCliente->execute([':dni' => $cliente['dni']]);
            $clienteExistente = $stmtCliente->fetch();
        }

        if ($clienteExistente) {
            $idCliente = (int) $clienteExistente['id'];
            $descuentoCliente = (float) ($clienteExistente['descuento_porcentaje'] ?? 0);
            $stmtActualizarCliente = $pdo->prepare("
                UPDATE clientes
                SET dni = :dni, nombre = :nombre, apellido = :apellido, email = :email, telefono = :telefono, direccion = :direccion
                WHERE id = :id_cliente
            ");
            $stmtActualizarCliente->execute([
                ':dni' => $cliente['dni'],
                ':nombre' => $cliente['nombre'],
                ':apellido' => $cliente['apellido'],
                ':email' => $cliente['email'],
                ':telefono' => $cliente['telefono'],
                ':direccion' => $cliente['direccion'],
                ':id_cliente' => $idCliente,
            ]);
        } else {
            $stmtNuevoCliente = $pdo->prepare("
                INSERT INTO clientes (dni, nombre, apellido, email, telefono, direccion)
                VALUES (:dni, :nombre, :apellido, :email, :telefono, :direccion)
            ");
            $stmtNuevoCliente->execute([
                ':dni' => $cliente['dni'],
                ':nombre' => $cliente['nombre'],
                ':apellido' => $cliente['apellido'],
                ':email' => $cliente['email'],
                ':telefono' => $cliente['telefono'],
                ':direccion' => $cliente['direccion'],
            ]);
            $idCliente = (int) $pdo->lastInsertId();
            $descuentoCliente = 0;
        }

        $total = 0;
        $productosValidados = [];

        foreach ($carrito as $item) {
            $idProducto = (int) ($item['id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($idProducto <= 0 || $cantidad <= 0) {
                throw new Exception('Producto invalido en el carrito.');
            }

            $stmtProducto = $pdo->prepare("SELECT id, nombre, precio, stock FROM productos WHERE id = :id AND activo = 1 FOR UPDATE");
            $stmtProducto->execute([':id' => $idProducto]);
            $producto = $stmtProducto->fetch();

            if (!$producto) {
                throw new Exception('Uno de los productos ya no esta disponible.');
            }

            if ((int) $producto['stock'] < $cantidad) {
                throw new Exception('Stock insuficiente para ' . $producto['nombre'] . '.');
            }

            $subtotal = (float) $producto['precio'] * $cantidad;
            $total += $subtotal;
            $productosValidados[] = [
                'id_producto' => (int) $producto['id'],
                'cantidad' => $cantidad,
                'precio' => (float) $producto['precio'],
                'subtotal' => $subtotal,
            ];
        }

        $descuentoCliente = max(0, min(100, $descuentoCliente ?? 0));
        $montoDescuento = round($total * ($descuentoCliente / 100), 2);
        $totalConDescuento = max(0, $total - $montoDescuento);

        $stmtPedido = $pdo->prepare("
            INSERT INTO pedidos (id_cliente, fecha_pedido, total, estado)
            VALUES (:id_cliente, NOW(), :total, 'pendiente')
        ");
        $stmtPedido->execute([
            ':id_cliente' => $idCliente,
            ':total' => $totalConDescuento,
        ]);
        $idPedido = (int) $pdo->lastInsertId();

        $stmtDetalle = $pdo->prepare("
            INSERT INTO detalle_pedidos (id_pedido, id_producto, cantidad, precio_unitario, subtotal)
            VALUES (:id_pedido, :id_producto, :cantidad, :precio_unitario, :subtotal)
        ");
        $stmtStock = $pdo->prepare("UPDATE productos SET stock = stock - :cantidad WHERE id = :id_producto");

        foreach ($productosValidados as $producto) {
            $stmtDetalle->execute([
                ':id_pedido' => $idPedido,
                ':id_producto' => $producto['id_producto'],
                ':cantidad' => $producto['cantidad'],
                ':precio_unitario' => $producto['precio'],
                ':subtotal' => $producto['subtotal'],
            ]);
            $stmtStock->execute([
                ':cantidad' => $producto['cantidad'],
                ':id_producto' => $producto['id_producto'],
            ]);
        }

        $pdo->commit();
        $mensajeOk = 'Pedido registrado correctamente.';
        if ($descuentoCliente > 0) {
            $mensajeOk .= ' Se aplico un descuento de ' . number_format($descuentoCliente, 2) . '%.';
        }
        echo json_encode([
            'ok' => true,
            'mensaje' => $mensajeOk,
            'pedido' => $idPedido,
            'subtotal' => $total,
            'descuento_porcentaje' => $descuentoCliente,
            'descuento_monto' => $montoDescuento,
            'total' => $totalConDescuento,
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error al registrar pedido: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
    }
    exit;
}

if ($clienteLogueado) {
    try {
        $stmtClienteSesion = $pdo->prepare("
            SELECT id, dni, nombre, apellido, email, telefono, direccion, descuento_porcentaje
            FROM clientes
            WHERE id = :id AND activo = 1
            LIMIT 1
        ");
        $stmtClienteSesion->execute([':id' => (int) $_SESSION['cliente_id']]);
        $clienteSesion = $stmtClienteSesion->fetch() ?: null;
    } catch (PDOException $e) {
        error_log('Error cargando cliente en carrito: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito | Florería Eirian</title>
    <!-- Google Fonts Premium -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
    <link rel="stylesheet" href="carrito.css?v=6">
</head>
<body>
    <header class="encabezado">
        <nav class="nav">
            <a class="logo" href="index.php">
                <img src="img/logo1.jpg" alt="Florería Eirian" class="logo-img" style="width:44px; height:auto;">
            </a>
            <button class="menu-btn" type="button" aria-label="Abrir menú">Menú</button>
            <ul class="menu">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="catalogo.php">Catalogo</a></li>
                
                <li><a href="contacto.php">Contacto</a></li>
                <li><a href="carrito.php" class="nav-icon cart-icon" aria-label="Carrito de compras">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M6 6h15l-1.5 9h-12z" fill="currentColor"/>
                        <circle cx="9" cy="19" r="1.5" fill="currentColor"/>
                        <circle cx="18" cy="19" r="1.5" fill="currentColor"/>
                        <path d="M6 6l1.5-4h3l1.5 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a></li>
                <?= renderCuentaClienteNav($clienteLogueado) ?>
            </ul>
        </nav>
    </header>

    <main class="contenedor">
        <section class="cabecera">
            <p>Revisa tu pedido</p>
            <h1>Carrito de compras</h1>
        </section>

        <section class="layout-carrito">
            <div class="panel">
                <div id="lista-carrito"></div>
                <div class="acciones-carrito">
                    <button type="button" id="vaciar-carrito">Vaciar carrito</button>
                </div>
            </div>

            <aside class="panel resumen">
                <h2>Resumen</h2>
                <div class="total-linea">
                    <span>Total</span>
                    <strong id="total-carrito">S/ 0.00</strong>
                </div>

                <form id="form-pedido">
                    <h3>Datos del cliente</h3>
                    <?php if ($clienteSesion): ?>
                        <p class="cliente-sesion-box">
                            Compraras como <strong><?= limpiar($clienteSesion['nombre'] . ' ' . $clienteSesion['apellido']) ?></strong>.
                            <?php if ((float) ($clienteSesion['descuento_porcentaje'] ?? 0) > 0): ?>
                                Tienes <?= number_format((float) $clienteSesion['descuento_porcentaje'], 2) ?>% de descuento asignado.
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="cliente-sesion-box">
                            <a href="login.php">Inicia sesion</a> para usar tus datos guardados al comprar.
                        </p>
                    <?php endif; ?>
                    <input type="text" name="dni" placeholder="DNI" required autocomplete="off" maxlength="12" pattern="\d{8,12}" title="Ingresa solo digitos" value="<?= limpiar($clienteSesion['dni'] ?? '') ?>">
                    <input type="text" name="nombre" placeholder="Nombre" required autocomplete="given-name" maxlength="80" value="<?= limpiar($clienteSesion['nombre'] ?? '') ?>">
                    <input type="text" name="apellido" placeholder="Apellido" required autocomplete="family-name" maxlength="80" value="<?= limpiar($clienteSesion['apellido'] ?? '') ?>">
                    <input type="email" name="email" placeholder="Email" required autocomplete="email" maxlength="120" value="<?= limpiar($clienteSesion['email'] ?? '') ?>">
                    <input type="tel" name="telefono" placeholder="Telefono" required inputmode="numeric" maxlength="9" pattern="\d{9}" title="Ingresa 9 digitos" autocomplete="tel" value="<?= limpiar($clienteSesion['telefono'] ?? '') ?>">
                    <textarea name="direccion" placeholder="Direccion de entrega" required autocomplete="street-address" maxlength="255"><?= limpiar($clienteSesion['direccion'] ?? '') ?></textarea>
                    <button type="submit">Confirmar pedido</button>
                </form>
                <p id="mensaje-pedido" class="mensaje"></p>
            </aside>
        </section>
    </main>

    <script src="script-carrito.js"></script>
    <?php include 'wa-fab.php'; ?>
</body>
</html>


