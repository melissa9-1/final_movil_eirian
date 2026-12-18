<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

if (isset($_SESSION['cliente_id'])) {
    header('Location: index.php');
    exit;
}

if (isset($_SESSION['admin_id'])) {
    header('Location: admin/panel.php');
    exit;
}

$mensajeRespuesta = '';
$tipoRespuesta = '';
$identificadorValor = trim($_POST['identificador'] ?? ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if ($identificadorValor === '' || $password === '') {
        $mensajeRespuesta = 'Ingresa tu usuario o correo y contrasena.';
        $tipoRespuesta = 'error';
    } else {
        try {
            $stmtAdmin = $pdo->prepare("SELECT * FROM usuarios_admin WHERE (usuario = :usuario OR email = :email) AND activo = 1 LIMIT 1");
            $stmtAdmin->execute([
                ':usuario' => $identificadorValor,
                ':email' => $identificadorValor,
            ]);
            $admin = $stmtAdmin->fetch();

            if ($admin && password_verify($password, $admin['password_hash']) && ($admin['rol'] ?? 'ADMIN') !== 'CLIENTE') {
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_usuario'] = $admin['usuario'];
                $_SESSION['admin_nombre'] = $admin['nombre_completo'] ?? $admin['usuario'];
                $_SESSION['admin_rol'] = $admin['rol'] ?? 'ADMIN';

                header('Location: admin/panel.php');
                exit;
            }

            if (!filter_var($identificadorValor, FILTER_VALIDATE_EMAIL)) {
                $mensajeRespuesta = 'Usuario o contrasena incorrectos.';
                $tipoRespuesta = 'error';
            } else {
            $stmt = $pdo->prepare("SELECT id, nombre, apellido, email, password_hash, activo FROM clientes WHERE email = :email LIMIT 1");
                $stmt->execute([':email' => $identificadorValor]);
            $cliente = $stmt->fetch();

            if (!$cliente || (int) $cliente['activo'] !== 1 || empty($cliente['password_hash']) || !password_verify($password, $cliente['password_hash'])) {
                    $mensajeRespuesta = 'Usuario o contrasena incorrectos.';
                $tipoRespuesta = 'error';
            } else {
                $_SESSION['cliente_id'] = (int) $cliente['id'];
                $_SESSION['cliente_nombre'] = $cliente['nombre'];
                $_SESSION['cliente_email'] = $cliente['email'];
                $_SESSION['cliente_flash'] = 'Sesion iniciada correctamente. Ya puedes comprar con tus datos guardados.';

                header('Location: index.php');
                exit;
            }
            }
        } catch (PDOException $e) {
            error_log('Error en login: ' . $e->getMessage());
            $mensajeRespuesta = 'No se pudo iniciar sesion en este momento.';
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
    <title>Iniciar sesion | Floreria Eirian</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
</head>
<body class="login-page registro-page cliente-login-page">
    <section class="registro-layout">
        <aside class="registro-visual">
            <span class="registro-kicker">Floreria Eirian</span>
            <h2>Entra a tu cuenta floral</h2>
            <p>Compra mas rapido y conserva tus pedidos vinculados a tu historial.</p>
            <div class="registro-beneficios">
                <span>Datos listos para tu siguiente compra</span>
                <span>Descuentos aplicados desde administracion</span>
                <span>Historial unido a tu cuenta</span>
            </div>
        </aside>

        <main class="login-card registro-card">
            <div class="brand-login">
                <span>Floreria Eirian</span>
                <small>Acceso de usuario</small>
            </div>
            <h1>Iniciar sesion</h1>
            <p>Usa tu usuario o correo y la contrasena registrada.</p>

            <?php if ($mensajeRespuesta !== ''): ?>
                <div class="alerta <?= $tipoRespuesta === 'exito' ? 'exito' : 'error' ?>"><?= limpiar($mensajeRespuesta) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="form-producto" novalidate>
                <label for="identificador">Usuario o correo *</label>
                <input type="text" id="identificador" name="identificador" required autocomplete="username" maxlength="120" value="<?= limpiar($identificadorValor) ?>">

                <label for="password">Contrasena *</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" required autocomplete="current-password" minlength="8" maxlength="128" placeholder="********">
                    <button type="button" class="password-toggle" aria-label="Mostrar contrasena"></button>
                </div>

                <button type="submit">Iniciar sesion</button>
            </form>

            <a href="registro.php" class="volver">Crear cuenta</a>
            <a href="index.php" class="volver volver-secundario">Volver al sitio</a>
        </main>
    </section>
    <script src="password-toggle.js?v=3"></script>
</body>
</html>
