<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$mensajeRespuesta = '';
$tipoRespuesta = '';
$valores = [
    'nombre' => '',
    'apellido' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores['nombre'] = trim($_POST['nombre'] ?? '');
    $valores['apellido'] = trim($_POST['apellido'] ?? '');
    $valores['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmarPassword = $_POST['confirmar_password'] ?? '';

    if ($valores['nombre'] === '' || $valores['apellido'] === '' || $valores['email'] === '' || $password === '' || $confirmarPassword === '') {
        $mensajeRespuesta = 'Por favor completa todos los campos obligatorios.';
        $tipoRespuesta = 'error';
    } elseif (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
        $mensajeRespuesta = 'Ingresa un correo electronico valido.';
        $tipoRespuesta = 'error';
    } elseif (strlen($password) < 8) {
        $mensajeRespuesta = 'La contrasena debe tener al menos 8 caracteres.';
        $tipoRespuesta = 'error';
    } elseif ($password !== $confirmarPassword) {
        $mensajeRespuesta = 'Las contrasenas no coinciden.';
        $tipoRespuesta = 'error';
    } elseif (mb_strlen($valores['nombre']) > 100 || mb_strlen($valores['apellido']) > 100 || mb_strlen($valores['email']) > 120) {
        $mensajeRespuesta = 'Uno de los campos excede el limite de caracteres permitido.';
        $tipoRespuesta = 'error';
    } else {
        try {
            $stmtEmail = $pdo->prepare('SELECT id, password_hash FROM clientes WHERE email = :email LIMIT 1');
            $stmtEmail->execute([':email' => $valores['email']]);
            $clienteExistente = $stmtEmail->fetch();
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            if ($clienteExistente && !empty($clienteExistente['password_hash'])) {
                if (password_verify($password, $clienteExistente['password_hash'])) {
                    $_SESSION['cliente_id'] = (int) $clienteExistente['id'];
                    $_SESSION['cliente_nombre'] = $valores['nombre'];
                    $_SESSION['cliente_email'] = $valores['email'];
                    $_SESSION['cliente_flash'] = 'Bienvenido nuevamente.';
                    header('Location: index.php');
                    exit;
                }

                $mensajeRespuesta = 'Ya existe una cuenta con ese correo. Revisa tu contrasena.';
                $tipoRespuesta = 'error';
            } elseif ($clienteExistente) {
                $idCliente = (int) $clienteExistente['id'];
                $stmt = $pdo->prepare(
                    'UPDATE clientes SET nombre = :nombre, apellido = :apellido, password_hash = :password_hash WHERE id = :id'
                );
                $stmt->execute([
                    ':nombre' => $valores['nombre'],
                    ':apellido' => $valores['apellido'],
                    ':password_hash' => $passwordHash,
                    ':id' => $idCliente,
                ]);

                $_SESSION['cliente_id'] = $idCliente;
                $_SESSION['cliente_nombre'] = $valores['nombre'];
                $_SESSION['cliente_email'] = $valores['email'];
                $_SESSION['cliente_flash'] = 'Tu cuenta fue creada correctamente.';
                header('Location: index.php');
                exit;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO clientes (dni, nombre, apellido, email, telefono, direccion, password_hash) VALUES (NULL, :nombre, :apellido, :email, NULL, NULL, :password_hash)'
                );
                $stmt->execute([
                    ':nombre' => $valores['nombre'],
                    ':apellido' => $valores['apellido'],
                    ':email' => $valores['email'],
                    ':password_hash' => $passwordHash,
                ]);
                $idCliente = (int) $pdo->lastInsertId();

                $_SESSION['cliente_id'] = $idCliente;
                $_SESSION['cliente_nombre'] = $valores['nombre'];
                $_SESSION['cliente_email'] = $valores['email'];
                $_SESSION['cliente_flash'] = 'Tu cuenta fue creada correctamente.';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Error en registro de cliente: ' . $e->getMessage());
            $mensajeRespuesta = 'No se pudo completar el registro en este momento. Intenta nuevamente.';
            $tipoRespuesta = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | Floreria Eirian</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
</head>
<body class="login-page registro-page">
    <section class="registro-layout">
        <aside class="registro-visual">
            <span class="registro-kicker">Floreria Eirian</span>
            <h2>Tu cuenta floral</h2>
            <p>Guarda tus datos para comprar mas rapido y conservar tu historial de pedidos.</p>
            <div class="registro-beneficios">
                <span>Pedidos vinculados a tu cuenta</span>
                <span>Datos listos para tu siguiente compra</span>
                <span>Seguimiento desde administracion</span>
            </div>
        </aside>

        <main class="login-card registro-card">
            <div class="brand-login">
                <span>Floreria Eirian</span>
                <small>Registro de cliente</small>
            </div>
            <h1>Crear cuenta</h1>
            <p>Registra tus datos y entra al inicio con tu sesion activa.</p>

            <?php if ($mensajeRespuesta !== ''): ?>
                <div class="alerta <?= limpiar($tipoRespuesta) ?>"><?= limpiar($mensajeRespuesta) ?></div>
            <?php endif; ?>

            <form method="POST" action="registro.php" class="form-producto" novalidate>
                <div class="campo-grid">
                    <div>
                        <label>Nombre *</label>
                        <input type="text" name="nombre" required autocomplete="given-name" maxlength="100" value="<?= limpiar($valores['nombre']) ?>">
                    </div>

                    <div>
                        <label>Apellido *</label>
                        <input type="text" name="apellido" required autocomplete="family-name" maxlength="100" value="<?= limpiar($valores['apellido']) ?>">
                    </div>
                </div>

                <label>Correo electronico *</label>
                <input type="email" name="email" required autocomplete="email" maxlength="120" value="<?= limpiar($valores['email']) ?>">

                <label>Contrasena *</label>
                <div class="password-field">
                    <input type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="Al menos 8 caracteres">
                    <button type="button" class="password-toggle" aria-label="Mostrar contrasena"></button>
                </div>

                <label>Confirmar contrasena *</label>
                <div class="password-field">
                    <input type="password" name="confirmar_password" required minlength="8" maxlength="128" autocomplete="new-password" placeholder="Repite tu contrasena">
                    <button type="button" class="password-toggle" aria-label="Mostrar contrasena"></button>
                </div>

                <button type="submit">Registrar</button>
            </form>
            <a class="volver" href="index.php">Volver al sitio</a>
        </main>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.querySelector('.form-producto');
            var password = form.querySelector('input[name="password"]');
            var confirmar = form.querySelector('input[name="confirmar_password"]');

            function validarContrasenas() {
                if (password.value && confirmar.value && password.value !== confirmar.value) {
                    confirmar.setCustomValidity('Las contrasenas no coinciden.');
                } else {
                    confirmar.setCustomValidity('');
                }
            }

            password.addEventListener('input', validarContrasenas);
            confirmar.addEventListener('input', validarContrasenas);

            form.addEventListener('submit', function (event) {
                validarContrasenas();
                if (!form.checkValidity()) {
                    event.preventDefault();
                }
            });
        });
    </script>

    <script src="password-toggle.js?v=3"></script>
    <?php include 'wa-fab.php'; ?>
</body>
</html>
